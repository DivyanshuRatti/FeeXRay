<?php

require_once __DIR__ . '/csrf.php';

function startPasswordResetPage(): void
{
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        http_response_code(405);
        exit;
    }

    startSessionIfNeeded();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // The existing CSRF helper expects a scalar field.
        if (!is_string($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            exit('Invalid form. Please refresh the page and try again.');
        }
        verifyCsrf();
    }
}

function passwordResetBaseUrl(string $url): ?string
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    $parts = parse_url($url);
    $scheme = strtolower($parts['scheme'] ?? '');
    $host = strtolower($parts['host'] ?? '');
    $localHttp = $scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
    if ($host === '' || (!$localHttp && $scheme !== 'https') || isset($parts['user']) || isset($parts['pass'])
        || isset($parts['query']) || isset($parts['fragment'])) {
        return null;
    }
    return rtrim($url, '/');
}

function createPasswordReset(PDO $pdo, string $email): ?array
{
    $lookup = $pdo->prepare('SELECT id, email, password_hash FROM users WHERE email = ?');
    $lookup->execute([$email]);
    $user = $lookup->fetch();
    if (!$user || !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
        return null;
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $fingerprint = hash('sha256', $user['password_hash']);
    $stmt = $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, password_fingerprint, requested_at, expires_at)
        VALUES (?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP() + INTERVAL 30 MINUTE)
        ON DUPLICATE KEY UPDATE
            token_hash = IF(requested_at <= UTC_TIMESTAMP() - INTERVAL 5 MINUTE, ?, token_hash),
            password_fingerprint = IF(requested_at <= UTC_TIMESTAMP() - INTERVAL 5 MINUTE, ?, password_fingerprint),
            expires_at = IF(requested_at <= UTC_TIMESTAMP() - INTERVAL 5 MINUTE, UTC_TIMESTAMP() + INTERVAL 30 MINUTE, expires_at),
            requested_at = IF(requested_at <= UTC_TIMESTAMP() - INTERVAL 5 MINUTE, UTC_TIMESTAMP(), requested_at)');
    $stmt->execute([$user['id'], $tokenHash, $fingerprint, $tokenHash, $fingerprint]);
    return $stmt->rowCount() > 0 ? ['email' => $user['email'], 'token' => $token] : null;
}

function createPasswordResetMailjetClient(#[SensitiveParameter] string $apiKey, #[SensitiveParameter] string $secretKey): Mailjet\Client
{
    $http = Symfony\Component\HttpClient\HttpClient::create(['timeout' => 5, 'max_duration' => 10, 'max_redirects' => 0]);
    return new Mailjet\Client($apiKey, $secretKey, true, ['version' => 'v3.1'], new Symfony\Component\HttpClient\Psr18Client($http));
}

function sendPasswordResetEmail(
    PDO $pdo,
    string $email,
    string $sender,
    string $baseUrl,
    #[SensitiveParameter] string $token,
    #[SensitiveParameter] ?Mailjet\Client $mailjet = null,
    string $senderName = 'FeeXRay'
): void
{
    $link = $baseUrl . '/reset-password.php?token=' . $token;
    $message = "Open this link to reset your FeeXRay password:\r\n\r\n$link\r\n\r\n"
        . "This link expires in 30 minutes and can be used once.\r\n"
        . 'If you did not request a reset, you can ignore this email.';
    $subject = 'Reset your FeeXRay password';
    if ($mailjet !== null) {
        $accepted = sendPasswordResetViaMailjet($mailjet, $email, $sender, $senderName, $subject, $message);
    } else {
        $accepted = @mail($email, $subject, $message, ['From' => $sender]);
    }
    if ($accepted) {
        return;
    }

    error_log('FeeXRay password reset mail was not accepted by the mail transport.');
    $stmt = $pdo->prepare('UPDATE password_resets SET expires_at = UTC_TIMESTAMP() WHERE token_hash = ?');
    $stmt->execute([hash('sha256', $token)]);
}

function sendPasswordResetViaMailjet(
    #[SensitiveParameter] Mailjet\Client $mailjet,
    string $email,
    string $sender,
    string $senderName,
    string $subject,
    #[SensitiveParameter] string $message
): bool
{
    try {
        $response = $mailjet->post(Mailjet\Resources::$Email, ['body' => ['Messages' => [[
            'From' => ['Email' => $sender, 'Name' => $senderName],
            'To' => [['Email' => $email]],
            'Subject' => $subject,
            'TextPart' => $message,
            'TrackClicks' => 'disabled',
            'TrackOpens' => 'disabled',
        ]]]]);
        if ($response->success() && ($response->getData()['Messages'][0]['Status'] ?? '') === 'success') {
            return true;
        }
        error_log('FeeXRay Mailjet rejected a password reset email (HTTP ' . (int) $response->getStatus() . ').');
    } catch (Throwable) {
        // Transport exceptions can contain request details. Keep reset links and credentials out of logs.
        error_log('FeeXRay Mailjet password reset request failed.');
    }
    return false;
}

function findPasswordReset(PDO $pdo, string $tokenHash): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM password_resets r JOIN users u ON u.id = r.user_id
        WHERE r.token_hash = ? AND r.expires_at > UTC_TIMESTAMP()
            AND r.password_fingerprint = CAST(SHA2(u.password_hash, 256) AS BINARY)');
    $stmt->execute([$tokenHash]);
    return (bool) $stmt->fetchColumn();
}

function completePasswordReset(PDO $pdo, string $tokenHash, string $password): bool
{
    // Both updates happen together, so concurrent submissions can only use the link once.
    $stmt = $pdo->prepare('UPDATE password_resets r JOIN users u ON u.id = r.user_id
        SET u.password_hash = ?, r.expires_at = UTC_TIMESTAMP()
        WHERE r.token_hash = ? AND r.expires_at > UTC_TIMESTAMP()
            AND r.password_fingerprint = CAST(SHA2(u.password_hash, 256) AS BINARY)');
    $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $tokenHash]);
    return $stmt->rowCount() > 0;
}

function passwordResetErrors(string $password, string $confirm): array
{
    $errors = [];
    if (!preg_match('/\A.{8,}\z/us', $password) || !preg_match('/[A-Z]/', $password)
        || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Use at least 8 characters, including an uppercase letter, a lowercase letter and a number.';
    }
    if (strlen($password) > 72 || str_contains($password, "\0")) {
        $errors[] = 'Use a password of at most 72 bytes with no null characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    return $errors;
}
