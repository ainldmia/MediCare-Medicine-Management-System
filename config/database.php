<?php
// Load local database configuration
$configPath = __DIR__ . '/database.local.php';

if (!file_exists($configPath)) {
    die("Database configuration file is missing.");
}

$config = require $configPath;

// Create database connection
$conn = new mysqli(
    $config['host'],
    $config['username'],
    $config['password'],
    $config['database']
);

// Check database connection
if ($conn->connect_error) {
    die("Database connection failed.");
}

// Set character encoding
$conn->set_charset("utf8mb4");
