<?php

require __DIR__ . '/../src/password-reset.php';
require_once __DIR__ . '/../src/Database.php';

startPasswordResetPage();

$mode = 'request';
$errors = [];
$email = '';
$sent = !empty($_SESSION['password_reset_requested']);
unset($_SESSION['password_reset_requested']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = $_POST['email'] ?? '';
    $email = is_string($input) ? strtolower(trim($input)) : '';

    if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } else {
        $config = require __DIR__ . '/../config/config.php';
        $baseUrl = passwordResetBaseUrl($config['app_url']);
        $sender = $config['reset_from_email'];
        $useMailjet = $config['mailjet_api_key'] !== '' || $config['mailjet_secret_key'] !== '';
        $autoload = __DIR__ . '/../vendor/autoload.php';
        $mailjetReady = !$useMailjet || ($config['mailjet_api_key'] !== ''
            && $config['mailjet_secret_key'] !== '' && is_file($autoload));

        if ($baseUrl === null || !filter_var($sender, FILTER_VALIDATE_EMAIL) || !$mailjetReady) {
            http_response_code(503);
            $errors[] = 'Password reset email is temporarily unavailable.';
        } else {
            try {
                if (($_SESSION['password_reset_request_time'] ?? 0) <= time() - 60) {
                    $_SESSION['password_reset_request_time'] = time();
                    $pdo = getConnection();
                    $reset = createPasswordReset($pdo, $email);
                    if ($reset !== null) {
                        $mailjet = null;
                        if ($useMailjet) {
                            require_once $autoload;
                            $mailjet = createPasswordResetMailjetClient($config['mailjet_api_key'], $config['mailjet_secret_key']);
                        }
                        sendPasswordResetEmail($pdo, $reset['email'], $sender, $baseUrl, $reset['token'],
                            $mailjet, $config['mailjet_sender_name'] ?: 'FeeXRay');
                    }
                }

                $_SESSION['password_reset_requested'] = true;
                header('Location: forgot-password.php', true, 303);
                exit;
            } catch (PDOException $error) {
                error_log('FeeXRay password reset request failed (SQLSTATE ' . $error->getCode() . ').');
                http_response_code(503);
                $errors[] = 'Password reset email is temporarily unavailable.';
            }
        }
    }
}

require __DIR__ . '/../views/auth/password-reset.php';
