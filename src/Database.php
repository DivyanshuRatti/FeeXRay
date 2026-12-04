
<?php

// This file connects PHP to the MySQL database.
// Any page that needs data calls getConnection().

function getConnection()
{
    // Remember the connection so we only connect once per page
    static $connection = null;

    // If we already connected, reuse the existing connection
    if ($connection !== null) {
        return $connection;
    }

    // Load the database settings from config.php
    $config = require __DIR__ . '/../config/config.php';

    // Get the database host, port and name
    $host = $config['db_host'];
    $port = $config['db_port'];
    $dbName = $config['db_name'];

    // Build the database connection address
    $address = "mysql:host=$host;port=$port;dbname=$dbName;charset=utf8mb4";

    // Database safety settings
    $settings = [

        // Throw an exception when a database error occurs
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

        // Return database rows using column names
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

        // Use native prepared statements for database queries
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    // Check if a TLS certificate has been configured
    if (!empty($config['db_ssl_ca'])) {

        // Load the certificate for a secure database connection
        $settings[PDO::MYSQL_ATTR_SSL_CA] = $config['db_ssl_ca'];

        // Verify that the database server is trusted
        $settings[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }

    // Connect to the database using PDO
    $connection = new PDO(
        $address,
        $config['db_user'],
        $config['db_pass'],
        $settings
    );

    // Return the database connection
    return $connection;
}
