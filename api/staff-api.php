<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/session-check.php';

// Validate current staff session
if (!validateStaffSession($conn)) {

    $_SESSION = [];

    session_destroy();

    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Your session has expired or your account is inactive. Please log in again.'
    ]);

    exit();
}

// Restrict API access to Pharmacy Admin
if ($_SESSION['role'] !== 'Pharmacy Admin') {

    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Access denied.'
    ]);

    exit();
}

// Validate CSRF token for data modification requests
if (in_array(
    $_SERVER['REQUEST_METHOD'],
    ['POST', 'PUT', 'PATCH', 'DELETE'],
    true
)) {

    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (
        $sessionToken === '' ||
        $csrfToken === '' ||
        !hash_equals($sessionToken, $csrfToken)
    ) {

        http_response_code(403);

        echo json_encode([
            'success' => false,
            'message' => 'Invalid security token. Please refresh the page.'
        ]);

        exit();
    }
}

// Delete staff account
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== 0) {

        http_response_code(415);

        echo json_encode([
            'success' => false,
            'message' => 'Invalid content type.'
        ]);

        exit();
    }

    $data = json_decode(
        file_get_contents('php://input'),
        true
    );

    $staffId = $data['staff_id'] ?? '';

    // Validate staff ID
    if (!is_string($staffId) || trim($staffId) === '') {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Invalid staff ID.'
        ]);

        exit();
    }

    $staffId = trim($staffId);

    // Prevent admin from deleting own account
    if (strcasecmp($staffId, $_SESSION['staff_id']) === 0) {

        http_response_code(403);

        echo json_encode([
            'success' => false,
            'message' => 'You cannot delete your own account.'
        ]);

        exit();
    }

    try {

        // Check whether staff has sales transactions
        $check = $conn->prepare(
            "SELECT transaction_id
             FROM sales_transactions
             WHERE staff_id = ?
             LIMIT 1"
        );

        $check->bind_param("s", $staffId);
        $check->execute();
        $check->store_result();

        $hasTransactions = $check->num_rows > 0;

        $check->close();

        if ($hasTransactions) {

            http_response_code(409);

            echo json_encode([
                'success' => false,
                'message' => 'This staff account has existing sales transactions and cannot be deleted. Please deactivate the account instead.'
            ]);

            exit();
        }

        // Delete staff account
        $stmt = $conn->prepare(
            "DELETE FROM staff WHERE staff_id = ?"
        );

        $stmt->bind_param("s", $staffId);

        if (!$stmt->execute()) {
            throw new RuntimeException(
                $stmt->error,
                $stmt->errno
            );
        }

        if ($stmt->affected_rows === 0) {

            http_response_code(404);

            echo json_encode([
                'success' => false,
                'message' => 'Staff account not found.'
            ]);
        } else {

            echo json_encode([
                'success' => true,
                'message' => 'Staff account deleted successfully!'
            ]);
        }

        $stmt->close();
    } catch (Throwable $error) {

        error_log($error->getMessage());

        if ((int) $error->getCode() === 1451) {

            http_response_code(409);

            echo json_encode([
                'success' => false,
                'message' => 'This staff account is linked to existing records. Please deactivate the account instead.'
            ]);
        } else {

            http_response_code(500);

            echo json_encode([
                'success' => false,
                'message' => 'Unable to delete staff account.'
            ]);
        }
    }

    $conn->close();

    exit();
}

