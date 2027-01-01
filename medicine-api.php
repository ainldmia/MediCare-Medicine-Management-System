<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Kuala_Lumpur');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

class InventoryError extends RuntimeException {}

function inventoryQuery(mysqli $conn, string $sql, array $args = [])
{
    $stmt = $conn->prepare($sql);
    if ($args) {
        $stmt->bind_param(str_repeat('s', count($args)), ...$args);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result;
}

// Derive totals and batch badges from the same snapshot and database date.
function inventoryRows(mysqli $conn): array
{
    $result = $conn->query("
        SELECT m.*, b.batch_id, b.batch_number, b.date_received, b.expiry_date,
               b.stock_quantity,
               CASE WHEN b.expiry_date < CURDATE() THEN 'Expired'
                    WHEN b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
                        THEN 'Nearing Expiry'
                    ELSE 'Valid' END AS batch_status
        FROM medicine m
        LEFT JOIN medicine_batch b ON b.medicine_id = m.medicine_id
        ORDER BY m.medicine_id, b.expiry_date, b.batch_id
    ");
    $items = [];
    $batchKeys = array_flip([
        'batch_id',
        'batch_number',
        'date_received',
        'expiry_date',
        'stock_quantity',
        'batch_status'
    ]);
    while ($row = $result->fetch_assoc()) {
        $id = $row['medicine_id'];
        if (!isset($items[$id])) {
            $items[$id] = array_diff_key($row, $batchKeys) + [
                'total_stock' => 0,
                'usable_stock' => 0,
                'valid_stock' => 0,
                'nearing_expiry_stock' => 0,
                'expired_stock' => 0,
                'batch_count' => 0,
                'batches' => []
            ];
        }
        if ($row['batch_id'] === null) {
            continue;
        }
        $qty = (int)$row['stock_quantity'];
        $row['stock_quantity'] = $qty;
        $items[$id]['batches'][] = array_intersect_key($row, $batchKeys) + ['medicine_id' => $id];
        $items[$id]['batch_count']++;
        if ($qty <= 0) {
            continue;
        }
        if ($row['batch_status'] === 'Expired') {
            $items[$id]['expired_stock'] += $qty;
            continue;
        }
        $field = $row['batch_status'] === 'Valid' ? 'valid_stock' : 'nearing_expiry_stock';
        $items[$id][$field] += $qty;
        $items[$id]['total_stock'] += $qty;
        $items[$id]['usable_stock'] += $qty;
    }
    return array_values($items);
}

function inventoryText(array $data, string $key, int $limit, bool $optional = false): string
{
    $value = $data[$key] ?? '';
    $label = ucfirst(str_replace('_', ' ', $key));
    if (!is_string($value) || preg_match('/[\x00-\x1f\x7f]/', $value)) {
        throw new InventoryError("Invalid $label.", 422);
    }
    $value = preg_replace('/^\s+|\s+$/u', '', $value);
    if ((!$optional && $value === '') || preg_match_all('/./us', $value) > $limit) {
        throw new InventoryError("$label must contain up to $limit characters.", 422);
    }
    return $value;
}

function inventoryInteger($value, int $minimum): int
{
    if ((!is_int($value) && !is_string($value)) ||
        !preg_match('/^[0-9]+$/D', (string)$value) ||
        $value < $minimum || $value > 2147483647
    ) {
        throw new InventoryError("Enter a whole number between $minimum and 2147483647.", 422);
    }
    return (int)$value;
}

function inventoryDate(array $data, string $key): string
{
    $date = inventoryText($data, $key, 10);
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '1000-01-01') {
        throw new InventoryError('Please enter a valid date.', 422);
    }
    return $date;
}

function saveMedicine(mysqli $conn, string $id, array $data, bool $create): string
{
    $name = inventoryText($data, 'medicine_name', 150);
    $dose = inventoryText($data, 'dosage', 100);
    $form = inventoryText($data, 'dosage_form', 50);
    $category = inventoryText($data, 'category', 100);
    $brand = inventoryText($data, 'brand_name', 150, true);
    $price = $data['unit_price'] ?? null;
    $minimum = inventoryInteger($data['minimum_stock'] ?? null, 0);
    if ($dose === '-') {
        throw new InventoryError('Specify the dosage.', 422);
    }
    if (
        !is_numeric($price) || !preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D', (string)$price)
        || $price <= 0
    ) {
        throw new InventoryError('Enter a positive price with up to two decimal places.', 422);
    }
    $duplicates = inventoryQuery($conn, "
        SELECT medicine_id FROM medicine
        WHERE medicine_id <> ? AND LOWER(TRIM(medicine_name)) = LOWER(?)
          AND LOWER(REPLACE(dosage, ' ', '')) = LOWER(REPLACE(?, ' ', ''))
        LIMIT 1", [$id, $name, $dose]);
    if ($duplicates->num_rows) {
        throw new InventoryError('This medicine name and dosage already exist.', 409);
    }
    $values = [$name, $dose, $form, $category, $brand === '' ? null : $brand, $price, $minimum, $id];
    if ($create) {
        inventoryQuery($conn, "INSERT INTO medicine
            (medicine_name, dosage, dosage_form, category, brand_name, unit_price, minimum_stock, medicine_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)", $values);
        return 'Medicine added successfully.';
    }
    inventoryQuery($conn, "UPDATE medicine SET medicine_name = ?, dosage = ?, dosage_form = ?,
        category = ?, brand_name = ?, unit_price = ?, minimum_stock = ? WHERE medicine_id = ?", $values);
    return 'Medicine updated successfully.';
}

function receiveBatch(mysqli $conn, string $id, array $data): string
{
    $number = strtoupper(inventoryText($data, 'batch_number', 50));
    if (!preg_match('/^[A-Z0-9-]+$/D', $number) || !preg_match('/[A-Z0-9]/', $number)) {
        throw new InventoryError('Use letters, digits and optional hyphens for the batch number.', 422);
    }
    $qty = inventoryInteger($data['stock_quantity'] ?? null, 1);
    $received = inventoryDate($data, 'date_received');
    $expiry = inventoryDate($data, 'expiry_date');
    $today = $conn->query("SELECT CURDATE() AS today")->fetch_assoc()['today'];
    if ($received > $today || $expiry < $today || $expiry <= $received) {
        throw new InventoryError('Check the dates. Stock must be received by today, unexpired and expire after receipt.', 422);
    }
    // Batch numbers must be unique across the entire inventory.
    $duplicate = inventoryQuery($conn, "SELECT batch_id FROM medicine_batch
        WHERE UPPER(TRIM(batch_number)) = ? LIMIT 1", [$number]);
    if ($duplicate->num_rows) {
        throw new InventoryError('This batch number is already registered. Use a different number.', 409);
    }
    inventoryQuery($conn, "INSERT INTO medicine_batch
        (medicine_id, batch_number, date_received, expiry_date, stock_quantity)
        VALUES (?, ?, ?, ?, ?)", [$id, $number, $received, $expiry, $qty]);
    return 'Stock added successfully.';
}

function removeMedicine(mysqli $conn, string $id): string
{
    $batches = inventoryQuery($conn, "SELECT batch_id, stock_quantity FROM medicine_batch
        WHERE medicine_id = ? FOR UPDATE", [$id]);
    $sales = inventoryQuery($conn, "SELECT 1 FROM sales_transaction_records r
        JOIN medicine_batch b ON b.batch_id = r.batch_id
        WHERE b.medicine_id = ? LIMIT 1 FOR UPDATE", [$id]);
    if ($sales->num_rows) {
        throw new InventoryError('Cannot delete a medicine linked to sales history.', 409);
    }
    while ($batch = $batches->fetch_assoc()) {
        if ((int)$batch['stock_quantity'] !== 0) {
            throw new InventoryError('Cannot delete while any batch has stock, including expired stock.', 409);
        }
    }
    inventoryQuery($conn, "DELETE FROM medicine_batch WHERE medicine_id = ?", [$id]);
    inventoryQuery($conn, "DELETE FROM medicine WHERE medicine_id = ?", [$id]);
    return 'Medicine deleted successfully.';
}

function changeInventory(mysqli $conn, string $method, array $data): string
{
    $id = strtoupper(inventoryText($data, 'medicine_id', 20));
    if (!preg_match('/^MED-[0-9]{3,16}$/D', $id)) {
        throw new InventoryError('Enter a medicine ID such as MED-016.', 422);
    }
    $action = $data['action'] ?? '';
    if ($method === 'POST' && !in_array($action, ['add_medicine', 'add_stock'], true)) {
        throw new InventoryError('Invalid action.', 400);
    }
    $create = $method === 'POST' && $action === 'add_medicine';

    // Serialize this API's cross-medicine uniqueness checks through commit.
    $lock = $conn->query("SELECT GET_LOCK('mpmms.inventory.write', 5) AS acquired")->fetch_assoc();
    if ((int)$lock['acquired'] !== 1) {
        throw new InventoryError('Inventory is busy. Please try again.', 503);
    }
    try {
        $conn->begin_transaction();
        try {
            $exists = inventoryQuery($conn, "SELECT medicine_id FROM medicine
                WHERE medicine_id = ? FOR UPDATE", [$id])->num_rows > 0;
            if ($create && $exists) {
                throw new InventoryError('Medicine ID already exists. Refresh and try again.', 409);
            }
            if (!$create && !$exists) {
                throw new InventoryError('Medicine not found.', 404);
            }
            if ($method === 'DELETE') {
                $message = removeMedicine($conn, $id);
            } elseif ($method === 'POST' && $action === 'add_stock') {
                $message = receiveBatch($conn, $id, $data);
            } else {
                $message = saveMedicine($conn, $id, $data, $create);
            }
            $conn->commit();
            return $message;
        } catch (Throwable $e) {
            $conn->rollback();
            throw $e;
        }
    } finally {
        $conn->query("SELECT RELEASE_LOCK('mpmms.inventory.write')");
    }
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../auth/session-check.php';
    if (!validateStaffSession($conn)) {
        throw new InventoryError('Session expired. Please sign in again.', 401);
    }
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'GET') {
        $response = [
            'success' => true,
            'message' => 'Medicines retrieved successfully.',
            'data' => inventoryRows($conn)
        ];
    } else {
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            header('Allow: GET, POST, PUT, PATCH, DELETE');
            throw new InventoryError('Method not allowed.', 405);
        }
        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')
        ) {
            throw new InventoryError('Security token invalid. Please refresh the page.', 403);
        }
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            throw new InventoryError('Invalid request data.', 400);
        }
        $response = ['success' => true, 'message' => changeInventory($conn, $method, $data), 'data' => []];
    }
} catch (InventoryError $e) {
    http_response_code($e->getCode());
    $response = ['success' => false, 'message' => $e->getMessage(), 'data' => []];
} catch (Throwable $e) {
    error_log('Inventory error: ' . $e->getMessage());
    http_response_code(500);
    $response = ['success' => false, 'message' => 'Inventory operation failed. Please refresh and try again.', 'data' => []];
}
echo json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE);
