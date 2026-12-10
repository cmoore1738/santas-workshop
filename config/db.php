
<?php

// Santa's Christmas Workshop
// Database Connection

function getDatabaseConnection() {

    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $host = getenv('PUZZLE_DB_HOST') ?: 'localhost';
    $port = getenv('PUZZLE_DB_PORT') ?: '3306';

    $database = getenv('PUZZLE_DB_NAME');
    $username = getenv('PUZZLE_DB_USER');
    $password = getenv('PUZZLE_DB_PASS');

    if (
        !$database ||
        !$username ||
        $password === false
    ) {
        throw new RuntimeException(
            'Database configuration is missing.'
        );
    }

    $dsn = "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE =>
            PDO::ERRMODE_EXCEPTION,

        PDO::ATTR_DEFAULT_FETCH_MODE =>
            PDO::FETCH_ASSOC,

        PDO::ATTR_EMULATE_PREPARES =>
            false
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
