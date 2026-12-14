<?php
// ==========================================
// FRONTEND SAMPLE DATA ONLY
// No database connection required
// ==========================================

$transactions = [
    [
        'receipt_number' => 'RCP001',
        'date' => '2026-12-08 09:15:00',
        'customer_name' => 'Nur Aisyah',
        'phone' => '012-3456789',
        'customer_type' => 'Member',
        'pricing_type' => 'Member',
        'payment_method' => 'Cash',
        'subtotal' => 50.00,
        'discount' => 2.50,
        'tax' => 2.85,
        'total' => 50.35,
        'cash' => 60.00,
        'change' => 9.65,
        'staff' => 'Siti Aminah',
        'items' => [
            ['name' => 'Paracetamol', 'dosage' => '500 mg', 'qty' => 2, 'price' => 14.50, 'subtotal' => 29.00],
            ['name' => 'Cetirizine', 'dosage' => '10 mg', 'qty' => 1, 'price' => 16.50, 'subtotal' => 16.50]
        ]
    ],
    [
        'receipt_number' => 'RCP002',
        'date' => '2026-12-08 10:30:00',
        'customer_name' => 'Walk-in Customer',
        'phone' => '-',
        'customer_type' => 'Walk-in',
        'pricing_type' => 'Normal',
        'payment_method' => 'DuitNow QR',
        'subtotal' => 42.00,
        'discount' => 0.00,
        'tax' => 2.52,
        'total' => 44.52,
        'cash' => 44.52,
        'change' => 0.00,
        'staff' => 'Siti Aminah',
        'items' => [
            ['name' => 'Gaviscon Double Action', 'dosage' => '500 mg + 213 mg', 'qty' => 2, 'price' => 21.00, 'subtotal' => 42.00]
        ]
    ],
    [
        'receipt_number' => 'RCP003',
        'date' => '2026-12-08 11:45:00',
        'customer_name' => 'Ahmad Firdaus',
        'phone' => '0139876543',
        'customer_type' => 'Staff',
        'pricing_type' => 'Staff',
        'payment_method' => 'Card',
        'subtotal' => 100.00,
        'discount' => 10.00,
        'tax' => 5.40,
        'total' => 95.40,
        'cash' => 100.00,
        'change' => 4.60,
        'staff' => 'Siti Aminah',
        'items' => [
            ['name' => 'Amoxicillin', 'dosage' => '500 mg', 'qty' => 5, 'price' => 12.00, 'subtotal' => 60.00],
            ['name' => 'Cetirizine', 'dosage' => '10 mg', 'qty' => 2, 'price' => 16.50, 'subtotal' => 33.00]
        ]
    ],
    [
        'receipt_number' => 'RCP004',
        'date' => '2026-12-08 13:20:00',
        'customer_name' => 'Siti Nurhaliza',
        'phone' => '0145678912',
        'customer_type' => 'Member',
        'pricing_type' => 'Member',
        'payment_method' => 'Cash',
        'subtotal' => 30.00,
        'discount' => 1.50,
        'tax' => 1.71,
        'total' => 30.21,
        'cash' => 50.00,
        'change' => 19.79,
        'staff' => 'Siti Aminah',
        'items' => [
            ['name' => 'Omeprazole', 'dosage' => '20 mg', 'qty' => 2, 'price' => 15.00, 'subtotal' => 30.00]
        ]
    ]
];
// AUTOMATIC RECEIPT CALCULATION

foreach ($transactions as &$t) {

    $subtotal = 0;

    foreach ($t['items'] as &$item) {
        $item['subtotal'] = round(
            $item['qty'] * $item['price'],
            2
        );

        $subtotal += $item['subtotal'];
    }

    unset($item);

    $discountRate = 0;

    if ($t['pricing_type'] === 'Member') {
        $discountRate = 0.05;
    } elseif ($t['pricing_type'] === 'Staff') {
        $discountRate = 0.10;
    }

    $t['subtotal'] = round($subtotal, 2);

    $t['discount'] = round(
        $subtotal * $discountRate,
        2
    );

    $t['tax'] = 0.00;

    $t['total'] = round(
        $t['subtotal'] - $t['discount'] + $t['tax'],
        2
    );

    if ($t['payment_method'] === 'Cash') {

        $t['change'] = round(
            $t['cash'] - $t['total'],
            2
        );
    } else {

        $t['cash'] = $t['total'];
        $t['change'] = 0.00;
    }
}

