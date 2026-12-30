<?php

// ==========================================
// RECEIPT MANAGEMENT - DATABASE BACKEND
// ==========================================

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/auth/session-check.php';

// Validate staff session
if (!validateStaffSession($conn)) {
    header("Location: index.php");
    exit;
}

header('Cache-Control: private, no-store');

// Shared issuer details for the preview and the PDF.
$pharmacyName = 'Sevens Care Pharmacy';
$pharmacyAddress = 'No 2, Jalan Pkcak 2 75450 Ayer Keroh Melaka';
$pharmacyPhone = '06-2347777';

$staffInitials = '';
$words = preg_split('/\s+/u', trim($_SESSION['full_name'] ?? ''), 3, PREG_SPLIT_NO_EMPTY);
foreach (array_slice($words ?: [], 0, 2) as $word) {
    if (preg_match('/^./u', $word, $match)) {
        $staffInitials .= $match[0];
    }
}
$staffInitials = strtoupper($staffInitials ?: 'S');
// ==========================================
// HELPER FUNCTIONS
// ==========================================

/** @param mixed $value */
function e($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

/** @param float|int|string $amount */
function money($amount): string
{
    return 'RM ' . number_format((float)$amount, 2);
}

function receiptQuery(mysqli $conn, string $sql)
{
    try {
        $result = $conn->query($sql);
        if ($result !== false) {
            return $result;
        }
        error_log('Receipt query failed: ' . $conn->error);
    } catch (mysqli_sql_exception $error) {
        error_log('Receipt query failed: ' . $error->getMessage());
    }
    http_response_code(500);
    exit('Unable to load receipts. Please contact your system administrator.');
}
// ==========================================
// GET RECEIPT AND TRANSACTION RECORDS
// ==========================================

$sql = "
    SELECT
        r.receipt_id,
        r.receipt_number,
        r.generate_date,

        st.transaction_id,
        st.transaction_date,
        st.customer_type,
        st.pricing_type,
        st.applied_discount_rate,
        st.subtotal,
        st.discount_amount,
        st.tax_amount,
        st.rounding_amount,
        st.total_amount,
        st.payment_method,
        st.cash_tendered,
        st.change_amount,

        COALESCE(c.full_name, CASE WHEN st.pricing_type = 'Staff' THEN 'Staff Customer' ELSE 'Walk-in Customer' END) AS customer_name,
        COALESCE(c.phone_number, '-') AS phone,

        COALESCE(s.full_name, '-') AS staff_name

    FROM receipt r

    INNER JOIN sales_transactions st
        ON r.transaction_id = st.transaction_id

    LEFT JOIN customer c
        ON st.customer_id = c.customer_id

    LEFT JOIN staff s
        ON st.staff_id = s.staff_id

    ORDER BY st.transaction_date DESC, st.transaction_id DESC
";

$result = receiptQuery($conn, $sql);

$transactions = [];

// ==========================================
// STORE TRANSACTION INFORMATION
// ==========================================

while ($row = $result->fetch_assoc()) {

    $transactionId = $row['transaction_id'];

    // Staff purchases can have customer_type Walk-in. Count each bill once.
    $category = 'walkin';
    if ($row['pricing_type'] === 'Staff') {
        $category = 'staff';
    } elseif ($row['pricing_type'] === 'Customer Membership' || $row['customer_type'] === 'Member') {
        $category = 'member';
    }
    $label = ['staff' => 'Staff', 'member' => 'Member', 'walkin' => 'Walk-in'][$category];

    // Old receipts may have no recorded rate. Never substitute today's settings.
    $rate = $row['applied_discount_rate'];
    $rateText = $rate === null ? '' : rtrim(rtrim(number_format((float)$rate, 2, '.', ''), '0'), '.') . '%';
    $tag = $label;
    if ($rateText !== '' && $category !== 'walkin') {
        $tag .= ((float)$rate > 0 ? ' -' : ' ') . $rateText;
    }
    $discountLabel = ($category === 'walkin' ? '' : $label . ' ') . 'Discount';
    if ($rateText !== '') {
        $discountLabel .= ' (' . $rateText . ')';
    }
    $transactions[$transactionId] = [

        'transaction_id' => $transactionId,

        'receipt_id' => $row['receipt_id'],

        'receipt_number' => $row['receipt_number'],

        'generate_date' => $row['generate_date'],

        'date' => $row['transaction_date'],

        'customer_name' => $row['customer_name'],

        'phone' => $row['phone'],

        'category' => $category,
        'label' => $label,
        'tag' => $tag,
        'discount_label' => $discountLabel,

        'payment_method' => $row['payment_method'],

        'subtotal' => (float)$row['subtotal'],

        'discount' => (float)$row['discount_amount'],

        'tax' => (float)$row['tax_amount'],

        'rounding' => (float)$row['rounding_amount'],

        'total' => (float)$row['total_amount'],

        'cash' => (float)$row['cash_tendered'],

        'change' => (float)$row['change_amount'],

        'staff' => $row['staff_name'],

        'items' => []
    ];
}

// ==========================================
// GET MEDICINE ITEMS
// SALES_TRANSACTION_RECORDS
// -> MEDICINE_BATCH
// -> MEDICINE
// ==========================================

$detailSQL = "

    SELECT
        str.transaction_id,
        str.quantity,
        str.unit_price,
        str.discount_amount,
        str.subtotal,

        m.medicine_name,
        m.dosage

    FROM sales_transaction_records str

    INNER JOIN medicine_batch mb
        ON str.batch_id = mb.batch_id

    INNER JOIN medicine m
        ON mb.medicine_id = m.medicine_id

    ORDER BY str.transaction_detail_id ASC

";

$detailResult = receiptQuery($conn, $detailSQL);

// ==========================================
// ATTACH MEDICINE ITEMS TO TRANSACTIONS
// ==========================================

while ($item = $detailResult->fetch_assoc()) {

    $transactionId = $item['transaction_id'];

    if (isset($transactions[$transactionId])) {

        $transactions[$transactionId]['items'][] = [

            'name' => $item['medicine_name'],

            'dosage' => $item['dosage'],

            'qty' => (int)$item['quantity'],

            'price' => (float)$item['unit_price'],

            'discount' => (float)$item['discount_amount'],

            'subtotal' => (float)$item['subtotal']

        ];
    }
}

// ==========================================
// FINAL TRANSACTION DATA
// ==========================================

foreach ($transactions as $id => $transaction) {
    $units = array_sum(array_column($transaction['items'], 'qty'));
    $transactions[$id]['item_count'] = $units . ($units === 1 ? ' item' : ' items');
}
unset($transaction);

$totalRecords = count($transactions);

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Receipt Management | MPMMS</title>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/topbar.css">
    <link rel="stylesheet" href="css/receipt-management.css">

    <script src="https://unpkg.com/lucide@latest"></script>

</head>

<body>

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">

            <div class="date-pill">
                <i data-lucide="calendar-days"></i>
                <span id="dateTime"></span>
            </div>

            <div class="user-profile">
                <div class="user-info">
                    <div class="user-name">
                        <?= e($_SESSION['full_name'] ?? 'Staff') ?>
                    </div>

                    <div class="user-role">
                        <?= e($_SESSION['role'] ?? 'Staff') ?>
                    </div>
                </div>

                <div class="avatar avatar-initials">
                    <?= e($staffInitials) ?>
                </div>
            </div>

        </header>

        <!-- PAGE CONTENT -->
        <section class="receipt-content">

            <div class="receipt-page-heading">

                <div class="heading-icon">
                    <i data-lucide="receipt-text"></i>
                </div>

                <h1>Receipt Audit &amp; Documentation</h1>

                <button class="download-button" type="button" disabled>
                    <i data-lucide="file-down"></i>
                    Download PDF
                </button>

            </div>

            <div class="receipt-layout">

                <!-- LEFT: TRANSACTION HISTORY -->
                <section class="history-card">

                    <div class="history-heading">

                        <div>
                            <h2>Transactions<br>History</h2>
                            <p><span id="totalCount"><?= $totalRecords ?></span> issued bills</p>
                        </div>

                        <div class="today-label">
                            <i data-lucide="calendar-days"></i>

                            <span id="selectedDate">Today</span>

                            <i data-lucide="chevron-down" class="date-arrow"></i>

                            <input type="date"
                                id="receiptDate"
                                aria-label="Select transaction date">
                        </div>

                    </div>

                    <!-- SEARCH -->
                    <div class="receipt-search">

                        <i data-lucide="search"></i>

                        <input
                            type="text"
                            id="searchInput"
                            placeholder="Search receipt number...">

                    </div>

                    <!-- FILTERS -->
                    <div class="receipt-filters">

                        <a href="#" class="active" data-filter="all">
                            All Bills (<span id="allCount">0</span>)
                        </a>

                        <a href="#" data-filter="member">
                            Members (<span id="memberCount">0</span>)
                        </a>

                        <a href="#" data-filter="walkin">
                            Walk-in (<span id="walkinCount">0</span>)
                        </a>

                        <a href="#" data-filter="staff">
                            Staff (<span id="staffCount">0</span>)
                        </a>

                    </div>

                    <!-- TRANSACTION LIST -->
                    <div class="transaction-list" id="transactionList">

                        <?php foreach ($transactions as $t): ?>

                            <a href="#"
                                class="transaction-item"
                                data-transaction-id="<?= (int)$t['transaction_id'] ?>"
                                data-receipt="<?= e($t['receipt_number']) ?>"
                                data-date="<?= date('Y-m-d', strtotime($t['date'])) ?>"
                                data-customer="<?= e(strtolower($t['customer_name'])) ?>"
                                data-category="<?= e($t['category']) ?>">

                                <div class="transaction-top">

                                    <strong>#<?= e($t['receipt_number']) ?></strong>

                                    <span>
                                        <?= date('h:i A', strtotime($t['date'])) ?>
                                    </span>

                                </div>

                                <span class="transaction-tag <?= e($t['category']) ?>-tag">
                                    <?= e($t['tag']) ?>

                                </span>

                                <div class="transaction-customer">

                                    <span>
                                        <i data-lucide="user-round"></i>
                                        <?= e($t['customer_name']) ?>
                                    </span>

                                    <strong><?= money($t['total']) ?></strong>

                                </div>

                                <div class="transaction-bottom">

                                    <span>
                                        <?php
                                        $paymentIcon = 'wallet';

                                        if ($t['payment_method'] === 'Cash') {
                                            $paymentIcon = 'banknote';
                                        } elseif ($t['payment_method'] === 'DuitNow QR') {
                                            $paymentIcon = 'qr-code';
                                        } elseif ($t['payment_method'] === 'Card') {
                                            $paymentIcon = 'credit-card';
                                        }
                                        ?>

                                        <i data-lucide="<?= e($paymentIcon) ?>"></i>
                                        <?= e($t['payment_method']) ?>
                                    </span>

                                    <small>
                                        <?= e($t['item_count']) ?>
                                    </small>

                                </div>

                            </a>

                        <?php endforeach; ?>

                        <div class="empty-state" id="emptyState" style="display:none;">
                            <i data-lucide="receipt"></i>
                            <p>No transactions found.</p>
                        </div>

                    </div>

                    <!-- PAGINATION -->
                    <div class="pagination">

                        <span id="paginationInfo">
                            Showing 0-0 of 0 records
                        </span>

                        <div>

                            <a href="#" id="prevPage" class="disabled">
                                <i data-lucide="chevron-left"></i>
                            </a>

                            <strong id="currentPage">1</strong>

                            <a href="#" id="nextPage" class="disabled">
                                <i data-lucide="chevron-right"></i>
                            </a>

                        </div>

                    </div>

                </section>

                <!-- RIGHT: RECEIPT PREVIEW -->
                <section class="receipt-preview">

                    <?php foreach ($transactions as $t): ?>

                        <div class="official-receipt receipt-document"
                            id="receipt-<?= e($t['receipt_number']) ?>"
                            style="display:none;">

                            <div class="fiscal-header">
                                <strong>OFFICIAL FISCAL RECEIPT</strong>
                                <strong><?= e(strtoupper($pharmacyName)) ?></strong>
                            </div>

                            <!-- PHARMACY DETAILS -->
                            <div class="pharmacy-heading">

                                <div class="pharmacy-icon">
                                    <i data-lucide="shopping-basket"></i>
                                </div>

                                <h2><?= e(strtoupper($pharmacyName)) ?> SDN BHD</h2>
                                <p><?= e($pharmacyAddress) ?></p>
                                <p>Tel: <?= e($pharmacyPhone) ?></p>

                                <div class="pharmacist-label">
                                    <i data-lucide="shield-check"></i>
                                    Pharmacist on Duty:
                                    <strong><?= e($t['staff']) ?></strong>
                                </div>

                            </div>

                            <!-- RECEIPT INFORMATION -->
                            <div class="receipt-information">

                                <div>

                                    <p>
                                        Receipt No:
                                        <strong><?= e($t['receipt_number']) ?></strong>
                                    </p>

                                    <p>
                                        Date &amp; Time:
                                        <strong><?= date('d/m/Y H:i:s', strtotime($t['date'])) ?></strong>
                                    </p>

                                    <p>
                                        Transaction ID:
                                        <strong><?= (int)$t['transaction_id'] ?></strong>
                                    </p>

                                </div>

                                <div class="customer-information">

                                    <p>
                                        Customer:
                                        <strong><?= e($t['customer_name']) ?></strong>
                                    </p>

                                    <p>
                                        Contact:
                                        <strong><?= e($t['phone']) ?></strong>
                                    </p>

                                    <p>
                                        Category:
                                        <span class="category-badge category-<?= e($t['category']) ?>">
                                            <?= e($t['label']) ?>
                                        </span>
                                    </p>

                                </div>

                            </div>

                            <!-- MEDICINE TABLE -->
                            <div class="medicine-table">

                                <table>

                                    <thead>
                                        <tr>
                                            <th>ITEM / DESCRIPTION</th>
                                            <th>QTY</th>
                                            <th>UNIT PRICE</th>
                                            <th>TOTAL</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php foreach ($t['items'] as $itemIndex => $item): ?>

                                            <tr>

                                                <td>
                                                    <?= $itemIndex + 1 ?>.
                                                    <?= e($item['name']) ?>
                                                    <?= e($item['dosage']) ?>
                                                </td>

                                                <td><?= (int)$item['qty'] ?></td>

                                                <td><?= money($item['price']) ?></td>

                                                <td><?= money($item['subtotal']) ?></td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                            <!-- TOTALS -->
                            <div class="receipt-totals">

                                <div>
                                    <span>
                                        Subtotal (<?= e($t['item_count']) ?>):
                                    </span>
                                    <strong><?= money($t['subtotal']) ?></strong>
                                </div>

                                <div class="discount-row">
                                    <span><?= e($t['discount_label']) ?>:</span>

                                    <strong><?= $t['discount'] > 0 ? '-' : '' ?><?= money($t['discount']) ?></strong>

                                </div>

                                <div>
                                    <span>SST Sales Tax:</span>
                                    <strong><?= money($t['tax']) ?></strong>
                                </div>

                                <div class="rounding-row">
                                    <span>Rounding Adjustment:</span>
                                    <strong><?= money($t['rounding']) ?></strong>
                                </div>

                                <div class="total-amount">
                                    <span>TOTAL AMOUNT</span>
                                    <strong><?= money($t['total']) ?></strong>
                                </div>

                            </div>

                            <!-- PAYMENT -->
                            <div class="payment-information">

                                <div class="payment-left">

                                    <div class="payment-row">
                                        <span>Payment Method:</span>
                                        <strong><?= e($t['payment_method']) ?></strong>
                                    </div>

                                    <div class="payment-row">
                                        <span>Cash Tendered:</span>
                                        <strong><?= money($t['cash']) ?></strong>
                                    </div>

                                </div>

                                <div class="payment-right">
                                    <span>Change Returned</span>
                                    <strong><?= money($t['change']) ?></strong>
                                </div>

                            </div>
                            <!-- BARCODE -->
                            <div class="barcode-area">

                                <canvas class="barcode" style="background:white;display:none" aria-label="Receipt barcode"></canvas>

                                <p>*<?= e($t['receipt_number']) ?>-MY*</p>

                            </div>

                            <!-- FOOTER -->
                            <div class="receipt-footer">

                                <h3>Thank you for choosing <?= e($pharmacyName) ?>.</h3>

                                <p>
                                    Please keep this receipt for prescription verification
                                    and warranty claims. In compliance with applicable
                                    Malaysian pharmacy regulations, dispensed medicines
                                    are subject to the pharmacy's return policy.
                                </p>

                            </div>

                        </div>

                    <?php endforeach; ?>

                    <div class="empty-receipt" id="emptyReceipt" style="display:none;">
                        <i data-lucide="receipt-text"></i>
                        <h2>No Receipt Selected</h2>
                        <p>Select a transaction from the history to view its receipt.</p>
                    </div>

                </section>

            </div>

        </section>

    </main>

    <!-- SCRIPTS -->
    <script src="js/sidebar.js"></script>
    <script src="js/receipt-management.js?v=6"></script>



</body>

</html>