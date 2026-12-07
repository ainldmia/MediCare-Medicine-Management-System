<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare Medicine Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="css/medicine-inventory.css">
    <link rel="stylesheet" href="css/sidebar.css">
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
                        <span class="user-name">Siti Aminah</span>
                        <span class="user-role">Pharmacy Admin</span>
                    </div>
                    <div class="avatar avatar-initials" role="img" aria-label="Siti Aminah">SA</div>
                </div>
            </header>

            <div class="workspace-panel">
                <!-- Action & Filter Controls -->
                <section class="controls-bar">
                    <h2 class="sr-only">Filter and Actions</h2>
                    <div class="filters-left">
                        <div class="search-box">
                            <i data-lucide="search"></i>
                            <input type="text" id="searchInput" placeholder="Search medicine by name, id (e.g. Panadol,MED-001)...">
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
                                <option value="Nearing Expiry">Nearing Expiry</option>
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
                                    <th class="col-stock">STOCK LEVEL</th>
                                    <th class="col-price">UNIT<br>PRICE</th>
                                    <th class="col-batch">BATCH /<br>EXPIRY</th>
                                    <th class="col-status">CLINICAL<br>STATUS</th>
                                    <th class="col-actions">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody id="medicineTableBody"></tbody>
                        </table>
                    </div>

                    <!-- Pagination Footer -->
                    <div class="table-footer">
                        <div class="pagination-info">
                            <span>Showing <strong id="showingRange">1 to 8</strong>
                                of <strong id="totalMedicines">8</strong> medicines</span>
                        </div>

                        <div class="pagination-controls">

                            <button class="page-btn" type="button" disabled>
                                <i data-lucide="chevron-left"></i>
                            </button>

                            <button class="page-btn active" type="button">
                                1
                            </button>

                            <button class="page-btn" type="button" disabled>
                                <i data-lucide="chevron-right"></i>
                            </button>

                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Modal Lama (jika masih digunakan) -->
    <div id="modalOverlay" class="modal-overlay hidden">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalTitle">Medicine Details</h3>
                <button class="close-modal" type="button" onclick="closeModal()"><i data-lucide="x"></i></button>
            </div>
            <div id="modalBody" class="modal-body"></div>
        </div>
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
                        <h3 class="anm-title" id="anmModalHeading">Add New Medicine</h3>
                        <p class="anm-subtitle">Register pharmaceutical stock into dispensary registry</p>
                    </div>
                </div>
                <button type="button" class="anm-close-btn" onclick="closeAddNewMedicineModal()" aria-label="Close">
                    <i data-lucide="x"></i>
                </button>
            </div>

            <!-- Form -->
            <form id="anmForm" class="anm-body" onsubmit="handleAnmSubmit(event)">
                <div class="anm-row-top">
                    <div class="anm-field anm-id-col">
                        <label for="anmId">Medicine ID <span class="anm-req">*</span></label>
                        <div class="anm-input-wrap">
                            <span class="anm-prefix">#</span>
                            <input type="text" id="anmId" value="MED-009" required>
                        </div>
                    </div>

                    <div class="anm-field anm-name-col">
                        <label for="anmName">Medicine Name &amp; Dosage <span class="anm-req">*</span></label>
                        <div class="anm-input-wrap">
                            <i data-lucide="flask-conical"></i>
                            <input type="text" id="anmName" placeholder="e.g. Gaviscon Double Action Liquid 10ml" required>
                        </div>
                    </div>
                </div>

                <div class="anm-grid-2">
                    <div class="anm-field">
                        <label for="anmCategory">Category <span class="anm-req">*</span></label>
                        <div class="anm-input-wrap">
                            <i data-lucide="shapes"></i>
                            <input type="text" id="anmCategory" placeholder="e.g. Antibiotic" required>
                        </div>
                    </div>

                    <div class="anm-field">
                        <label for="anmBrand">Brand</label>
                        <div class="anm-input-wrap">
                            <i data-lucide="building-2"></i>
                            <input type="text" id="anmBrand" placeholder="e.g. Gaviscon">
                        </div>
                    </div>
                </div>

                <div class="anm-grid-2">
                    <div class="anm-field">
                        <label for="anmFormType">Dosage Form <span class="anm-req">*</span></label>
                        <div class="anm-input-wrap">
                            <i data-lucide="box"></i>
                            <input type="text" id="anmFormType" value="Tablet" required>
                        </div>
                    </div>

                    <div class="anm-field">
                        <label for="anmMinAlert">Min. Reorder Alert <span class="anm-hint">(Threshold)</span></label>
                        <div class="anm-input-wrap">
                            <i data-lucide="bell"></i>
                            <input type="number" id="anmMinAlert" value="30" min="0">
                        </div>
                    </div>
                </div>

                <div class="anm-price-center">
                    <div class="anm-field">
                        <label for="anmPrice">Unit Price (RM) <span class="anm-req">*</span></label>
                        <div class="anm-input-wrap">
                            <span class="anm-rm">RM</span>
                            <input type="number" id="anmPrice" step="0.01" min="0" placeholder="0.00" required>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="anm-footer">
                    <button type="button" class="anm-btn-cancel" onclick="closeAddNewMedicineModal()">Cancel</button>
                    <button type="submit" class="anm-btn-save">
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
                    <input type="text" id="ansMedicineSearch"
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
                            <strong id="ansSelectedName">Paracetamol 500mg</strong>
                            <span class="ans-badge-selected">Selected</span>
                            <span class="ans-badge-id" id="ansSelectedId">MED-001</span>
                        </div>
                        <p class="ans-selected-meta" id="ansSelectedMeta">
                            Brand: Panadol ActiFast &bull; Category: Analgesic &bull; Current Stock: 240 units
                        </p>
                    </div>
                </div>

                <!-- 2x2 Inputs -->
                <div class="ans-grid-2">
                    <div class="ans-field">
                        <label for="ansBatchNo">Batch Number <span class="ans-req">*</span></label>
                        <div class="ans-input-wrap">
                            <i data-lucide="qr-code"></i>
                            <input type="text" id="ansBatchNo" placeholder="e.g. PAN001" required>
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
                            <input type="number" id="ansQuantity" min="1" placeholder="e.g. 150" required>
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

                <div class="mvd-info-box">
                    <div class="mvd-info-row">
                        <span class="mvd-info-label">Batch ID:</span>
                        <span class="mvd-batch-badge" id="mvdBatchId">1</span>
                    </div>

                    <div class="mvd-info-row">
                        <span class="mvd-info-label">Dosage Form:</span>
                        <span class="mvd-info-value" id="mvdDosageForm">Tablet</span>
                    </div>

                    <div class="mvd-info-row">
                        <span class="mvd-info-label">Stock Received Date:</span>
                        <span class="mvd-info-value" id="mvdReceivedDate">18/05/2026, 10.30 AM</span>
                    </div>
                </div>

                <button type="button" class="mvd-btn-done" onclick="closeMedicineDossierModal()">Done</button>
            </div>

        </div>
    </div>

    <!-- Pop-up Edit Medicine -->
    <div class="edm-backdrop" id="edmModalBackdrop" onclick="handleEdmBackdropClick(event)">
        <div class="edm-card" role="dialog" aria-modal="true" aria-labelledby="edmModalTitle">

            <!-- Header -->
            <div class="edm-header">
                <div class="edm-header-left">
                    <div class="edm-icon-badge">
                        <i data-lucide="user-cog"></i>
                    </div>
                    <h3 class="edm-title" id="edmModalTitle">Edit Medicine</h3>
                    <span class="edm-id-pill" id="edmHeaderPill">
                        <span class="edm-pill-dot"></span>
                        <span id="edmHeaderIdText">MED-001</span>
                    </span>
                </div>
                <button type="button" class="edm-close-btn" onclick="closeEditMedicineModal()" aria-label="Close">
                    <i data-lucide="x"></i>
                </button>
            </div>

            <!-- Form -->
            <form id="edmForm" class="edm-body" onsubmit="handleEdmSubmit(event)">
                <div class="edm-section-bar">
                    <div class="edm-section-left">
                        <i data-lucide="id-card"></i>
                        <span>Medicine Information</span>
                    </div>
                    <span class="edm-section-note">All fields required unless marked</span>
                </div>

                <div class="edm-row-top">
                    <div class="edm-field edm-id-col">
                        <label for="edmId">Medicine ID <span class="edm-req">*</span></label>
                        <div class="edm-input-wrap">
                            <span class="edm-prefix">#</span>
                            <input type="text" id="edmId" value="MED-009" required>
                        </div>
                    </div>

                    <div class="edm-field edm-name-col">
                        <label for="edmName">Medicine Name &amp; Dosage <span class="edm-req">*</span></label>
                        <div class="edm-input-wrap">
                            <i data-lucide="flask-conical"></i>
                            <input type="text" id="edmName" placeholder="e.g. Gaviscon Double Action Liquid 10ml" required>
                        </div>
                    </div>
                </div>

                <div class="edm-grid-2">
                    <div class="edm-field">
                        <label for="edmCategory">Category <span class="edm-req">*</span></label>
                        <div class="edm-input-wrap">
                            <i data-lucide="shapes"></i>
                            <input type="text" id="edmCategory" placeholder="e.g. Antibiotic" required>
                        </div>
                    </div>

                    <div class="edm-field">
                        <label for="edmBrand">Brand</label>
                        <div class="edm-input-wrap">
                            <i data-lucide="building-2"></i>
                            <input type="text" id="edmBrand" placeholder="e.g. Gaviscon">
                        </div>
                    </div>
                </div>

                <div class="edm-grid-2">
                    <div class="edm-field">
                        <label for="edmFormType">Dosage Form <span class="edm-req">*</span></label>
                        <div class="edm-input-wrap">
                            <i data-lucide="box"></i>
                            <input type="text" id="edmFormType" value="Tablet" required>
                        </div>
                    </div>

                    <div class="edm-field">
                        <label for="edmMinAlert">Min. Reorder Alert <span class="edm-hint">(Threshold)</span></label>
                        <div class="edm-input-wrap">
                            <i data-lucide="bell"></i>
                            <input type="number" id="edmMinAlert" value="30" min="0">
                        </div>
                    </div>
                </div>

                <div class="edm-grid-2 edm-price-row">
                    <div class="edm-field">
                        <label for="edmPrice">Unit Price (RM) <span class="edm-req">*</span></label>
                        <div class="edm-input-wrap">
                            <span class="edm-rm">RM</span>
                            <input type="number" id="edmPrice" step="0.01" min="0" placeholder="0.00" required>
                        </div>
                    </div>
                    <div></div>
                </div>

                <!-- Footer -->
                <div class="edm-footer">
                    <button type="button" class="edm-btn-cancel" onclick="closeEditMedicineModal()">Cancel</button>
                    <button type="submit" class="edm-btn-save">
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
            <p class="dlm-subtitle">Are you sure you want to delete this medicine information?</p>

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
    <script src="js/medicine-inventory.js"></script>
</body>

</html>