<?php

require __DIR__ . '/../src/password-reset.php';
require_once __DIR__ . '/../src/Database.php';

startPasswordResetPage();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
    $token = $_GET['token'];
    unset($_SESSION['password_reset_token_hash'], $_SESSION['csrf_token']);
    if (is_string($token) && preg_match('/\A[0-9a-f]{64}\z/', $token)) {
        $_SESSION['password_reset_token_hash'] = hash('sha256', $token);
    }
    // Keep the token out of the form URL and subsequent requests.
    header('Location: reset-password.php', true, 303);
    exit;
}

$mode = 'expired';
$errors = [];
$tokenHash = $_SESSION['password_reset_token_hash'] ?? null;

if ($tokenHash !== null) {
    try {
        $pdo = getConnection();
        if (findPasswordReset($pdo, $tokenHash)) {
            $mode = 'change';
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $password = $_POST['password'] ?? '';
                $confirm = $_POST['confirm'] ?? '';
                $errors = is_string($password) && is_string($confirm)
                    ? passwordResetErrors($password, $confirm)
                    : ['Enter and confirm your new password.'];

                if (!$errors) {
                    if (completePasswordReset($pdo, $tokenHash, $password)) {
                        $_SESSION = ['password_reset_complete' => true];
                        session_regenerate_id(true);
                        header('Location: login.php', true, 303);
                        exit;
                    }
                    $mode = 'expired';
                }
            }
        }
    } catch (PDOException $error) {
        error_log('FeeXRay password reset failed (SQLSTATE ' . $error->getCode() . ').');
        http_response_code(503);
        $mode = 'unavailable';
    }
}

if ($mode === 'expired') {
    unset($_SESSION['password_reset_token_hash']);
}

require __DIR__ . '/../views/auth/password-reset.php';
