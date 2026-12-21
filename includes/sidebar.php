<?php
$currentPage = basename($_SERVER['PHP_SELF']);

// Check staff role
$isAdmin = ($_SESSION['role'] ?? '') === 'Pharmacy Admin';

// Generate CSRF token if not available
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<aside class="sidebar">

    <div class="sidebar-top">

        <!-- Brand Logo -->
        <div class="brand">
            <div class="brand-logo">
                <img src="images/logo.png"
                    alt="MEDICARE Logo"
                    class="brand-logo-img">
            </div>

            <div class="brand-text">
                <h1>MediCare Medicine</h1>
                <span>Management System</span>
            </div>
        </div>

        <!-- Navigation Menu -->
        <div class="nav-section">

            <p class="nav-label">PHARMACY OPERATIONS</p>

            <ul class="nav-list">

                <!-- Staff Account Management -->
                <li class="nav-item <?php
                                    echo $isAdmin
                                        ? ($currentPage === 'staff-management.php' ? 'active' : '')
                                        : 'restricted';
                                    ?>">

                    <?php if ($isAdmin): ?>

                        <a href="staff-management.php">
                            <i data-lucide="users"></i>
                            <span class="nav-text-wrap">
                                Staff Account<br>Management
                            </span>
                            <span class="badge-admin">ADMIN</span>
                        </a>

                    <?php else: ?>

                        <a class="restricted-link"
                            role="link"
                            aria-disabled="true"
                            title="Access restricted to Pharmacy Admin only">

                            <i data-lucide="users"></i>
                            <span class="nav-text-wrap">
                                Staff Account<br>Management
                            </span>
                            <i data-lucide="lock" class="restricted-lock"></i>

                        </a>

                    <?php endif; ?>

                </li>

                <!-- Stock Management -->
                <li class="nav-item <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
                    <a href="dashboard.php">
                        <i data-lucide="package"></i>
                        <span>Stock Management</span>
                    </a>
                </li>

                <!-- Medicine Inventory -->
                <li class="nav-item <?php echo $currentPage === 'medicine-inventory.php' ? 'active' : ''; ?>">
                    <a href="medicine-inventory.php">
                        <i data-lucide="archive"></i>
                        <span>Medicine Inventory</span>
                    </a>
                </li>

                <!-- Sales & Transactions -->
                <li class="nav-item <?php echo $currentPage === 'sales-transactions.php' ? 'active' : ''; ?>">
                    <a href="sales-transactions.php">
                        <i data-lucide="shopping-cart"></i>
                        <span>Sales &amp; Transactions</span>
                    </a>
                </li>

                <!-- Best-Selling Medicines -->
                <li class="nav-item <?php echo $currentPage === 'best-selling.php' ? 'active' : ''; ?>">
                    <a href="best-selling.php">
                        <i data-lucide="trending-up"></i>
                        <span>Best-Selling Medicines</span>
                    </a>
                </li>

                <!-- Customer Membership -->
                <li class="nav-item <?php echo $currentPage === 'customer-membership.php' ? 'active' : ''; ?>">
                    <a href="customer-membership.php">
                        <i data-lucide="user-check"></i>
                        <span>Customer Membership</span>
                    </a>
                </li>

                <!-- Receipt Management -->
                <li class="nav-item <?php echo $currentPage === 'receipt-management.php' ? 'active' : ''; ?>">
                    <a href="receipt-management.php">
                        <i data-lucide="receipt"></i>
                        <span>Receipt Management</span>
                    </a>
                </li>

            </ul>

        </div>

    </div>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">

        <!-- Light / Dark Mode -->
        <button id="themeToggle" class="footer-btn" type="button">
            <i data-lucide="moon"></i>
            <span>Dark Mode</span>
        </button>

        <!-- Sign Out -->
        <form action="auth/logout.php" method="POST" class="logout-form">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <button class="footer-btn sign-out" type="submit">
                <i data-lucide="log-out"></i>
                <span>Sign Out</span>
            </button>

        </form>

    </div>

</aside>