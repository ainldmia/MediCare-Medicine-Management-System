<?php

function validateStaffSession(mysqli $conn): bool
{
    // Check existing login session
    if (
        empty($_SESSION['logged_in']) ||
        empty($_SESSION['staff_id'])
    ) {

        return false;
    }

    $staffId = $_SESSION['staff_id'];

    // Initialize variables
    $fullName = '';
    $username = '';
    $role = '';
    $status = '';

    // Retrieve current staff information
    $stmt = $conn->prepare(
        "SELECT full_name, username, role, status
         FROM staff
         WHERE staff_id = ?
         LIMIT 1"
    );

    if (!$stmt) {

        error_log($conn->error);

        return false;
    }

    $stmt->bind_param("s", $staffId);

    if (!$stmt->execute()) {

        $stmt->close();

        return false;
    }

    $stmt->bind_result(
        $fullName,
        $username,
        $role,
        $status
    );

    $validSession = $stmt->fetch() &&
        $status === 'Active';

    $stmt->close();

    // Reject inactive or deleted staff accounts
    if (!$validSession) {

        return false;
    }

    // Synchronize session information
    $_SESSION['full_name'] = $fullName;
    $_SESSION['username'] = $username;
    $_SESSION['role'] = $role;

    return true;
}
