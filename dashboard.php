<?php
session_start();

// Load database connection
require_once __DIR__ . '/config/database.php';

// Load session validation
require_once __DIR__ . '/auth/session-check.php';

// Validate current staff session
if (!validateStaffSession($conn)) {

    // Clear session variables
    $_SESSION = [];

    // Remove session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // Destroy invalid session
    session_destroy();

    // Redirect to login page
    header("Location: index.php");
    exit();
}

// Retrieve logged-in staff information
$staffName = $_SESSION['full_name'];
$staffRole = $_SESSION['role'];

// Retrieve low-stock and out-of-stock medicines
$lowStockQuery = "
    SELECT
        m.medicine_id,
        m.medicine_name,
        m.dosage,
        m.dosage_form,
        m.category,
        m.brand_name,
        m.minimum_stock,
        COALESCE(SUM(mb.stock_quantity), 0) AS total_stock
    FROM medicine m
    LEFT JOIN medicine_batch mb
        ON m.medicine_id = mb.medicine_id
        AND mb.expiry_date >= CURDATE()
    GROUP BY
        m.medicine_id,
        m.medicine_name,
        m.dosage,
        m.dosage_form,
        m.category,
        m.brand_name,
        m.minimum_stock
    HAVING total_stock < m.minimum_stock
        OR total_stock = 0
    ORDER BY total_stock ASC, m.medicine_name ASC
";

$lowStockResult = $conn->query($lowStockQuery);

// Retrieve near-expiry medicine batches
$nearExpiryQuery = "
    SELECT
        m.medicine_name,
        m.dosage,
        m.brand_name,
        m.dosage_form,
        mb.batch_number,
        mb.expiry_date
    FROM medicine_batch mb
    INNER JOIN medicine m
        ON mb.medicine_id = m.medicine_id
    WHERE mb.expiry_date BETWEEN CURDATE()
        AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)
        AND mb.stock_quantity > 0
    ORDER BY mb.expiry_date ASC
";

$nearExpiryResult = $conn->query($nearExpiryQuery);