unset($t);

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($amount)
{
    return 'RM ' . number_format((float)$amount, 2);
}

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
                    <div class="user-name">Siti Aminah</div>
                    <div class="user-role">Pharmacy Admin</div>
                </div>

                <div class="avatar avatar-initials">SA</div>
            </div>

        </header>

        <!-- PAGE CONTENT -->
        <section class="receipt-content">

            <div class="receipt-page-heading">

                <div class="heading-icon">
                    <i data-lucide="receipt-text"></i>
                </div>

                <h1>Receipt Audit &amp; Documentation</h1>

                <button class="download-button" onclick="downloadReceipt()">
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

                        <?php foreach ($transactions as $index => $t): ?>

                            <a href="#"
                                class="transaction-item <?= $index === 0 ? 'selected' : '' ?>"
                                data-receipt="<?= e($t['receipt_number']) ?>"
                                data-date="<?= date('Y-m-d', strtotime($t['date'])) ?>"
                                data-customer="<?= e(strtolower($t['customer_name'])) ?>"
                                data-category="<?= e(strtolower($t['customer_type'])) ?>"
                                data-pricing="<?= e(strtolower($t['pricing_type'])) ?>">

                                <div class="transaction-top">

                                    <strong>#<?= e($t['receipt_number']) ?></strong>

                                    <span>
                                        <?= date('h:i A', strtotime($t['date'])) ?>
                                    </span>

                                </div>

                                <span class="transaction-tag <?= $t['pricing_type'] === 'Staff'
                                                                    ? 'staff-tag'
                                                                    : ($t['customer_type'] === 'Member'
                                                                        ? 'member-tag'
                                                                        : 'walkin-tag') ?>">
                                    <?= e($t['pricing_type'] === 'Staff' ? 'Staff -10%' : ($t['customer_type'] === 'Member' ? 'Member -5%' : 'Walk-in')) ?>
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
                                        <?= array_sum(array_column($t['items'], 'qty')) ?> items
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
                            Showing 1-4 of 4 records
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

                    <?php foreach ($transactions as $index => $t): ?>

                        <div class="official-receipt receipt-document"
                            id="receipt-<?= e($t['receipt_number']) ?>"
                            style="<?= $index === 0 ? '' : 'display:none;' ?>">

                            <div class="fiscal-header">
                                <strong>OFFICIAL FISCAL RECEIPT</strong>
                                <strong>SEVENS CARE PHARMACY</strong>
                            </div>

                            <!-- PHARMACY DETAILS -->
                            <div class="pharmacy-heading">

                                <div class="pharmacy-icon">
                                    <i data-lucide="shopping-basket"></i>
                                </div>

                                <h2>SEVENS CARE PHARMACY SDN BHD</h2>

                                <p>No 2, Jalan Pkcak 2 75450 Ayer Keroh Melaka</p>
                                <p>Tel: 06-2347777</p>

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
                                        Counter:
                                        <strong><?= e($t['staff']) ?></strong>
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
                                        <span class="category-badge <?= $t['customer_type'] === 'Member' ? 'category-member' : ($t['customer_type'] === 'Staff' ? 'category-staff' : 'category-walkin') ?>">
                                            <?= e($t['customer_type']) ?>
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
                                        Subtotal (<?= array_sum(array_column($t['items'], 'qty')) ?> items):
                                    </span>
                                    <strong><?= money($t['subtotal']) ?></strong>
                                </div>

                                <div class="discount-row">
                                    <span>
                                        <?php if ($t['pricing_type'] === 'Member'): ?>
                                            Member Discount (5%):
                                        <?php elseif ($t['pricing_type'] === 'Staff'): ?>
                                            Staff Discount (10%):
                                        <?php else: ?>
                                            Discount (0%):
                                        <?php endif; ?>
                                    </span>

                                    <strong>-<?= money($t['discount']) ?></strong>
                                </div>

                                <div>
                                    <span>SST Sales Tax:</span>
                                    <strong><?= money($t['tax']) ?></strong>
                                </div>

                                <div class="rounding-row">
                                    <span>Rounding Adjustment:</span>
                                    <strong>RM 0.00</strong>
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

                                <div class="barcode"></div>

                                <p>*<?= e($t['receipt_number']) ?>-MY*</p>

                            </div>

                            <!-- FOOTER -->
                            <div class="receipt-footer">

                                <h3>Thank you for choosing Sevens Care Pharmacy.</h3>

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
    <script src="js/receipt-management.js"></script>



</body>

</html>