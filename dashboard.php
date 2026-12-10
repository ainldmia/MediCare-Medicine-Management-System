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
                    <div class="user-name">Siti Aminah</div>
                    <div class="user-role">Pharmacy Admin</div>
                </div>

                <div class="avatar avatar-initials"
                    role="img"
                    aria-label="Siti Aminah">SA</div>

            </div>

        </header>


        <!-- Dashboard Content -->
        <section class="dashboard-content">

            <!-- Welcome Banner -->
            <div class="welcome-banner">

                <span>Pharmacy Shift</span>

                <h1>
                    Selamat Datang, Pharmacist Siti Aminah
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
                                <tr>
                                    <td>
                                        <strong>Paracetamol 500mg</strong>
                                        <small>Panadol Actifast • Tablet</small>
                                    </td>
                                    <td>Analgesic</td>
                                    <td>
                                        <div class="stock-buffer">
                                            <span class="stock-quantity">41 boxes</span>
                                            <span class="stock-minimum">Min: 50</span>

                                            <div class="stock-progress">
                                                <div class="stock-progress-fill"
                                                    style="width: 82%;"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="status low">Low Stock</span></td>
                                    <td><a href="medicine-inventory.php" class="restock-button">Restock</a></td>
                                </tr>

                                <tr>
                                    <td>
                                        <strong>Amoxicillin 250mg</strong>
                                        <small>Amoxil • Capsule</small>
                                    </td>
                                    <td>Antibiotic</td>
                                    <td>
                                        <div class="stock-buffer">
                                            <span class="stock-quantity">9 bottles</span>
                                            <span class="stock-minimum">Min: 50</span>

                                            <div class="stock-progress">
                                                <div class="stock-progress-fill"
                                                    style="width: 18%;"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="status critical">Critically Low</span></td>
                                    <td><a href="medicine-inventory.php" class="restock-button">Restock</a></td>
                                </tr>

                                <tr>
                                    <td>
                                        <strong>Cetirizine 10mg</strong>
                                        <small>Zyrtec • Tablet</small>
                                    </td>
                                    <td>Antihistamine</td>
                                    <td>
                                        <div class="stock-buffer">
                                            <span class="stock-quantity">8 boxes</span>
                                            <span class="stock-minimum">Min: 30</span>

                                            <div class="stock-progress">
                                                <div class="stock-progress-fill"
                                                    style="width: 26.67%;"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="status critical">Critically Low</span></td>
                                    <td><a href="medicine-inventory.php" class="restock-button">
                                            Restock
                                        </a></td>
                                </tr>

                                <tr>
                                    <td>
                                        <strong>Metformin 500mg</strong>
                                        <small>Glucophage • Tablet</small>
                                    </td>

                                    <td>Antidiabetic</td>

                                    <td>
                                        <div class="stock-buffer">
                                            <span class="stock-quantity">45 boxes</span>
                                            <span class="stock-minimum">Min: 50</span>

                                            <div class="stock-progress">
                                                <div class="stock-progress-fill"
                                                    style="width: 90%;"></div>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="status low">Low Stock</span>
                                    </td>

                                    <td>
                                        <a href="medicine-inventory.php" class="restock-button">Restock</a>
                                    </td>
                                </tr>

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
                            4 Batches Alerted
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
                                <tr>
                                    <td>
                                        <strong>Amlodipine Besylate 5mg</strong>
                                        <small>Norvasc • Tablet</small>
                                    </td>
                                    <td><span class="batch-badge">AML001</span></td>
                                    <td>29/12/2026</td>
                                    <td><span class="expiry-text" data-expiry="2026-12-29">--</span></td>
                                </tr>

                                <tr>
                                    <td>
                                        <strong>Vitamin C 500mg</strong>
                                        <small>Redoxon • Tablet</small>
                                    </td>
                                    <td><span class="batch-badge">VTC001</span></td>
                                    <td>03/01/2027</td>
                                    <td><span class="expiry-text" data-expiry="2027-01-03">--</span></td>
                                </tr>

                                <tr>
                                    <td>
                                        <strong>Loratadine 10mg</strong>
                                        <small>Clarityn • Tablet</small>
                                    </td>
                                    <td><span class="batch-badge">LOR001</span></td>
                                    <td>06/01/2027</td>
                                    <td><span class="expiry-text" data-expiry="2027-01-06">--</span></td>
                                </tr>

                                <tr>
                                    <td>
                                        <strong>Cough Syrup 35mg</strong>
                                        <small>Prospan • Syrup</small>
                                    </td>
                                    <td><span class="batch-badge">COU001</span></td>
                                    <td>08/01/2027</td>
                                    <td><span class="expiry-text" data-expiry="2027-01-08">--</span></td>
                                </tr>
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