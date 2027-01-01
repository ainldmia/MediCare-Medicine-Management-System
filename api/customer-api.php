<?php

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate");
// Convert failed writes to exceptions so they cannot be reported as successful.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../auth/session-check.php";

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// JSON RESPONSE

function sendResponse(
    $success,
    $message,
    $data = null,
    $statusCode = 200
) {

    http_response_code($statusCode);

    echo json_encode([
        "success" => $success,
        "message" => $message,
        "data" => $data
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// Store and look up Malaysian mobile numbers in local format (01...).
function cleanPhone($phone): string
{
    if (!is_string($phone)) {
        return '';
    }
    $digits = preg_replace('/[ ()-]/', '', trim($phone));
    $digits = preg_replace('/^\+?60(?=1)/', '0', $digits);
    return preg_match('/^01[0-9]{8,9}\z/', $digits) ? $digits : '';
}

// Validate names by character count, including Unicode letters and A/L or A/P.
function validateCustomerData($name, $phone): string
{
    if (!is_string($name) || !is_string($phone) || $name === '' || trim($phone) === '') {
        sendResponse(false, "Please fill in all required fields.", null, 400);
    }
    if (!preg_match("~\\A[\\p{L}\\p{M} .'/’\\-]{1,100}\\z~u", $name)
        || !preg_match('/\\p{L}/u', $name)) {
        sendResponse(false, "Enter a valid customer name of up to 100 characters.", null, 400);
    }
    $local = cleanPhone($phone);
    if ($local === '') {
        sendResponse(false, "Enter a Malaysian mobile number, e.g. 012-3456789 or +60123456789.", null, 400);
    }
    return $local;
}


// PHONE EXISTS

function phoneExists($conn, $phone, $excludeID = 0)
{

    $stmt = $conn->prepare("
        SELECT customer_id
        FROM customer
        WHERE phone_number = ?
        AND customer_id != ?
        LIMIT 1
    ");

    if (!$stmt) {
        throw new Exception("Database query preparation failed.");
    }

    $stmt->bind_param("si", $phone, $excludeID);

    $stmt->execute();

    $exists = $stmt->get_result()->num_rows > 0;

    $stmt->close();

    return $exists;
}


// MAIN API

try {

    // SESSION VALIDATION

    if (!validateStaffSession($conn)) {

        sendResponse(
            false,
            "Session expired. Please login again.",
            null,
            401
        );
    }

    // ROLE VALIDATION

    $allowedRoles = [
        "Pharmacy Admin",
        "Pharmacy Staff"
    ];

    if (!in_array($_SESSION["role"] ?? "", $allowedRoles, true)) {

        sendResponse(
            false,
            "Access denied.",
            null,
            403
        );
    }

    $method = $_SERVER["REQUEST_METHOD"] ?? "GET";

    // CSRF VALIDATION

    if (in_array($method, ["POST", "PUT"], true)) {

        $csrfToken = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

        if (
            empty($_SESSION["csrf_token"]) ||
            $csrfToken === "" ||
            !hash_equals($_SESSION["csrf_token"], $csrfToken)
        ) {

            sendResponse(
                false,
                "Invalid security token. Please refresh the page.",
                null,
                403
            );
        }
    }

    // GET: SEARCH CUSTOMER

    if ($method === "GET") {

        $query = $_GET["search"] ?? "";
        $search = is_string($query) ? trim($query) : "";

        if ($search === "") {

            sendResponse(
                false,
                "Please enter a search keyword.",
                null,
                400
            );
        }

        $customer = null;

        // SEARCH MEMBER ID

        if (preg_match('/^MEM[0-9]+$/i', $search)) {

            $stmt = $conn->prepare("
                SELECT
                    customer_id,
                    member_id,
                    full_name,
                    phone_number,
                    membership_status,
                    registration_date
                FROM customer
                WHERE UPPER(member_id) = UPPER(?)
                LIMIT 1
            ");

            $stmt->bind_param("s", $search);

            $stmt->execute();

            $customer = $stmt->get_result()->fetch_assoc();

            $stmt->close();
        }

        // SEARCH PHONE

        elseif (preg_match('/^[0-9+\s()\-]+$/', $search)) {

            $phone = cleanPhone($search);
            if ($phone === '') {
                sendResponse(false, "Please enter a valid Malaysian mobile number.", null, 400);
            }

            $stmt = $conn->prepare("
                SELECT
                    customer_id,
                    member_id,
                    full_name,
                    phone_number,
                    membership_status,
                    registration_date
                FROM customer
                WHERE phone_number = ?
                LIMIT 1
            ");

            $stmt->bind_param("s", $phone);

            $stmt->execute();

            $customer = $stmt->get_result()->fetch_assoc();

            $stmt->close();
        }

        // SEARCH NAME

        else {

            $stmt = $conn->prepare("
                SELECT
                    customer_id,
                    member_id,
                    full_name,
                    phone_number,
                    membership_status,
                    registration_date
                FROM customer
                WHERE LOWER(full_name) = LOWER(?)
                LIMIT 2
            ");

            $stmt->bind_param("s", $search);

            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows > 1) {

                $stmt->close();

                sendResponse(
                    false,
                    "Multiple customers found. Search by phone number or Member ID.",
                    null,
                    409
                );
            }

            $customer = $result->fetch_assoc();

            $stmt->close();

            // PARTIAL SEARCH

            if (!$customer) {

                $keyword = "%" . $search . "%";

                $stmt = $conn->prepare("
                    SELECT
                        customer_id,
                        member_id,
                        full_name,
                        phone_number,
                        membership_status,
                        registration_date
                    FROM customer
                    WHERE full_name LIKE ?
                    LIMIT 2
                ");

                $stmt->bind_param("s", $keyword);

                $stmt->execute();

                $result = $stmt->get_result();

                if ($result->num_rows > 1) {

                    $stmt->close();

                    sendResponse(
                        false,
                        "Multiple customers found. Search by phone number or Member ID.",
                        null,
                        409
                    );
                }

                $customer = $result->fetch_assoc();

                $stmt->close();
            }
        }

        if (!$customer) {

            sendResponse(
                false,
                "Customer not found.",
                null,
                404
            );
        }

        sendResponse(
            true,
            "Customer found successfully.",
            $customer
        );
    }

    // POST: REGISTER CUSTOMER

    if ($method === "POST") {

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!is_array($data)) {

            sendResponse(
                false,
                "Invalid request data.",
                null,
                400
            );
        }

        $name = is_string($data["full_name"] ?? null) ? trim($data["full_name"]) : "";

        $phone = validateCustomerData(
            $name,
            $data["phone_number"] ?? ""
        );

        if (phoneExists($conn, $phone)) {

            sendResponse(
                false,
                "This phone number is already registered.",
                null,
                409
            );
        }

        // GENERATE MEMBER ID
        // GET_LOCK prevents concurrent ID generation conflicts.

        $lockName = "customer_member_id_generation";

        $lockStmt = $conn->prepare("
            SELECT GET_LOCK(?, 10) AS lock_status
        ");

        $lockStmt->bind_param("s", $lockName);

        $lockStmt->execute();

        $lockResult = $lockStmt->get_result()->fetch_assoc();

        $lockStmt->close();

        if ((int)($lockResult["lock_status"] ?? 0) !== 1) {

            sendResponse(
                false,
                "Unable to register customer at this time. Please try again.",
                null,
                503
            );
        }

        try {

            $conn->begin_transaction();

            $result = $conn->query("
                SELECT
                    MAX(
                        CAST(
                            SUBSTRING(member_id, 4)
                            AS UNSIGNED
                        )
                    ) AS last_number
                FROM customer
                WHERE member_id REGEXP '^MEM[0-9]+$'
                FOR UPDATE
            ");

            if (!$result) {
                throw new Exception("Unable to generate Member ID.");
            }

            $row = $result->fetch_assoc();

            $nextNumber =
                ((int)($row["last_number"] ?? 0)) + 1;

            $memberID = "MEM" . str_pad(
                $nextNumber,
                3,
                "0",
                STR_PAD_LEFT
            );

            $stmt = $conn->prepare("
                INSERT INTO customer (
                    member_id,
                    full_name,
                    phone_number,
                    membership_status,
                    registration_date
                )
                VALUES (?, ?, ?, 'Active', CURDATE())
            ");

            if (!$stmt) {
                throw new Exception("Registration query preparation failed.");
            }

            $stmt->bind_param(
                "sss",
                $memberID,
                $name,
                $phone
            );

            $stmt->execute();

            $customerID = $conn->insert_id;

            $stmt->close();

            $conn->commit();

        } catch (Throwable $e) {

            $conn->rollback();

            throw $e;
        } finally {
            // sendResponse exits PHP, so release the lock BEFORE returning success.
            try {
                $releaseStmt = $conn->prepare("SELECT RELEASE_LOCK(?)");
                $releaseStmt->bind_param("s", $lockName);
                $releaseStmt->execute();
                $releaseStmt->close();
            } catch (Throwable $lockError) {
                error_log("Unable to release member ID lock: " . $lockError->getMessage());
                $conn->close();
            }
        }

        sendResponse(
            true,
            "Customer registered successfully.",
            [
                "customer_id" => $customerID,
                "member_id" => $memberID,
                "full_name" => $name,
                "phone_number" => $phone,
                "membership_status" => "Active"
            ],
            201
        );
    }

    // PUT: UPDATE CUSTOMER

    if ($method === "PUT") {

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!is_array($data)) {

            sendResponse(
                false,
                "Invalid request data.",
                null,
                400
            );
        }

        $id = $data["customer_id"] ?? null;
        $customerID = (is_string($id) || is_int($id))
            ? filter_var($id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) : false;

        $name = is_string($data["full_name"] ?? null) ? trim($data["full_name"]) : "";

        $phone = validateCustomerData(
            $name,
            $data["phone_number"] ?? ""
        );

        if ($customerID === false) {

            sendResponse(
                false,
                "Invalid customer ID.",
                null,
                400
            );
        }

        // CHECK CUSTOMER EXISTS

        $stmt = $conn->prepare("
            SELECT customer_id
            FROM customer
            WHERE customer_id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $customerID);

        $stmt->execute();

        $exists = $stmt->get_result()->num_rows > 0;

        $stmt->close();

        if (!$exists) {

            sendResponse(
                false,
                "Customer not found.",
                null,
                404
            );
        }

        // CHECK DUPLICATE PHONE

        if (phoneExists($conn, $phone, $customerID)) {

            sendResponse(
                false,
                "This phone number is already used by another customer.",
                null,
                409
            );
        }

        // UPDATE CUSTOMER

        $stmt = $conn->prepare("
            UPDATE customer
            SET
                full_name = ?,
                phone_number = ?
            WHERE customer_id = ?
        ");

        $stmt->bind_param(
            "ssi",
            $name,
            $phone,
            $customerID
        );

        $stmt->execute();

        $stmt->close();

        sendResponse(
            true,
            "Customer information updated successfully.",
            [
                "customer_id" => $customerID,
                "full_name" => $name,
                "phone_number" => $phone
            ]
        );
    }

    // METHOD NOT ALLOWED

    header("Allow: GET, POST, PUT");

    sendResponse(
        false,
        "Method not allowed.",
        null,
        405
    );
} catch (Throwable $e) {
    // A simultaneous registration or edit can still hit a unique key after the pre-check.
    if ($e instanceof mysqli_sql_exception && (int)$e->getCode() === 1062) {
        sendResponse(false, "Phone number or Member ID already in use. Please check the record.", null, 409);
    }
    error_log(
        "Customer API Error: " . $e->getMessage()
    );

    sendResponse(
        false,
        "A server error occurred. Please check the server log.",
        null,
        500
    );
}
