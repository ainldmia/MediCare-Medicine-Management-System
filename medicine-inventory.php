<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load database connection
require_once __DIR__ . '/config/database.php';

// Load session validation
require_once __DIR__ . '/auth/session-check.php';

// Validate current staff session
if (!validateStaffSession($conn)) {
    $_SESSION = [];
    session_destroy();
    header("Location: index.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$fullName = trim($_SESSION['full_name']);
$initials = '';
foreach (array_slice(preg_split('/\s+/u', $fullName), 0, 2) as $part) {
    if (preg_match('/^./u', $part, $first)) {
        $initials .= $first[0];
    }
}
$initials = strtoupper($initials);
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= $escape($_SESSION['csrf_token']) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare Medicine Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="css/medicine-inventory.css?v=20261229-2">
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/topbar.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body>
    <div class="app-container">

        <!-- Shared Sidebar -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="topbar">
                <div class="date-pill">
                    <i data-lucide="calendar-days"></i>
                    <span id="dateTime"></span>
                </div>

                <div class="user-profile">
                    <div class="user-info">
                        <span class="user-name"><?= $escape($fullName) ?></span>
                        <span class="user-role"><?= $escape($_SESSION['role']) ?></span>
                    </div>
                    <div class="avatar avatar-initials" role="img" aria-label="<?= $escape($fullName) ?>"><?= $escape($initials) ?></div>
                </div>
            </header>

            <div class="workspace-panel">
                <!-- Action & Filter Controls -->
                <section class="controls-bar">
                    <h2 class="sr-only">Filter and Actions</h2>
                    <div class="filters-left">
                        <div class="search-box">
                            <i data-lucide="search"></i>
                            <input type="text" id="searchInput" placeholder="Search by medicine, ID, brand or batch number...">
                        </div>

                        <div class="select-wrapper">
                            <select id="categoryFilter">
                                <option value="ALL">All Categories</option>
                                <option value="Analgesic">Analgesic</option>
                                <option value="Gastrointestinal">Gastrointestinal</option>
                                <option value="Antibiotic">Antibiotic</option>
                                <option value="Antihistamine">Antihistamine</option>
                                <option value="Respiratory">Respiratory</option>
                                <option value="Antidiabetic">Antidiabetic</option>
                                <option value="ENT & Oral Care">ENT &amp; Oral Care</option>
                            </select>
                            <i data-lucide="chevron-down" class="select-icon"></i>
                        </div>

                        <div class="select-wrapper status-wrapper">
                            <select id="statusFilter">
                                <option value="ALL">All Statuses</option>
                                <option value="In Stock">In Stock</option>
                                <option value="Low Stock">Low Stock</option>
                                <option value="Critically Low">Critically Low</option>
                                <option value="Out of Stock">Out of Stock</option>
                            </select>
                            <i data-lucide="list-filter" class="select-icon"></i>
                        </div>
                    </div>

                    <div class="actions-right">
                        <button class="btn btn-primary" type="button" onclick="openAddNewMedicineModal()">
                            <i data-lucide="plus"></i>
                            <span>Add New Medicine</span>
                        </button>
                        <button class="btn btn-secondary" type="button" onclick="openAddStockModal()">
                            <i data-lucide="clipboard-check"></i>
                            <span>+ Add New Stock</span>
                        </button>
                    </div>
                </section>

                <!-- Inventory Table Card -->
                <section class="table-card">
                    <h2 class="sr-only">Medicine Inventory Table</h2>
                    <div class="table-responsive">
                        <table class="inventory-table">
                            <thead>
                                <tr>
                                    <th class="col-id">ITEM<br>ID</th>
                                    <th class="col-name">MEDICINE NAME &amp; DOSAGE</th>
                                    <th class="col-cat">CATEGORY</th>
                                    <th class="col-stock">TOTAL<br>STOCK</th>
                                    <th class="col-price">UNIT<br>PRICE</th>
                                    <th class="col-status">STOCK<br>STATUS</th>
                                    <th class="col-actions">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody id="medicineTableBody"></tbody>
                        </table>
                    </div>

                    <!-- Pagination Footer -->
                    <div class="table-footer">
                        <div class="pagination-info">
                            <span>Showing <strong id="showingRange">0</strong>
                                of <strong id="totalMedicines">0</strong> medicines</span>
                        </div>

                        <div class="pagination-controls" role="navigation" aria-label="Inventory pages"></div>
                    </div>
                </section>
            </div>
        </main>
    </div>


    <!-- Pop-up Add New Medicine -->
    <div class="anm-backdrop" id="anmModalBackdrop" onclick="handleAnmBackdropClick(event)">

        <div class="anm-card" role="dialog" aria-modal="true" aria-labelledby="anmModalHeading">

            <!-- Header -->
            <div class="anm-header">

                <div class="anm-header-left">

                    <div class="anm-icon-badge">
                        <i data-lucide="package-plus"></i>
                    </div>

                    <div>
                        <h3 class="anm-title" id="anmModalHeading">
                            Add New Medicine
                        </h3>

                        <p class="anm-subtitle">
                            Register pharmaceutical stock into dispensary registry
                        </p>
                    </div>

                </div>

                <button
                    type="button"
                    class="anm-close-btn"
                    onclick="closeAddNewMedicineModal()"
                    aria-label="Close">

                    <i data-lucide="x"></i>

                </button>

            </div>

            <!-- Form -->
            <form id="anmForm" class="anm-body" onsubmit="handleAnmSubmit(event)">

                <!-- Medicine ID and Medicine Name -->
                <div class="anm-row-top">

                    <!-- Medicine ID -->
                    <div class="anm-field anm-id-col">

                        <label for="anmId">
                            Medicine ID <span class="anm-req">*</span>
                        </label>

                        <div class="anm-input-wrap">

                            <span class="anm-prefix">#</span>

                            <input
                                type="text"
                                id="anmId" maxlength="20"
                                value="MED-009"
                                required>

                        </div>

                    </div>

                    <!-- Medicine Name and Dosage -->
                    <div class="anm-field anm-name-col">

                        <label for="anmName">
                            Medicine Name
                            <span class="anm-req">*</span>
                        </label>

                        <div class="anm-input-wrap">

                            <i data-lucide="flask-conical"></i>

                            <input
                                type="text"
                                id="anmName" maxlength="150"
                                placeholder="e.g. Gaviscon Double Action"
                                required>

                        </div>

                    </div>

                    <div class="anm-field">
                        <label for="anmDosage">Dosage <span class="anm-req">*</span></label>
                        <div class="anm-input-wrap">
                            <input type="text" id="anmDosage" placeholder="e.g. 500 mg" maxlength="100" required>
                        </div>
                    </div>

                </div>

                <!-- Category and Brand -->
                <div class="anm-grid-2">

                    <!-- Category -->
                    <div class="anm-field">

                        <label for="anmCategory">
                            Category <span class="anm-req">*</span>
                        </label>

                        <div class="anm-input-wrap">

                            <i data-lucide="shapes"></i>

                            <select id="anmCategory" required>

                                <option value="" disabled selected>
                                    Select Category
                                </option>

                                <option value="Analgesic">Analgesic</option>
                                <option value="Gastrointestinal">Gastrointestinal</option>
                                <option value="Antibiotic">Antibiotic</option>
                                <option value="Antihistamine">Antihistamine</option>
                                <option value="Respiratory">Respiratory</option>
                                <option value="Antidiabetic">Antidiabetic</option>
                                <option value="ENT & Oral Care">ENT &amp; Oral Care</option>
                                <option value="Vitamins & Supplements">Vitamins &amp; Supplements</option>
                                <option value="Cardiovascular">Cardiovascular</option>
                                <option value="Allergy & Immune">Allergy &amp; Immune</option>
                                <option value="Respiratory Care">Respiratory Care</option>
                                <option value="Others">Others</option>

                            </select>

                        </div>

                    </div>

                    <!-- Brand -->
                    <div class="anm-field">

                        <label for="anmBrand">
                            Brand
                        </label>

                        <div class="anm-input-wrap">

                            <i data-lucide="building-2"></i>

                            <input
                                type="text"
                                id="anmBrand" maxlength="150"
                                placeholder="e.g. Gaviscon">

                        </div>

                    </div>

                </div>

                <!-- Dosage Form and Minimum Reorder Alert -->
                <div class="anm-grid-2">

                    <!-- Dosage Form -->
                    <div class="anm-field">

                        <label for="anmFormType">
                            Dosage Form <span class="anm-req">*</span>
                        </label>

                        <div class="anm-input-wrap">

                            <i data-lucide="box"></i>

                            <select id="anmFormType" required>

                                <option value="" disabled selected>
                                    Select Dosage Form
                                </option>

                                <option value="Tablet">Tablet</option>
                                <option value="Capsule">Capsule</option>
                                <option value="Liquid">Liquid</option>
                                <option value="Syrup">Syrup</option>
                                <option value="Suspension">Suspension</option>
                                <option value="Cream">Cream</option>
                                <option value="Ointment">Ointment</option>
                                <option value="Gel">Gel</option>
                                <option value="Inhaler">Inhaler</option>
                                <option value="Drops">Drops</option>
                                <option value="Injection">Injection</option>
                                <option value="Spray">Spray</option>
                                <option value="Gargle">Gargle</option>
                                <option value="Suppository">Suppository</option>
                                <option value="Others">Others</option>

                            </select>

                        </div>

                    </div>

                    <!-- Minimum Reorder Alert -->
                    <div class="anm-field">

                        <label for="anmMinAlert">
                            Min. Reorder Alert
                            <span class="anm-req">*</span>
                        </label>

                        <div class="anm-input-wrap">

                            <i data-lucide="bell"></i>

                            <input
                                type="number"
                                id="anmMinAlert"
                                value="30"
                                min="0" max="2147483647" required>

                        </div>

                    </div>

                </div>

                <!-- Unit Price -->
                <div class="anm-price-center">

                    <div class="anm-field">

                        <label for="anmPrice">
                            Unit Price (RM) <span class="anm-req">*</span>
                        </label>

                        <div class="anm-input-wrap">

                            <span class="anm-rm">RM</span>

                            <input
                                type="number"
                                id="anmPrice"
                                step="0.01"
                                min="0.01" max="99999999.99"
                                placeholder="0.00"
                                required>

                        </div>

                    </div>

                </div>

                <!-- Footer -->
                <div class="anm-footer">

                    <button
                        type="button"
                        class="anm-btn-cancel"
                        onclick="closeAddNewMedicineModal()">

                        Cancel

                    </button>

                    <button
                        type="submit"
                        class="anm-btn-save">

                        <i data-lucide="save"></i>

                        <span>Save Medicine</span>

                    </button>

                </div>

            </form>

        </div>

    </div>


    <!-- Pop-up Add New Stock -->
    <div class="ans-backdrop" id="ansModalBackdrop" onclick="handleAnsBackdropClick(event)">
        <div class="ans-card" role="dialog" aria-modal="true" aria-labelledby="ansModalHeading">

            <!-- Header -->
            <div class="ans-header">
                <div class="ans-header-left">
                    <div class="ans-icon-badge">
                        <i data-lucide="package-plus"></i>
                    </div>
                    <div>
                        <h3 class="ans-title" id="ansModalHeading">Add New Stock</h3>
                        <p class="ans-subtitle">Receive and record verified medicine batches in the central formulary.</p>
                    </div>
                </div>
                <button type="button" class="ans-close-btn" onclick="closeAddStockModal()" aria-label="Close">
                    <i data-lucide="x"></i>
                </button>
            </div>

            <!-- Form -->
            <form id="ansForm" class="ans-body" onsubmit="handleAnsSubmit(event)">
                <!-- Search Bar -->
                <div class="ans-search-wrap">
                    <i data-lucide="search"></i>
                    <input type="text" id="ansMedicineSearch" required
                        placeholder="Search by medicine name or id (e.g, Paracetamol, MED-001)..."
                        oninput="filterStockMedicine(this.value)">
                </div>

                <!-- Selected Medicine Card -->
                <div class="ans-selected-card">
                    <div class="ans-check-ring">
                        <i data-lucide="check"></i>
                    </div>
                    <div class="ans-selected-info">
                        <div class="ans-selected-top">
                            <strong id="ansSelectedName">Select a medicine</strong>
                            <span class="ans-badge-selected">Selected</span>
                            <span class="ans-badge-id" id="ansSelectedId">—</span>
                        </div>
                        <p class="ans-selected-meta" id="ansSelectedMeta">
                            Search by medicine ID or name.
                        </p>
                    </div>
                </div>

                <!-- 2x2 Inputs -->
                <div class="ans-grid-2">
                    <div class="ans-field">
                        <label for="ansBatchNo">Batch Number <span class="ans-req">*</span></label>
                        <div class="ans-input-wrap">
                            <i data-lucide="qr-code"></i>
                            <input type="text" id="ansBatchNo" maxlength="50" placeholder="e.g. PAN001" required>
                        </div>
                    </div>

                    <div class="ans-field">
                        <label for="ansExpiryDate">Expiry Date <span class="ans-req">*</span></label>
                        <div class="ans-input-wrap">
                            <i data-lucide="calendar"></i>
                            <input type="date" id="ansExpiryDate" required>
                        </div>
                    </div>

                    <div class="ans-field">
                        <label for="ansQuantity">Stock Quantity <span class="ans-req">*</span></label>
                        <div class="ans-input-wrap">
                            <i data-lucide="archive"></i>
                            <input type="number" id="ansQuantity" max="2147483647" min="1" placeholder="e.g. 150" required>
                        </div>
                    </div>

                    <div class="ans-field">
                        <label for="ansReceivedDate">Stock Received Date <span class="ans-req">*</span></label>
                        <div class="ans-input-wrap">
                            <i data-lucide="calendar"></i>
                            <input type="date" id="ansReceivedDate" required>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="ans-footer">
                    <button type="button" class="ans-btn-cancel" onclick="closeAddStockModal()">Cancel</button>
                    <button type="submit" class="ans-btn-submit">
                        <i data-lucide="save"></i>
                        <span>Add Stock</span>
                    </button>
                </div>
            </form>

        </div>
    </div>

    <!-- Pop-up View Medicine Dossier -->
    <div class="mvd-backdrop" id="mvdModalBackdrop" onclick="handleMvdBackdropClick(event)">
        <div class="mvd-card" role="dialog" aria-modal="true" aria-labelledby="mvdModalTitle">

            <!-- Header -->
            <div class="mvd-header">
                <div class="mvd-header-left">
                    <div class="mvd-icon-badge">
                        <i data-lucide="id-card"></i>
                    </div>
                    <h3 class="mvd-title" id="mvdModalTitle">Medicine Dossier</h3>
                </div>
                <button type="button" class="mvd-close-btn" onclick="closeMedicineDossierModal()" aria-label="Close">
                    <i data-lucide="x"></i>
                </button>
            </div>

            <!-- Body -->
            <div class="mvd-body">
                <h2 class="mvd-med-name" id="mvdMedName">Paracetamol 500mg</h2>
                <span class="mvd-brand-pill" id="mvdBrandPill">Panadol ActiFast</span>

                <div class="mvd-batch-list" id="mvdBatchDetails"></div>

                <button type="button" class="mvd-btn-done" onclick="closeMedicineDossierModal()">Done</button>
            </div>

        </div>
    </div>


    <!-- Pop-up Edit Medicine -->
    <div class="edm-backdrop" id="edmModalBackdrop"
        onclick="handleEdmBackdropClick(event)">

        <div class="edm-card"
            role="dialog"
            aria-modal="true"
            aria-labelledby="edmModalTitle">

            <!-- Header -->
            <div class="edm-header">

                <div class="edm-header-left">

                    <div class="edm-icon-badge">
                        <i data-lucide="user-cog"></i>
                    </div>

                    <h3 class="edm-title" id="edmModalTitle">
                        Edit Medicine
                    </h3>

                    <span class="edm-id-pill" id="edmHeaderPill">
                        <span class="edm-pill-dot"></span>
                        <span id="edmHeaderIdText">MED-001</span>
                    </span>

                </div>

                <button type="button"
                    class="edm-close-btn"
                    onclick="closeEditMedicineModal()"
                    aria-label="Close">

                    <i data-lucide="x"></i>

                </button>

            </div>


            <!-- Form -->
            <form id="edmForm"
                class="edm-body"
                onsubmit="handleEdmSubmit(event)">

                <!-- Section Header -->
                <div class="edm-section-bar">

                    <div class="edm-section-left">
                        <i data-lucide="id-card"></i>
                        <span>Medicine Information</span>
                    </div>

                    <span class="edm-section-note">
                        All fields required unless marked
                    </span>

                </div>


                <!-- Medicine ID and Medicine Name -->
                <div class="edm-row-top">

                    <div class="edm-field edm-id-col">

                        <label for="edmId">
                            Medicine ID <span class="edm-req">*</span>
                        </label>

                        <div class="edm-input-wrap">

                            <span class="edm-prefix">#</span>

                            <input type="text"
                                id="edmId" maxlength="20"
                                value="MED-009"
                                required
                                readonly>

                        </div>

                    </div>


                    <div class="edm-field edm-name-col">

                        <label for="edmName">
                            Medicine Name
                            <span class="edm-req">*</span>
                        </label>

                        <div class="edm-input-wrap">

                            <i data-lucide="flask-conical"></i>

                            <input type="text"
                                id="edmName" maxlength="150"
                                placeholder="e.g. Gaviscon Double Action"
                                required>

                        </div>

                    </div>

                    <div class="edm-field">
                        <label for="edmDosage">Dosage <span class="edm-req">*</span></label>
                        <div class="edm-input-wrap">
                            <input type="text" id="edmDosage" placeholder="e.g. 500 mg" maxlength="100" required>
                        </div>
                    </div>

                </div>


                <!-- Category and Brand -->
                <div class="edm-grid-2">

                    <!-- Category -->
                    <div class="edm-field">

                        <label for="edmCategory">
                            Category <span class="edm-req">*</span>
                        </label>

                        <div class="edm-input-wrap">

                            <i data-lucide="shapes"></i>

                            <select id="edmCategory" required>

                                <option value="" disabled>
                                    Select Category
                                </option>

                                <option value="Analgesic">Analgesic</option>
                                <option value="Gastrointestinal">Gastrointestinal</option>
                                <option value="Antibiotic">Antibiotic</option>
                                <option value="Antihistamine">Antihistamine</option>
                                <option value="Respiratory">Respiratory</option>
                                <option value="Antidiabetic">Antidiabetic</option>
                                <option value="ENT & Oral Care">ENT &amp; Oral Care</option>
                                <option value="Vitamins & Supplements">Vitamins &amp; Supplements</option>
                                <option value="Cardiovascular">Cardiovascular</option>
                                <option value="Allergy & Immune">Allergy &amp; Immune</option>
                                <option value="Respiratory Care">Respiratory Care</option>
                                <option value="Others">Others</option>

                            </select>

                        </div>

                    </div>

                    <!-- Brand -->
                    <div class="edm-field">

                        <label for="edmBrand">Brand</label>

                        <div class="edm-input-wrap">

                            <i data-lucide="building-2"></i>

                            <input
                                type="text"
                                id="edmBrand" maxlength="150"
                                placeholder="e.g. Gaviscon">

                        </div>

                    </div>

                </div>




                <!-- Dosage Form and Minimum Reorder Alert -->
                <div class="edm-grid-2">

                    <div class="edm-field">

                        <label for="edmFormType">
                            Dosage Form <span class="edm-req">*</span>
                        </label>

                        <div class="edm-input-wrap">

                            <i data-lucide="box"></i>

                            <select id="edmFormType" required>

                                <option value="" disabled>
                                    Select Dosage Form
                                </option>

                                <option value="Tablet">Tablet</option>
                                <option value="Capsule">Capsule</option>
                                <option value="Liquid">Liquid</option>
                                <option value="Syrup">Syrup</option>
                                <option value="Suspension">Suspension</option>
                                <option value="Cream">Cream</option>
                                <option value="Ointment">Ointment</option>
                                <option value="Gel">Gel</option>
                                <option value="Inhaler">Inhaler</option>
                                <option value="Drops">Drops</option>
                                <option value="Injection">Injection</option>
                                <option value="Spray">Spray</option>
                                <option value="Gargle">Gargle</option>
                                <option value="Suppository">Suppository</option>
                                <option value="Others">Others</option>

                            </select>

                        </div>

                    </div>


                    <div class="edm-field">

                        <label for="edmMinAlert">
                            Min. Reorder Alert
                            <span class="edm-req">*</span>
                        </label>

                        <div class="edm-input-wrap">

                            <i data-lucide="bell"></i>

                            <input type="number"
                                id="edmMinAlert"
                                value="30"
                                min="0" max="2147483647" required>

                        </div>

                    </div>

                </div>


                <!-- Unit Price -->
                <div class="edm-grid-2 edm-price-row">

                    <div class="edm-field">

                        <label for="edmPrice">
                            Unit Price (RM)
                            <span class="edm-req">*</span>
                        </label>

                        <div class="edm-input-wrap">

                            <span class="edm-rm">RM</span>

                            <input type="number"
                                id="edmPrice"
                                step="0.01"
                                min="0.01" max="99999999.99"
                                placeholder="0.00"
                                required>

                        </div>

                    </div>

                </div>


                <!-- Footer -->
                <div class="edm-footer">

                    <button type="button"
                        class="edm-btn-cancel"
                        onclick="closeEditMedicineModal()">

                        Cancel

                    </button>


                    <button type="submit"
                        class="edm-btn-save">

                        <i data-lucide="check"></i>

                        <span>Save Changes</span>

                    </button>

                </div>

            </form>

        </div>

    </div>


    <!-- Pop-up Delete Medicine -->
    <div class="dlm-backdrop" id="dlmModalBackdrop" onclick="handleDlmBackdropClick(event)">
        <div class="dlm-card" role="dialog" aria-modal="true" aria-labelledby="dlmModalTitle">

            <h3 class="dlm-title" id="dlmModalTitle">Delete Medicine?</h3>
            <p class="dlm-subtitle">Delete this medicine and its empty batches? Medicines with remaining stock or sales history cannot be deleted.</p>

            <div class="dlm-info-card">
                <div class="dlm-info-top">
                    <strong class="dlm-med-name" id="dlmMedName">Paracetamol 500mg</strong>
                    <span class="dlm-id-badge" id="dlmMedId">MED-001</span>
                </div>
                <p class="dlm-med-sub" id="dlmMedSub">Panadol ActiFast &bull; Tablet</p>
            </div>

            <div class="dlm-actions">
                <button type="button" class="dlm-btn-cancel" onclick="closeDeleteMedicineModal()">Cancel</button>
                <button type="button" class="dlm-btn-delete" onclick="confirmDeleteMedicine()">Delete</button>
            </div>

        </div>
    </div>

    <script src="js/sidebar.js"></script>
    <script src="js/medicine-inventory.js?v=20261229-2"></script>
</body>

</html>
