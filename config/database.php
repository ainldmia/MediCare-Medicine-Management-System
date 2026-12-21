<?php

$configPath = __DIR__ . '/database.local.php';

if (!file_exists($configPath)) {
    die("Database configuration file is missing.");
}

$config = require $configPath;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $conn = new mysqli(
        $config['host'],
        $config['username'],
        $config['password'],
        $config['database'],
        $config['port']
    );

    $conn->set_charset("utf8mb4");

} catch (mysqli_sql_exception $e) {

    die("Database connection failed: " . $e->getMessage());

}