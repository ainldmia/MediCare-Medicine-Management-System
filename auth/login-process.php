<?php
session_start();

// Load database connection
require_once __DIR__ . '/../config/database.php';

// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit();
}

// Get login credentials
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

// Validate credentials before using them
if (
    !is_string($username) || !is_string($password) ||
    trim($username) === '' || $password === ''
) {
    $_SESSION['login_error'] = true;
    header("Location: ../index.php");
    exit();
}

$username = trim($username);

// Retrieve staff account
$sql = "SELECT staff_id, full_name, username,
               password_hash, role, status
        FROM staff
        WHERE username = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    error_log($conn->error);
    die("Unable to process login. Please try again.");
}

$stmt->bind_param("s", $username);
$stmt->execute();

$stmt->bind_result(
    $staff_id,
    $full_name,
    $db_username,
    $password_hash,
    $role,
    $status
);

// Verify account credentials
if (
    $stmt->fetch() &&
    password_verify($password, (string) $password_hash) &&
    $status === 'Active'
) {
    // Prevent session fixation
    session_regenerate_id(true);

    // Store authenticated staff information
    $_SESSION['staff_id'] = $staff_id;
    $_SESSION['full_name'] = $full_name;
    $_SESSION['username'] = $db_username;
    $_SESSION['role'] = $role;
    $_SESSION['logged_in'] = true;

    unset($_SESSION['login_error']);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $stmt->close();
    $conn->close();

    // Redirect to Stock Management Dashboard
    header("Location: ../dashboard.php");
    exit();
}

// Invalid credentials or inactive account
$stmt->close();
$conn->close();

$_SESSION['login_error'] = true;

header("Location: ../index.php");
exit();