// Activate or deactivate staff account
if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== 0) {

        http_response_code(415);

        echo json_encode([
            'success' => false,
            'message' => 'Invalid content type.'
        ]);

        exit();
    }

    $data = json_decode(
        file_get_contents('php://input'),
        true
    );

    if (!is_array($data)) {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Invalid request.'
        ]);

        exit();
    }

    $staffId = $data['staff_id'] ?? '';
    $status = $data['status'] ?? '';

    // Validate staff ID and status
    if (
        !is_string($staffId) || trim($staffId) === '' ||
        !in_array($status, ['Active', 'Inactive'], true)
    ) {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Invalid staff ID or status.'
        ]);

        exit();
    }

    $staffId = trim($staffId);

    // Prevent admin from deactivating own account
    if (
        strcasecmp($staffId, $_SESSION['staff_id']) === 0 &&
        $status === 'Inactive'
    ) {

        http_response_code(403);

        echo json_encode([
            'success' => false,
            'message' => 'You cannot deactivate your own account.'
        ]);

        exit();
    }

    try {

        // Check whether staff exists
        $check = $conn->prepare(
            "SELECT staff_id FROM staff WHERE staff_id = ?"
        );

        $check->bind_param("s", $staffId);
        $check->execute();
        $check->store_result();

        $staffExists = $check->num_rows > 0;

        $check->close();

        if (!$staffExists) {

            http_response_code(404);

            echo json_encode([
                'success' => false,
                'message' => 'Staff account not found.'
            ]);

            exit();
        }

        // Update staff account status
        $stmt = $conn->prepare(
            "UPDATE staff
             SET status = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE staff_id = ?"
        );

        $stmt->bind_param(
            "ss",
            $status,
            $staffId
        );

        if (!$stmt->execute()) {
            throw new RuntimeException($stmt->error);
        }

        $stmt->close();

        echo json_encode([
            'success' => true,
            'message' => $status === 'Active'
                ? 'Staff account activated successfully!'
                : 'Staff account deactivated successfully!'
        ]);
    } catch (Throwable $error) {

        error_log($error->getMessage());

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Unable to update staff status.'
        ]);
    }

    $conn->close();

    exit();
}

