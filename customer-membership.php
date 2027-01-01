<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/auth/session-check.php';

// SESSION VALIDATION
if (!validateStaffSession($conn)) {
    $_SESSION = [];
    session_destroy();
    header("Location: index.php");
    exit();
}

// ALLOWED ROLES
$allowedRoles = [
    'Pharmacy Admin',
    'Pharmacy Staff'
];

if (!in_array($_SESSION['role'] ?? '', $allowedRoles, true)) {
    http_response_code(403);
    exit("Access denied.");
}

// CSRF TOKEN
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// USER INFORMATION
$userName = $_SESSION['full_name']
    ?? $_SESSION['username']
    ?? 'Staff';

$userRole = $_SESSION['role'] ?? 'Staff';

$initials = '';
$nameParts = preg_split('/\s+/', trim($userName));

foreach ($nameParts as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
    }
}

$initials = substr($initials, 0, 2);

// RECENT MEMBERS
$recentCustomers = [];

$stmt = $conn->prepare("
    SELECT
        customer_id,
        member_id,
        full_name,
        phone_number,
        membership_status,
        registration_date
    FROM customer
    ORDER BY registration_date DESC, customer_id DESC
    LIMIT 5
");

$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $recentCustomers[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Customer Membership | MediCare</title>

    <link rel="preconnect"
        href="https://fonts.googleapis.com">

    <link rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest"></script>

    <link rel="stylesheet"
        href="css/customer-membership.css?v=20261227-1">

    <link rel="stylesheet"
        href="css/sidebar.css">

    <link rel="stylesheet"
        href="css/topbar.css">

</head>

<body>

    <div class="app-container">

        <!-- SIDEBAR -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <!-- TOP HEADER -->
            <header class="topbar">

                <div class="date-pill">

                    <i data-lucide="calendar-days"></i>

                    <span id="dateTime"></span>

                </div>

                <div class="user-profile">

                    <div class="user-info">

                        <div class="user-name">
                            <?= htmlspecialchars(
                                $userName,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>

                        <div class="user-role">
                            <?= htmlspecialchars(
                                $userRole,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>

                    </div>

                    <div
                        class="avatar avatar-initials"
                        role="img"
                        aria-label="<?= htmlspecialchars(
                                        $userName,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">
                        <?= htmlspecialchars(
                            $initials,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </div>

                </div>

            </header>

            <!-- WORKSPACE -->
            <div class="workspace-panel">

                <!-- PAGE HEADING -->
                <section class="membership-heading">

                    <h1>Customer Membership Directory</h1>

                    <button
                        class="btn btn-primary register-btn"
                        id="registerButton"
                        type="button">

                        <i data-lucide="user-plus"></i>

                        <span>Register Member</span>

                    </button>

                </section>

                <!-- SEARCH CUSTOMER -->
                <section class="membership-search-row">

                    <div class="search-container">

                        <i data-lucide="contact-round"></i>

                        <input
                            type="text"
                            id="searchInput"
                            placeholder="Enter customer name, phone number or member ID"
                            autocomplete="off">

                        <button
                            class="btn btn-primary"
                            id="searchButton"
                            type="button">

                            <i data-lucide="search"></i>

                            <span>Search Customer</span>

                        </button>

                    </div>

                </section>

                <!-- CUSTOMER PROFILE -->
                <section
                    class="member-profile-card"
                    id="memberProfileCard"
                    hidden>

                    <div class="member-card-header">

                        <div class="member-name-area">

                            <h2 id="customerName"></h2>

                            <span class="member-status">
                                Active Member
                            </span>

                        </div>

                        <button
                            class="btn btn-primary edit-btn"
                            id="editButton"
                            type="button">

                            <i data-lucide="edit"></i>

                            <span>Edit Profile</span>

                        </button>

                    </div>

                    <div class="membership-details">

                        <div class="phone-info">

                            <span>Phone Number</span>

                            <strong id="customerPhone"></strong>

                        </div>

                    </div>

                </section>

                <!-- UPDATE MEMBER FORM -->
                <section
                    class="membership-form-card"
                    id="membershipFormSection"
                    hidden>

                    <div class="form-heading">

                        <p class="form-label">

                            <i data-lucide="edit"></i>

                            CUSTOMER MANAGEMENT

                        </p>

                        <h2>Update Member Information</h2>

                    </div>

                    <form id="membershipForm">

                        <div class="form-group">

                            <label for="fullName">
                                Full Name (as per MyKad / Passport)
                                <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="fullName"
                                placeholder="Enter customer full name"
                                maxlength="100"
                                required>

                        </div>

                        <div class="form-group">

                            <label for="phoneNumber">
                                Phone Number
                                <span>*</span>
                            </label>

                            <input
                                type="tel"
                                id="phoneNumber"
                                placeholder="e.g. 012-8839210"
                                required>

                        </div>

                        <div class="form-actions">

                            <button
                                type="reset"
                                class="btn btn-reset">

                                Reset Form

                            </button>

                            <button
                                type="submit"
                                class="btn btn-primary save-btn">

                                <i data-lucide="save"></i>

                                <span>Update Member Details</span>

                            </button>

                        </div>

                    </form>

                </section>

                <!-- RECENT MEMBERS -->
                <section class="recent-members-section">

                    <div class="recent-members-heading">

                        <div>

                            <h2>Recent Members</h2>

                            <p>Latest 5 registered customers.</p>

                        </div>

                        <span class="recent-members-count">

                            <?= count($recentCustomers) ?> <?= count($recentCustomers) === 1 ? 'Member' : 'Members' ?>

                        </span>

                    </div>

                    <div class="recent-members-list">

                        <?php if (!empty($recentCustomers)): ?>

                            <?php foreach ($recentCustomers as $customer): ?>

                                <div class="recent-member-item">

                                    <div class="recent-member-avatar">

                                        <i data-lucide="user-round"></i>

                                    </div>

                                    <div class="recent-member-info">

                                        <h3>
                                            <?= htmlspecialchars(
                                                $customer['full_name'] ?? '',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </h3>

                                        <p>

                                            Member ID:

                                            <?= htmlspecialchars(
                                                $customer['member_id'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                            <span class="recent-member-separator">
                                                •
                                            </span>

                                            <?= htmlspecialchars(
                                                $customer['phone_number'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </p>

                                    </div>

                                    <div class="recent-member-meta">

                                        <span class="recent-member-status">

                                            <?= htmlspecialchars(
                                                $customer['membership_status'] ?? 'Unknown',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </span>

                                        <small>

                                            Registered:

                                            <?= htmlspecialchars(
                                                $customer['registration_date'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </small>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="recent-members-empty">

                                <i data-lucide="users"></i>

                                <p>No registered members found.</p>

                            </div>

                        <?php endif; ?>

                    </div>

                </section>

            </div>

        </main>

    </div>

    <!-- REGISTER MEMBER MODAL -->
    <div
        class="registration-modal"
        id="registrationModal"
        hidden>

        <div class="registration-modal-content">

            <div class="modal-header">

                <div class="modal-title-group">

                    <div class="modal-icon">

                        <i data-lucide="user-plus"></i>

                    </div>

                    <div class="modal-heading-text">

                        <h2>Register New Member</h2>

                        <p>
                            Add a new customer to the membership directory
                        </p>

                    </div>

                </div>

                <button
                    type="button"
                    class="modal-close"
                    id="closeRegistrationModal"
                    aria-label="Close">

                    <i data-lucide="x"></i>

                </button>

            </div>

            <form id="registrationForm">

                <div class="modal-form-body">

                    <div class="modal-form-grid">

                        <div class="form-group">

                            <label for="registerFullName">

                                Full Name <span>*</span>

                            </label>

                            <input
                                type="text"
                                id="registerFullName"
                                placeholder="Enter customer's full name"
                                maxlength="100"
                                required>

                        </div>

                        <div class="form-group">

                            <label for="registerPhoneNumber">

                                Phone Number <span>*</span>

                            </label>

                            <input
                                type="tel"
                                id="registerPhoneNumber"
                                placeholder="e.g. 012-8839210"
                                required>

                        </div>

                    </div>

                </div>

                <div class="modal-actions">

                    <button
                        type="button"
                        class="btn btn-reset"
                        id="cancelRegistration">

                        Cancel

                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary"
                        id="submitRegistration">

                        <i data-lucide="save"></i>

                        Register Member

                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- CSRF TOKEN -->
    <script>
        window.CUSTOMER_CSRF_TOKEN =
            <?= json_encode($_SESSION['csrf_token']) ?>;
    </script>

    <!-- JAVASCRIPT -->
    <script src="js/sidebar.js"></script>
    <script src="js/customer-membership.js?v=20261227-1"></script>

    <script>
        if (window.lucide) {
            window.lucide.createIcons();
        }
    </script>

</body>

</html>