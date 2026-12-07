
<?php
require_once 'config/db.php';

$stmt = $pdo->query("
    SELECT
        medicine_id,
        medicine_code,
        medicine_name,
        brand,
        category,
        dosage_form,
        unit_price,
        stock_quantity,
        min_stock,
        barcode
    FROM medicines
    WHERE is_active = 1
    ORDER BY medicine_id
");

$medicines = $stmt->fetchAll();

$categories = [
    'All Medicines',
    'Analgesic',
    'Gastrointestinal',
    'Antibiotic',
    'Antihistamine',
    'Respiratory',
    'Antidiabetic',
    'ENT & Oral Care'
];
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>MediCare | Sales & Transactions</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="css/sidebar.css">

    <link rel="stylesheet"
          href="css/sales.css">

    <script src="https://unpkg.com/lucide@latest"></script>

</head>

<body>

<div class="app-container">

    <?php include 'sidebar.php'; ?>


    <main class="main-content">

        <!-- HEADER -->

        <header class="topbar">

            <div class="date-pill">
                <i data-lucide="calendar"></i>
                <span id="currentDate"></span>
            </div>


            <div class="user-profile">

                <div class="user-info">

                    <span class="user-name">
                        Siti Aminah, RPh
                    </span>

                    <span class="user-role">
                        Chief Pharmacist
                    </span>

                </div>

                <div class="avatar">
                    SA
                </div>

            </div>

        </header>


        <div class="sales-workspace">


            <!-- MEDICINE CATALOG -->

            <section class="catalog-panel">

                <h2 class="section-title">
                    <i data-lucide="shopping-bag"></i>
                    Quick Dispensing & Catalog
                </h2>


                <div class="search-row">

                    <div class="search-box">

                        <i data-lucide="search"></i>

                        <input
                            type="text"
                            id="searchInput"
                            placeholder="Search medicine by name, id, or barcode..."
                        >

                    </div>


                    <button class="scan-btn" id="scanBtn">

                        <i data-lucide="scan-line"></i>

                        Scan

                    </button>

                </div>


                <!-- CATEGORIES -->

                <div class="category-list">

                    <?php foreach ($categories as $index => $category): ?>

                        <button
                            type="button"
                            class="category-btn <?= $index === 0 ? 'active' : '' ?>"
                            data-category="<?= htmlspecialchars($category) ?>"
                        >
                            <?= htmlspecialchars($category) ?>
                        </button>

                    <?php endforeach; ?>

                </div>


                <!-- MEDICINE CARDS -->

                <div class="medicine-grid" id="medicineGrid">

                    <?php foreach ($medicines as $medicine): ?>

                        <?php
                        $stock = (int)$medicine['stock_quantity'];
                        $minimum = (int)$medicine['min_stock'];

                        $lowStock = $stock <= $minimum;
                        ?>

                        <article
                            class="medicine-card"

                            data-id="<?= (int)$medicine['medicine_id'] ?>"

                            data-name="<?= htmlspecialchars($medicine['medicine_name']) ?>"

                            data-code="<?= htmlspecialchars($medicine['medicine_code']) ?>"

                            data-category="<?= htmlspecialchars($medicine['category']) ?>"

                            data-price="<?= htmlspecialchars($medicine['unit_price']) ?>"

                            data-stock="<?= $stock ?>"

                            data-barcode="<?= htmlspecialchars($medicine['barcode'] ?? '') ?>"
                        >

                            <div class="medicine-card-top">

                                <span class="stock-badge <?= $lowStock ? 'low-stock' : '' ?>">

                                    <?php if ($stock <= 0): ?>

                                        Out of Stock

                                    <?php elseif ($lowStock): ?>

                                        Low: <?= $stock ?> left

                                    <?php else: ?>

                                        In Stock: <?= $stock ?>

                                    <?php endif; ?>

                                </span>


                                <span class="medicine-code">

                                    <?= htmlspecialchars($medicine['medicine_code']) ?>

                                </span>

                            </div>


                            <h3 class="medicine-name">

                                <?= htmlspecialchars($medicine['medicine_name']) ?>

                            </h3>


                            <p class="medicine-description">

                                <?= htmlspecialchars($medicine['brand'] . ' • ' . $medicine['dosage_form']) ?>

                            </p>


                            <div class="medicine-card-bottom">

                                <strong>

                                    RM <?= number_format($medicine['unit_price'], 2) ?>

                                </strong>


                                <button
                                    type="button"
                                    class="add-btn"
                                    <?= $stock <= 0 ? 'disabled' : '' ?>
                                >

                                    <i data-lucide="plus"></i>
                                    Add

                                </button>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>


                <p id="noResults" class="no-results" hidden>
                    No medicines found.
                </p>

            </section>



            <!-- RIGHT COLUMN -->

            <aside class="right-column">


                <!-- CUSTOMER MEMBERSHIP -->

                <section class="right-panel member-panel">

                    <h2 class="section-title">

                        <i data-lucide="user-round"></i>

                        Customer & Loyalty Membership

                    </h2>


                    <div class="member-search">

                        <div class="phone-input">

                            <i data-lucide="phone"></i>

                            <input
                                type="text"
                                id="phoneInput"
                                placeholder="Enter phone number"
                            >

                        </div>


                        <button
                            type="button"
                            id="checkMemberBtn"
                        >

                            Check Member

                        </button>

                    </div>


                    <div
                        class="customer-card"
                        id="customerCard"
                        hidden
                    >

                        <div class="customer-avatar">
                            TM
                        </div>

                        <div class="customer-info">

                            <strong id="customerName">
                                Customer
                            </strong>

                            <small id="customerPhone"></small>

                        </div>

                        <i data-lucide="badge-check"
                           class="member-check"></i>

                    </div>


                    <div class="membership-options">

                        <label>
                            <input
                                type="radio"
                                name="membership"
                                value="standard"
                                checked
                            >
                            <span>Standard (0% off)</span>
                        </label>


                        <label>
                            <input
                                type="radio"
                                name="membership"
                                value="member"
                            >
                            <span>Customer Membership (5% off)</span>
                        </label>


                        <label>
                            <input
                                type="radio"
                                name="membership"
                                value="staff"
                            >
                            <span>Staff Rate (10% off)</span>
                        </label>

                    </div>


                    <p id="memberMessage" class="message"></p>

                </section>



                <!-- CART -->

                <section class="right-panel cart-panel">

                    <div class="cart-heading">

                        <h2>
                            Cart Items

                            <span id="cartCount">
                                0 items
                            </span>

                        </h2>


                        <button
                            type="button"
                            id="resetCart"
                            class="reset-btn"
                        >
                            Reset Cart
                        </button>

                    </div>


                    <div id="cartItems" class="cart-items">

                        <p class="empty-cart">
                            Your cart is empty.
                        </p>

                    </div>



                    <!-- TOTAL SUMMARY -->

                    <div class="summary-box">

                        <div class="summary-row">

                            <span>Subtotal</span>

                            <strong id="subtotal">
                                RM 0.00
                            </strong>

                        </div>


                        <div class="summary-row discount-row">

                            <span>
                                Membership Discount
                                (<span id="discountRate">0</span>%)
                            </span>

                            <strong id="discount">
                                - RM 0.00
                            </strong>

                        </div>


                        <div class="summary-row">

                            <span>Tax / SST</span>

                            <strong id="tax">
                                RM 0.00
                            </strong>

                        </div>


                        <div class="grand-total">

                            <div>

                                <small>TOTAL PAYABLE</small>

                                <p>Inclusive of roundings</p>

                            </div>


                            <strong id="total">
                                RM 0.00
                            </strong>

                        </div>

                    </div>



                    <!-- PAYMENT -->

                    <div class="payment-section">

                        <p class="payment-label">
                            SELECT SETTLEMENT TENDER
                        </p>


                        <div class="payment-options">

                            <button
                                type="button"
                                class="payment-btn active"
                                data-method="cash"
                            >

                                <i data-lucide="banknote"></i>

                                <strong>Cash</strong>

                            </button>


                            <button
                                type="button"
                                class="payment-btn"
                                data-method="duitnow"
                            >

                                <i data-lucide="qr-code"></i>

                                <strong>DuitNow QR</strong>

                            </button>


                            <button
                                type="button"
                                class="payment-btn"
                                data-method="card"
                            >

                                <i data-lucide="credit-card"></i>

                                <strong>Card / MyDebit</strong>

                            </button>

                        </div>


                        <div class="cash-row" id="cashRow">

                            <label for="cashTendered">
                                Cash Tendered:
                            </label>

                            <span>RM</span>

                            <input
                                type="number"
                                id="cashTendered"
                                min="0"
                                step="0.01"
                                value="100.00"
                            >

                        </div>


                        <div class="change-row">

                            <span>
                                <i data-lucide="circle-dollar-sign"></i>
                                Change Due:
                            </span>

                            <strong id="changeDue">
                                RM 0.00
                            </strong>

                        </div>


                        <button
                            type="button"
                            id="confirmBtn"
                            class="confirm-btn"
                        >

                            <i data-lucide="receipt"></i>

                            Confirm & Complete Transaction

                        </button>


                        <p
                            id="transactionMessage"
                            class="message"
                        ></p>

                    </div>

                </section>

            </aside>

        </div>

    </main>

</div>


<script src="js/sidebar.js"></script>

<script src="js/sales.js"></script>

<script>
    if (window.lucide) {
        window.lucide.createIcons();
    }
</script>

</body>
</html>