// Update existing staff account
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== 0) {
        http_response_code(415);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid content type.'
        ]);
        exit();
    }

    $data = json_decode(
        file_get_contents('php://input'),
        true
    );

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid request.'
        ]);
        exit();
    }

    // Reject malformed input before using string functions.
    foreach (['staff_id', 'full_name', 'username', 'role', 'password', 'confirm_password'] as $field) {
        if (isset($data[$field]) && !is_string($data[$field])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid field value.'
            ]);
            exit();
        }
    }

    $staffId = trim($data['staff_id'] ?? '');
    $fullName = trim($data['full_name'] ?? '');
    $username = trim(ltrim(trim($data['username'] ?? ''), '@'));
    $role = $data['role'] ?? '';
    $password = $data['password'] ?? '';
    $confirmPassword = $data['confirm_password'] ?? '';

    // Validate required fields
    if (
        $staffId === '' || $fullName === '' ||
        $username === '' || $role === ''
    ) {

        echo json_encode([
            'success' => false,
            'message' => 'Please complete all required fields.'
        ]);
        exit();
    }

    // Validate field lengths
    if (
        mb_strlen($fullName) > 100 ||
        mb_strlen($username) > 50
    ) {

        echo json_encode([
            'success' => false,
            'message' => 'Name or username exceeds maximum length.'
        ]);
        exit();
    }

    // Validate role
    if (!in_array(
        $role,
        ['Pharmacy Admin', 'Pharmacy Staff'],
        true
    )) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid staff role.'
        ]);
        exit();
    }

    // Prevent admin from removing own admin access
    if (
        strcasecmp($staffId, $_SESSION['staff_id']) === 0 &&
        $role !== 'Pharmacy Admin'
    ) {

        echo json_encode([
            'success' => false,
            'message' => 'You cannot change your own admin role.'
        ]);
        exit();
    }

    // Validate optional password change
    if ($password !== '' || $confirmPassword !== '') {

        if (!preg_match(
            '/^(?=.*[A-Za-z])(?=.*\d).{8,}$/',
            $password
        ) || strlen($password) > 72) {

            echo json_encode([
                'success' => false,
                'message' => 'Invalid password requirements.'
            ]);
            exit();
        }

        if ($password !== $confirmPassword) {

            echo json_encode([
                'success' => false,
                'message' => 'Passwords do not match.'
            ]);
            exit();
        }
    }

    try {

        // Check whether staff exists
        $checkStaff = $conn->prepare(
            "SELECT staff_id FROM staff
             WHERE staff_id = ?"
        );

        $checkStaff->bind_param("s", $staffId);
        $checkStaff->execute();
        $checkStaff->store_result();

        $staffExists = $checkStaff->num_rows > 0;

        $checkStaff->close();

        if (!$staffExists) {

            http_response_code(404);

            echo json_encode([
                'success' => false,
                'message' => 'Staff account not found.'
            ]);
            exit();
        }

        // Check duplicate username
        $check = $conn->prepare(
            "SELECT staff_id FROM staff
             WHERE username = ? AND staff_id != ?"
        );

        $check->bind_param(
            "ss",
            $username,
            $staffId
        );

        $check->execute();
        $check->store_result();

        $usernameExists = $check->num_rows > 0;

        $check->close();

        if ($usernameExists) {

            echo json_encode([
                'success' => false,
                'message' => 'This username already exists.'
            ]);
            exit();
        }

        // Update staff information and password
        if ($password !== '') {

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "UPDATE staff
                 SET full_name = ?,
                     username = ?,
                     role = ?,
                     password_hash = ?,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE staff_id = ?"
            );

            $stmt->bind_param(
                "sssss",
                $fullName,
                $username,
                $role,
                $passwordHash,
                $staffId
            );
        } else {

            // Update information without changing password
            $stmt = $conn->prepare(
                "UPDATE staff
                 SET full_name = ?,
                     username = ?,
                     role = ?,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE staff_id = ?"
            );

            $stmt->bind_param(
                "ssss",
                $fullName,
                $username,
                $role,
                $staffId
            );
        }

        if (!$stmt->execute()) {
            throw new RuntimeException($stmt->error);
        }

        // Update current session if editing own account
        if ($staffId === $_SESSION['staff_id']) {

            $_SESSION['full_name'] = $fullName;
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $role;
        }

        $stmt->close();

        echo json_encode([
            'success' => true,
            'message' => 'Staff information updated successfully!'
        ]);
    } catch (Throwable $error) {

        error_log($error->getMessage());

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Unable to update staff account.'
        ]);
    }

    $conn->close();

    exit();
}

