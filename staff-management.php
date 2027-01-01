<?php
session_start();

require_once __DIR__ . '/config/database.php';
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

// Restrict access to Pharmacy Admin
if ($_SESSION['role'] !== 'Pharmacy Admin') {

    header("Location: dashboard.php");
    exit();
}

$staffName = $_SESSION['full_name'];
$staffRole = $_SESSION['role'];

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Generate avatar initials
$nameParts = preg_split('/\s+/', trim($staffName));
$initials = '';

foreach (array_slice($nameParts, 0, 2) as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta name="csrf-token"
        content="<?php echo htmlspecialchars(
                        $_SESSION['csrf_token'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Staff Management | MediCare Pharmacy</title>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/staff-management.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/topbar.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body>
    <?php include "includes/sidebar.php"; ?>

    <!-- Main Content -->
    <main class="main-content">

        <!-- Top Header -->
        <header class="topbar">

            <div class="date-pill">
                <i data-lucide="calendar-days"></i>
                <span id="dateTime"></span>
            </div>

            <div class="user-profile">
                <div class="user-info">
                    <div class="user-name">
                        <?php echo htmlspecialchars($staffName); ?>
                    </div>

                    <div class="user-role">
                        <?php echo htmlspecialchars($staffRole); ?>
                    </div>
                </div>

                <div class="avatar avatar-initials"
                    role="img"
                    aria-label="<?php echo htmlspecialchars($staffName); ?>">
                    <?php echo htmlspecialchars($initials); ?>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="staff-content">

            <!-- Admin Access -->
            <div class="admin-access">
                🛡 Pharmacy Admin Access
            </div>

            <!-- Page Heading -->
            <div class="staff-page-heading">
                <h1>Staff Management</h1>
                <button type="button" class="add-staff-btn" id="openAddStaff">
                    + Add New Staff
                </button>
            </div>

            <!-- Staff Management Card -->
            <div class="staff-card">

                <!-- Search and Filter -->
                <div class="staff-toolbar">
                    <div class="staff-search">
                        <span>⌕</span>
                        <input type="text" id="staffSearch"
                            placeholder="Search staff by name, Staff ID, or username (e.g. STF-001, Siti)...">
                    </div>

                    <select id="roleFilter">
                        <option value="">All Roles</option>
                        <option value="Pharmacy Admin">Pharmacy Admin</option>
                        <option value="Pharmacy Staff">Pharmacy Staff</option>
                    </select>

                    <select id="statusFilter">
                        <option value="">All Status</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>

                <!-- Staff Table -->
                <div class="staff-table-container">
                    <table class="staff-table">
                        <thead>
                            <tr>
                                <th>STAFF ID</th>
                                <th>STAFF NAME</th>
                                <th>USERNAME</th>
                                <th>ROLE AUTHORIZATION</th>
                                <th>STATUS</th>
                                <th>CREATED ON</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody id="staffTableBody">
                        </tbody>
                    </table>
                </div>

                <!-- Table Footer -->
                <div class="staff-table-footer">
                    <span id="recordCount">
                        Displaying 0 of 0 pharmacy personnel records
                    </span>

                    <div class="pagination">

                        <button type="button" id="prevStaffPage" disabled>
                            Previous
                        </button>

                        <div class="page-numbers" id="staffPageNumbers">
                            <span>1</span>
                        </div>

                        <button type="button" id="nextStaffPage" disabled>
                            Next
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- ADD NEW STAFF MODAL -->
    <div class="staff-modal-overlay" id="addStaffModal" hidden>
        <div class="staff-modal" role="dialog"
            aria-modal="true" aria-labelledby="addStaffTitle">

            <!-- Modal Header -->
            <div class="staff-modal-header">

                <div class="modal-header-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="9" cy="7" r="4" />
                        <path d="M2 21v-3a7 7 0 0 1 14 0v3z" />
                        <path d="M19 6v8M15 10h8"
                            fill="none" stroke="currentColor"
                            stroke-width="2" />
                    </svg>
                </div>

                <div class="modal-heading">
                    <div class="modal-title-row">
                        <h2 id="addStaffTitle">Add New Staff</h2>
                        <span class="credential-label">
                            CREDENTIAL
                        </span>
                    </div>

                    <p>
                        Create pharmacy staff credential and assign role.
                    </p>
                </div>

                <button type="button" class="modal-close"
                    id="closeAddStaff" aria-label="Close">
                    &times;
                </button>
            </div>

            <!-- Staff Form -->
            <form id="addStaffForm">
                <div class="staff-modal-body">

                    <!-- Full Legal Name -->
                    <div class="staff-form-group">

                        <div class="form-label-row">
                            <label for="newStaffName">
                                Full Legal Name <span>*</span>
                            </label>

                            <small>As per MyKad / Passport</small>
                        </div>

                        <div class="modal-input-group">
                            <span class="input-icon">♙</span>

                            <input type="text"
                                id="newStaffName"
                                name="full_name"
                                placeholder="e.g. Farhan bin Zulkifli"
                                required>
                        </div>
                    </div>

                    <!-- Staff ID and Username -->
                    <div class="staff-form-row">
                        <div class="staff-form-group">

                            <div class="form-label-row">
                                <label for="newStaffId">
                                    Staff ID <span>*</span>
                                </label>

                                <small class="auto-generated">
                                    ↻ Auto-Generated
                                </small>
                            </div>

                            <div class="modal-input-group readonly-input">
                                <span class="input-icon">#</span>

                                <input type="text"
                                    id="newStaffId"
                                    name="staff_id"
                                    placeholder="Assigned on save"
                                    readonly>
                            </div>
                        </div>

                        <div class="staff-form-group">
                            <label for="newStaffUsername">
                                Username <span>*</span>
                            </label>

                            <div class="modal-input-group">
                                <span class="input-icon">@</span>

                                <input type="text"
                                    id="newStaffUsername"
                                    name="username"
                                    placeholder="farhan.zulkifli"
                                    required>
                            </div>
                        </div>
                    </div>

                    <!-- System Role -->
                    <div class="staff-form-group">

                        <label>
                            System Role &amp; Clearance Level
                            <span>*</span>
                        </label>

                        <div class="role-options">

                            <!-- Pharmacy Staff -->
                            <label class="role-option">

                                <input type="radio"
                                    name="role"
                                    value="Pharmacy Staff"
                                    checked>

                                <div class="role-option-content">

                                    <div class="role-option-heading">
                                        <h3>Pharmacy Staff</h3>
                                        <span class="role-indicator"></span>
                                    </div>

                                    <p>
                                        Dispensary, POS Checkout &amp;
                                        Medicine Audit logging.
                                    </p>

                                </div>

                            </label>

                            <!-- Pharmacy Admin -->
                            <label class="role-option">

                                <input type="radio"
                                    name="role"
                                    value="Pharmacy Admin">

                                <div class="role-option-content">

                                    <div class="role-option-heading">
                                        <h3>Pharmacy Admin</h3>
                                        <span class="role-indicator"></span>
                                    </div>

                                    <p>Full Authority.</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Password Fields -->
                    <div class="staff-form-row">
                        <div class="staff-form-group">

                            <label for="newStaffPassword">
                                Initial Password <span>*</span>
                            </label>

                            <div class="modal-input-group">
                                <i data-lucide="lock-keyhole"></i>

                                <input type="password"
                                    id="newStaffPassword"
                                    name="password"
                                    placeholder="Minimum 8 characters"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required>

                                <button type="button"
                                    class="modal-password-toggle"
                                    data-target="newStaffPassword"
                                    aria-label="Show password">
                                    👁
                                </button>
                            </div>
                        </div>

                        <div class="staff-form-group">

                            <label for="confirmStaffPassword">
                                Confirm Password <span>*</span>
                            </label>

                            <div class="modal-input-group">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    width="20" height="20"
                                    viewBox="2 1 21 21"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round">

                                    <rect x="3" y="10" width="13" height="11" rx="2" />
                                    <path d="M6 10V6a4 4 0 0 1 8 0v4" />
                                    <path d="M9 14v3" />
                                    <circle cx="18" cy="17" r="4" fill="#edf2fc" />
                                    <path d="M18 15v2l1.5 1" />
                                </svg>

                                <input type="password"
                                    id="confirmStaffPassword"
                                    name="confirm_password"
                                    placeholder="Re-enter password"
                                    autocomplete="new-password"
                                    required>

                                <button type="button"
                                    class="modal-password-toggle"
                                    data-target="confirmStaffPassword"
                                    aria-label="Show confirm password">
                                    👁
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Security Policy -->
                    <div class="security-policy">
                        <span class="security-policy-icon">🛡</span>

                        <div>
                            <h4>Security Policy Requirement</h4>
                            <p>
                                Requires at least 8 characters including
                                1 alphabet letter and 1 numerical digit.
                            </p>
                        </div>
                    </div>

                    <!-- Validation Message -->
                    <p id="staffFormError" role="alert"></p>

                </div>

                <!-- Modal Footer -->
                <div class="staff-modal-footer">

                    <button type="button"
                        class="cancel-staff-btn"
                        id="cancelAddStaff">
                        Cancel
                    </button>

                    <button type="submit" class="create-staff-btn">
                        <svg viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <circle cx="9" cy="7" r="4" />
                            <path d="M2 21v-2a7 7 0 0 1 14 0v2H2z" />
                            <path d="M19 8v6M16 11h6" />
                        </svg>
                        <span>Create Account</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- VIEW STAFF DOSSIER MODAL -->
    <div class="staff-modal-overlay" id="viewStaffModal" hidden>

        <div class="dossier-modal" role="dialog"
            aria-modal="true" aria-labelledby="dossierTitle">

            <!-- Dossier Header -->
            <div class="dossier-header">

                <div class="dossier-header-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="6" width="18" height="15" rx="2" />
                        <rect x="9" y="2" width="6" height="7" rx="1" />
                        <circle cx="8" cy="12" r="2" />
                        <path d="M5 17h6M14 12h4M14 16h4" />
                    </svg>
                </div>

                <h2 id="dossierTitle">Staff Dossier</h2>

                <button type="button"
                    class="dossier-close"
                    id="closeViewStaff"
                    aria-label="Close Staff Dossier">
                    &times;
                </button>

            </div>

            <!-- Dossier Body -->
            <div class="dossier-body">

                <!-- Staff Profile -->
                <div class="dossier-profile">

                    <div class="dossier-avatar" id="viewStaffAvatar">
                        SA
                    </div>

                    <div class="dossier-profile-info">

                        <h3 id="viewStaffName">
                            Siti Aminah
                        </h3>

                        <span class="dossier-role" id="viewStaffRole">
                            Pharmacy Admin
                        </span>

                    </div>

                </div>

                <!-- Staff Information -->
                <div class="dossier-information">

                    <div class="dossier-info-row">
                        <span>Staff ID:</span>
                        <strong class="dossier-staff-id"
                            id="viewStaffId">
                            STF-001
                        </strong>
                    </div>

                    <div class="dossier-info-row">
                        <span>System Username:</span>
                        <strong id="viewStaffUsername">
                            @sitiaminah
                        </strong>
                    </div>

                    <div class="dossier-info-row">
                        <span>Dispensary Status:</span>
                        <strong class="dossier-status"
                            id="viewStaffStatus">
                            ● Active
                        </strong>
                    </div>

                    <div class="dossier-info-row">
                        <span>Created on:</span>
                        <strong id="viewStaffCreated">
                            18/05/2023, 10.30 AM
                        </strong>
                    </div>

                    <div class="dossier-info-row">
                        <span>Last Updated:</span>
                        <strong id="viewStaffUpdated">
                            18/12/2023, 10.30 AM
                        </strong>
                    </div>

                </div>

                <!-- Done Button -->
                <button type="button"
                    class="dossier-done-btn"
                    id="doneViewStaff">
                    Done
                </button>

            </div>

        </div>

    </div>

    <!-- ============================== -->
    <!-- EDIT STAFF MODAL -->
    <!-- ============================== -->

    <div class="staff-modal-overlay" id="editStaffModal" hidden>

        <div class="edit-staff-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="editStaffTitle">

            <!-- Modal Header -->
            <div class="edit-modal-header">

                <div class="edit-header-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="9" cy="7" r="3" />
                        <path d="M3 20v-3c0-3 3-5 6-5" />
                        <circle cx="17" cy="16" r="3" />
                        <path d="M17 11v2M17 19v2M12 16h2M20 16h2" />
                    </svg>
                </div>

                <div class="edit-title-group">
                    <h2 id="editStaffTitle">Edit Staff</h2>
                    <span class="edit-id-badge" id="editStaffBadge">
                        ● STF-001
                    </span>
                </div>

                <button type="button"
                    class="edit-modal-close"
                    id="closeEditStaff"
                    aria-label="Close Edit Staff">

                    &times;

                </button>

            </div>

            <!-- Edit Staff Form -->
            <form id="editStaffForm">

                <div class="edit-modal-body">

                    <!-- Staff Information Section -->
                    <section class="edit-section">

                        <div class="edit-section-heading">

                            <h3>
                                <svg viewBox="0 0 24 24">
                                    <rect x="3" y="6" width="18" height="15" rx="2" />
                                    <rect x="9" y="2" width="6" height="7" rx="1" />
                                    <circle cx="8" cy="12" r="2" />
                                    <path d="M5 17h6M14 12h4M14 16h4" />
                                </svg>

                                Staff Information
                            </h3>

                            <span class="edit-required-note">
                                All fields required unless marked
                            </span>
                        </div>

                        <div class="edit-form-grid">

                            <!-- Staff ID -->
                            <div class="edit-form-group">

                                <label for="editStaffId">
                                    STAFF ID
                                </label>

                                <div class="edit-input-wrapper">

                                    <svg viewBox="0 0 24 24">
                                        <rect x="5" y="10" width="14" height="11" rx="2" />
                                        <path d="M8 10V6a4 4 0 0 1 8 0v4" />
                                    </svg>

                                    <input type="text"
                                        id="editStaffId"
                                        name="staff_id"
                                        readonly>
                                </div>
                            </div>

                            <!-- Full Name -->
                            <div class="edit-form-group">

                                <label for="editStaffName">
                                    FULL NAME <span>*</span>
                                </label>

                                <div class="edit-input-wrapper">

                                    <svg viewBox="0 0 24 24">
                                        <circle cx="12" cy="7" r="4" />
                                        <path d="M4 21v-2a8 8 0 0 1 16 0v2z" />
                                    </svg>

                                    <input type="text"
                                        id="editStaffName"
                                        name="full_name"
                                        required>
                                </div>
                            </div>

                            <!-- Username -->
                            <div class="edit-form-group">

                                <label for="editStaffUsername">
                                    USERNAME <span>*</span>
                                </label>

                                <div class="edit-input-wrapper">

                                    <span class="edit-input-icon">@</span>

                                    <input type="text"
                                        id="editStaffUsername"
                                        name="username"
                                        required>
                                </div>
                            </div>

                            <!-- Staff Role -->
                            <div class="edit-form-group">

                                <label for="editStaffRole">
                                    STAFF ROLE <span>*</span>
                                </label>

                                <div class="edit-input-wrapper">

                                    <svg viewBox="0 0 24 24">
                                        <path d="M12 3l8 4v5c0 5-4 8-8 10-4-2-8-5-8-10V7z" />
                                        <circle cx="12" cy="10" r="2" />
                                        <path d="M8 16c0-4 8-4 8 0" />
                                    </svg>

                                    <select id="editStaffRole"
                                        name="role"
                                        required>

                                        <option value="Pharmacy Admin">
                                            Pharmacy Admin
                                        </option>

                                        <option value="Pharmacy Staff">
                                            Pharmacy Staff
                                        </option>

                                    </select>
                                </div>
                            </div>
                        </div>
                    </section>

                    <hr class="edit-section-divider">
                    <p class="edit-password-description">
                        Password fields are left empty unless
                        the Admin wants to reset the password.
                    </p>

                    <div class="edit-form-grid">

                        <!-- New Password -->
                        <div class="edit-form-group">

                            <label for="editNewPassword">
                                NEW PASSWORD
                            </label>

                            <div class="edit-input-wrapper">

                                <svg viewBox="0 0 24 24">
                                    <circle cx="7" cy="12" r="4" />
                                    <path d="M11 12h10M17 12v3M20 12v3" />
                                </svg>

                                <input type="password"
                                    id="editNewPassword"
                                    placeholder="Enter new password"
                                    autocomplete="new-password">

                                <button type="button"
                                    class="edit-password-toggle"
                                    data-target="editNewPassword"
                                    aria-label="Show password">

                                    <svg viewBox="0 0 24 24">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </button>
                            </div>

                            <small>
                                Minimum 8 characters with numbers &amp; letters.
                            </small>

                        </div>

                        <!-- Confirm New Password -->
                        <div class="edit-form-group">

                            <label for="editConfirmPassword">
                                CONFIRM NEW PASSWORD
                            </label>

                            <div class="edit-input-wrapper">

                                <svg viewBox="0 0 24 24">
                                    <rect x="5" y="10" width="14" height="11" rx="2" />
                                    <path d="M8 10V6a4 4 0 0 1 8 0v4" />
                                </svg>

                                <input type="password"
                                    id="editConfirmPassword"
                                    placeholder="Re-enter new password"
                                    autocomplete="new-password">

                                <button type="button"
                                    class="edit-password-toggle"
                                    data-target="editConfirmPassword"
                                    aria-label="Show password">

                                    <svg viewBox="0 0 24 24">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>

                                </button>

                            </div>

                            <small>
                                Must match the new password above.
                            </small>
                        </div>
                    </div>

                    <p id="editPasswordMessage" role="status"></p>
                    </section>
                    <p id="editStaffError" role="alert"></p>
                </div>

                <!-- Modal Footer -->
                <div class="edit-modal-footer">

                    <button type="button"
                        class="edit-cancel-btn"
                        id="cancelEditStaff">
                        Cancel
                    </button>

                    <button type="submit"
                        class="edit-save-btn">

                        <svg viewBox="0 0 24 24">
                            <path d="m5 12 4 4L19 6" />
                        </svg>
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================== -->
    <!-- DELETE STAFF MODAL -->
    <!-- ============================== -->
    <div class="staff-modal-overlay" id="deleteStaffModal" hidden>

        <div class="delete-staff-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="deleteStaffTitle">

            <button type="button" id="closeDeleteStaff" hidden>
                Close
            </button>

            <h2 id="deleteStaffTitle">
                Delete Account?
            </h2>

            <p class="delete-description">
                Are you sure you want to delete this staff account?
            </p>

            <div class="delete-staff-info">

                <div class="delete-staff-avatar" id="deleteStaffAvatar">
                    AR
                </div>

                <div class="delete-staff-details">

                    <h3 id="deleteStaffName">
                        Ahmad Razali bin Harun
                    </h3>

                    <p id="deleteStaffUsername">
                        @ahmad.razali
                    </p>

                </div>

                <span class="delete-staff-id" id="deleteStaffId">
                    STF-002
                </span>

            </div>

            <div class="delete-modal-footer">

                <button type="button"
                    class="delete-cancel-btn"
                    id="cancelDeleteStaff">
                    Cancel
                </button>

                <button type="button"
                    class="delete-confirm-btn"
                    id="confirmDeleteStaff">
                    Delete
                </button>
            </div>
        </div>
    </div>

    <script src="js/sidebar.js"></script>
    <script src="js/staff-management.js?v=7"></script>

</body>

</html>