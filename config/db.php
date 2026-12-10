<?php

// Santa's Christmas Workshop
// Secure Database Connection

function getDatabaseConnection() {

    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $configPath = dirname(__DIR__, 3)
        . '/puzzle_private/db_credentials.php';

    if (!is_readable($configPath)) {
        throw new RuntimeException(
            'Database configuration unavailable.'
        );
    }

    $config = require $configPath;

    $host = $config['host'];
    $port = $config['port'];
    $database = $config['database'];
    $username = $config['username'];
    $password = $config['password'];

    $dsn = "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ];

    try {

        $pdo = new PDO(
            $dsn,
            $username,
            $password,
            $options
        );

        return $pdo;

    } catch (PDOException $error) {

        error_log($error->getMessage());

        throw new RuntimeException(
            'Database connection unavailable.'
        );
    }
}