
<?php
$pageTitle = "Best-Selling Medicines";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Top 10 Best-Selling Medicines | MediCare</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest"></script>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/best-selling.css">
</head>

<body>

<div class="app-container">

    <?php include 'sidebar.php'; ?>

    <main class="main-content">

        <!-- TOP BAR -->
        <header class="topbar">

            <div class="date-pill">
                <i data-lucide="calendar"></i>
                <span id="currentDate">Loading date...</span>
            </div>

            <div class="user-profile">

                <div class="user-info">
                    <span class="user-name">Siti Aminah, RPh</span>
                    <span class="user-role">Chief Pharmacist</span>
                </div>

                <div class="avatar avatar-initials"
                     role="img"
                     aria-label="Siti Aminah">
                    SA
                </div>

            </div>

        </header>

        <!-- MAIN WORKSPACE -->
        <section class="workspace-panel best-workspace">

            <div class="best-heading">

                <div>
                    <p class="eyebrow">PHARMACY PERFORMANCE</p>
                    <h2>Top 10 Best-Selling Medicines</h2>
                </div>

                <!-- MONTH AND YEAR FILTER -->
                <div class="period-filters">

                    <label class="period-select">
                        <i data-lucide="calendar-days"></i>

                        <select id="monthFilter">
                            <option value="October">October</option>
                            <option value="January">January</option>
                            <option value="February">February</option>
                            <option value="March">March</option>
                            <option value="April">April</option>
                            <option value="May">May</option>
                            <option value="June">June</option>
                            <option value="July">July</option>
                            <option value="August">August</option>
                            <option value="September">September</option>
                            <option value="November">November</option>
                            <option value="December">December</option>
                        </select>
                    </label>

                    <label class="period-select">
                        <i data-lucide="calendar"></i>

                        <select id="yearFilter">
                            <option>2024</option>
                            <option>2025</option>
                            <option>2026</option>
                        </select>
                    </label>

                </div>

            </div>

            <!-- RANKING TABLE -->
            <section class="ranking-card">

                <div class="ranking-card-header">

                    <div>
                        <h3>Detailed Ranking Table</h3>
                        <p>Medicines ranked by quantity sold</p>
                    </div>

                    <span class="items-count" id="itemsCount">
                        Showing 10 of 10 items
                    </span>

                </div>

                <div class="table-responsive">

                    <table class="ranking-table">

                        <thead>
                            <tr>
                                <th class="rank-col">Rank</th>
                                <th>Medicine Name &amp; Strength</th>
                                <th>Category</th>
                                <th class="numeric">Unit Price</th>
                                <th class="numeric">Quantity Sold</th>
                                <th class="numeric">Total Revenue</th>
                            </tr>
                        </thead>

                        <tbody id="rankingBody"></tbody>

                    </table>

                </div>

                <div class="empty-state" id="emptyState" hidden>
                    <i data-lucide="search-x"></i>
                    <p>No medicines found.</p>
                </div>

                <div class="table-note">
                    <i data-lucide="info"></i>
                    <span>
                        Sample display data for interface development.
                        Database integration will be added later.
                    </span>
                </div>

            </section>

        </section>

    </main>

</div>

<script src="js/sidebar.js"></script>
<script src="js/best-selling.js"></script>

</body>
</html>