// Count near-expiry batches
$nearExpiryCount = $nearExpiryResult
    ? $nearExpiryResult->num_rows
    : 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | MPMMS</title>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/topbar.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body>

    <!-- Shared Sidebar -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">

        <!-- Shared Topbar -->
        <header class="topbar">

            <div class="date-pill">
                <i data-lucide="calendar-days"></i>
                <span id="dateTime"></span>
            </div>

            <div class="user-profile">

                <div class="user-info">
                    <div class="user-name">
                        <?= htmlspecialchars($staffName) ?>
                    </div>
                    <div class="user-role">
                        <?= htmlspecialchars($staffRole) ?>
                    </div>
                </div>

                <div class="avatar avatar-initials"
                    role="img"
                    aria-label="<?= htmlspecialchars($staffName) ?>">
                    <?php
                    $nameParts = preg_split('/\s+/', trim($staffName));
                    $initials = '';

                    foreach (array_slice($nameParts, 0, 2) as $part) {
                        $initials .= strtoupper(substr($part, 0, 1));
                    }

                    echo htmlspecialchars($initials);
                    ?>
                </div>

            </div>

        </header>


        <!-- Dashboard Content -->
        <section class="dashboard-content">

            <!-- Welcome Banner -->
            <div class="welcome-banner">

                <span>Pharmacy Shift</span>

                <h1>
                    Selamat Datang, Pharmacist <?= htmlspecialchars($staffName) ?>
                </h1>

            </div>


            <!-- Dashboard Tables -->
            <div class="dashboard-tables">

                <!-- Critical Low Stock -->
                <section class="dashboard-card">

                    <div class="card-heading">
                        <div class="card-title">
                            <div class="card-icon stock-icon">
                                <i data-lucide="archive"></i>
                            </div>

                            <h2>Critical Low-Stock Medicines</h2>
                        </div>
                    </div>


                    <div class="table-container">

                        <table>
                            <thead>
                                <tr>
                                    <th>MEDICINE NAME</th>
                                    <th>CATEGORY</th>
                                    <th>STOCK/BUFFER</th>
                                    <th>STATUS</th>
                                    <th>ACTION</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if ($lowStockResult && $lowStockResult->num_rows > 0): ?>

                                    <?php while ($row = $lowStockResult->fetch_assoc()): ?>

                                        <?php
                                        $stock = (int) $row['total_stock'];
                                        $minimum = (int) $row['minimum_stock'];

                                        // Calculate stock percentage
                                        $percentage = $minimum > 0
                                            ? min(100, ($stock / $minimum) * 100)
                                            : 0;

                                        // Determine stock status
                                        if ($stock === 0) {
                                            $status = 'Out of Stock';
                                            $statusClass = 'out-of-stock';
                                        } elseif ($stock <= ($minimum * 0.5)) {
                                            $status = 'Critically Low';
                                            $statusClass = 'critical';
                                        } else {
                                            $status = 'Low Stock';
                                            $statusClass = 'low';
                                        }
                                        ?>

                                        <tr>
                                            <td>
                                                <strong>
                                                    <?= htmlspecialchars($row['medicine_name'] . ' ' . $row['dosage']) ?>
                                                </strong>

                                                <small>
                                                    <?= htmlspecialchars($row['brand_name'] ?? '') ?>
                                                    •
                                                    <?= htmlspecialchars($row['dosage_form']) ?>
                                                </small>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($row['category']) ?>
                                            </td>

                                            <td>
                                                <div class="stock-buffer">

                                                    <span class="stock-quantity">
                                                        <?= $stock ?> units
                                                    </span>

                                                    <span class="stock-minimum">
                                                        Min: <?= $minimum ?>
                                                    </span>

                                                    <div class="stock-progress">
                                                        <div class="stock-progress-fill"
                                                            style="width: <?= $percentage ?>%;">
                                                        </div>
                                                    </div>

                                                </div>
                                            </td>

                                            <td>
                                                <span class="status <?= $statusClass ?>">
                                                    <?= $status ?>
                                                </span>
                                            </td>

                                            <td>
                                                <a href="medicine-inventory.php"
                                                    class="restock-button">
                                                    Restock
                                                </a>
                                            </td>
                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="5" style="text-align: center;">
                                            <?= $lowStockResult
                                                ? 'No low-stock medicines found.'
                                                : 'Unable to retrieve stock data.' ?>
                                        </td>
                                    </tr>

                                <?php endif; ?>
                            </tbody>
                        </table>

                    </div>


                </section>


                <!-- NEAR-EXPIRY BATCHES -->

                <section class="dashboard-card">

                    <div class="card-heading">
                        <div class="card-title">
                            <div class="card-icon expiry-icon">
                                <i data-lucide="hourglass"></i>
                            </div>

                            <h2>Near-Expiry Batches</h2>
                        </div>

                        <span class="batch-alert-count">
                            <?= $nearExpiryCount ?>
                            <?= $nearExpiryCount === 1 ? 'Batch Alerted' : 'Batches Alerted' ?>
                        </span>
                    </div>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>MEDICINE NAME</th>
                                    <th>BATCH NO</th>
                                    <th>EXPIRY DATE</th>
                                    <th>DAYS LEFT</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if ($nearExpiryResult && $nearExpiryResult->num_rows > 0): ?>

                                    <?php while ($row = $nearExpiryResult->fetch_assoc()): ?>

                                        <tr>
                                            <td>
                                                <strong>
                                                    <?= htmlspecialchars($row['medicine_name'] . ' ' . $row['dosage']) ?>
                                                </strong>

                                                <small>
                                                    <?= htmlspecialchars($row['brand_name'] ?? '') ?>
                                                    •
                                                    <?= htmlspecialchars($row['dosage_form']) ?>
                                                </small>
                                            </td>

                                            <td>
                                                <span class="batch-badge">
                                                    <?= htmlspecialchars($row['batch_number']) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?= date('d/m/Y', strtotime($row['expiry_date'])) ?>
                                            </td>

                                            <td>
                                                <span class="expiry-text"
                                                    data-expiry="<?= htmlspecialchars($row['expiry_date']) ?>">
                                                    --
                                                </span>
                                            </td>
                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="4" style="text-align: center;">
                                            <?= $nearExpiryResult
                                                ? 'No near-expiry batches found.'
                                                : 'Unable to retrieve expiry data.' ?>
                                        </td>
                                    </tr>

                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </section>

            </div>
        </section>

    </main>

    <script src="js/sidebar.js"></script>
    <script src="js/dashboard.js"></script>

</body>

</html>