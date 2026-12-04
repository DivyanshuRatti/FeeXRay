
<?php

// Find the .env file in the root folder
$envPath = __DIR__ . '/../.env';

// Load local settings if the .env file exists
// Azure does not need a physical .env file
$env = file_exists($envPath)
    ? parse_ini_file($envPath, false, INI_SCANNER_RAW)
    : [];

// Get a setting from Azure or the local .env file
$envValue = function ($key, $default = '') use ($env) {

    // Check if the environment variable exists on the server
    $value = getenv($key);

    // Use the server's environment variable first
    if ($value !== false) {
        return $value;
    }

    // Otherwise, use the local .env value or default value
    return $env[$key] ?? $default;
};

// Return all application settings
return [

    // Database connection settings
    'db_host' => $envValue('DB_HOST', 'localhost'),
    'db_port' => $envValue('DB_PORT', '3306'),
    'db_name' => $envValue('DB_NAME'),
    'db_user' => $envValue('DB_USER'),
    'db_pass' => $envValue('DB_PASS'),

    // Certificate used for secure Azure MySQL connections
    'db_ssl_ca' => $envValue('DB_SSL_CA'),

    // Base URL of the application
    'app_url' => $envValue('APP_URL'),

    // Email address used to send password-reset emails
    'reset_from_email' => $envValue('RESET_FROM_EMAIL'),

    // Mailjet API credentials
    'mailjet_api_key' => $envValue('MAILJET_API_KEY'),
    'mailjet_secret_key' => $envValue('MAILJET_SECRET_KEY'),

    // Sender name displayed in emails
    'mailjet_sender_name' => $envValue('MAILJET_SENDER_NAME', 'FeeXRay'),
];