// Create new staff account
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF protection for JSON requests
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== 0) {
        http_response_code(415);

        echo json_encode([
            'success' => false,
            'message' => 'Invalid content type.'
        ]);

        exit();
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Invalid request.'
        ]);

        exit();
    }

    // Reject malformed input before using string functions.
    foreach (['full_name', 'username', 'role', 'password', 'confirm_password'] as $field) {
        if (isset($data[$field]) && !is_string($data[$field])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid field value.'
            ]);
            exit();
        }
    }

    $fullName = trim($data['full_name'] ?? '');
    $username = trim(ltrim(trim($data['username'] ?? ''), '@'));
    $password = $data['password'] ?? '';
    $confirmPassword = $data['confirm_password'] ?? '';
    $role = $data['role'] ?? '';

    // Validate required fields
    if (
        $fullName === '' || $username === '' ||
        $password === '' || $confirmPassword === ''
    ) {

        echo json_encode([
            'success' => false,
            'message' => 'Please complete all required fields.'
        ]);

        exit();
    }

    // Validate field lengths
    if (
        mb_strlen($fullName) > 100 ||
        mb_strlen($username) > 50
    ) {

        echo json_encode([
            'success' => false,
            'message' => 'Name or username exceeds maximum length.'
        ]);

        exit();
    }

    // Validate role
    if (!in_array($role, ['Pharmacy Admin', 'Pharmacy Staff'], true)) {

        echo json_encode([
            'success' => false,
            'message' => 'Invalid staff role.'
        ]);

        exit();
    }

    // Validate password
    if (
        !preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)
        || strlen($password) > 72
    ) {

        echo json_encode([
            'success' => false,
            'message' => 'Password must contain at least 8 characters, including 1 letter and 1 number, and must not exceed 72 bytes.'
        ]);

        exit();
    }

    // Validate password confirmation
    if ($password !== $confirmPassword) {

        echo json_encode([
            'success' => false,
            'message' => 'Passwords do not match.'
        ]);

        exit();
    }

    // Check duplicate username
    $check = $conn->prepare(
        "SELECT staff_id FROM staff WHERE username = ?"
    );

    $check->bind_param("s", $username);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {

        $check->close();

        echo json_encode([
            'success' => false,
            'message' => 'This username already exists.'
        ]);

        exit();
    }

    $check->close();

    // Only one registration at a time may read the maximum and insert the next ID.
    // Highest IDs that have been deleted can be used again.
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $status = 'Active';
    $lockName = 'mpmms_staff_id_generation';
    $locked = false;
    $httpStatus = 503;
    $response = ['success' => false, 'message' => 'Registration is busy. Please try again.'];

    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $lock = $conn->prepare("SELECT GET_LOCK(?, 10) AS lock_status");
        $lock->bind_param('s', $lockName);
        $lock->execute();
        $result = $lock->get_result()->fetch_assoc();
        $locked = (int)($result['lock_status'] ?? 0) === 1;
        $lock->close();

        if ($locked) {
            $row = $conn->query(
                "SELECT MAX(CAST(SUBSTRING(staff_id, 4) AS UNSIGNED)) AS highest_id
                 FROM staff WHERE staff_id REGEXP '^STF[0-9]+$'"
            )->fetch_assoc();

            $nextId = (int)($row['highest_id'] ?? 0) + 1;
            $staffId = 'STF' . str_pad((string)$nextId, 3, '0', STR_PAD_LEFT);
            $stmt = $conn->prepare(
                "INSERT INTO staff (staff_id, full_name, username, password_hash, role, status)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("ssssss", $staffId, $fullName, $username, $passwordHash, $role, $status);
            $stmt->execute();
            $stmt->close();

            $httpStatus = 201;
            $response = [
                'success' => true,
                'message' => 'Staff account created successfully!',
                'staff_id' => $staffId
            ];
        }
    } catch (Throwable $error) {
        error_log('Create staff: ' . $error->getMessage());
        $duplicate = (int)$error->getCode() === 1062;
        $httpStatus = $duplicate ? 409 : 500;
        $response = [
            'success' => false,
            'message' => $duplicate
                ? 'This username or staff ID is already in use.'
                : 'Unable to create the account. Please refresh and try again.'
        ];
    } finally {
        if ($locked) {
            try {
                $release = $conn->prepare("SELECT RELEASE_LOCK(?)");
                $release->bind_param('s', $lockName);
                $release->execute();
                $release->close();
            } catch (Throwable $error) {
                error_log('Release staff ID lock: ' . $error->getMessage());
            }
        }
        $conn->close();
    }

    http_response_code($httpStatus);
    echo json_encode($response);
    exit();
}

// Only GET is allowed to retrieve staff records
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET, POST, PUT, PATCH, DELETE');
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
    exit();
}

// Retrieve staff records
$sql = "SELECT
            staff_id,
            full_name,
            username,
            role,
            status,
            created_at,
            updated_at
        FROM staff
        ORDER BY staff_id ASC";

$result = $conn->query($sql);

// Handle query failure
if (!$result) {
    error_log($conn->error);
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve staff records.'
    ]);

    exit();
}

// Store staff records
$staff = [];

while ($row = $result->fetch_assoc()) {
    $staff[] = $row;
}

// Return staff records as JSON
echo json_encode([
    'success' => true,
    'data' => $staff,
    'total' => count($staff)
]);

$conn->close();
