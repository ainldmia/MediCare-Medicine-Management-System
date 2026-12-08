<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Membership | MediCare</title>

    <!-- GOOGLE FONT -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- LUCIDE ICONS -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- CSS -->
    <link rel="stylesheet" href="css/customer-membership.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/topbar.css">
</head>

<body>

    <div class="app-container">

        <!-- ================= SIDEBAR ================= -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- ================= MAIN CONTENT ================= -->
        <main class="main-content">


            <!-- TOP HEADER -->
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
                        aria-label="Siti Aminah">
                        SA
                    </div>

                </div>

            </header>

            <!-- ================= WORKSPACE ================= -->
            <div class="workspace-panel">


                <!-- PAGE HEADING -->
                <section class="membership-heading">

                    <h1>Customer Membership Directory</h1>

                    <button class="btn btn-primary register-btn"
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
                            placeholder="Enter customer phone number"
                            value="012-8839210">

                        <button class="btn btn-primary"
                            id="searchButton"
                            type="button">

                            <i data-lucide="search"></i>

                            <span>Search Customer</span>

                        </button>

                    </div>

                </section>


                <!-- ================= CUSTOMER PROFILE ================= -->
                <section class="member-profile-card">


                    <!-- CUSTOMER HEADER -->
                    <div class="member-card-header">

                        <div class="member-name-area">

                            <h2 id="customerName">

                                Tan Mei Ling

                                <span class="member-id">
                                    ID: MEM001
                                </span>

                            </h2>

                            <span class="member-status">
                                Active Member
                            </span>

                        </div>


                        <button class="btn btn-primary edit-btn"
                            id="editButton"
                            type="button">

                            <i data-lucide="edit"></i>

                            <span>Edit Profile</span>

                        </button>

                    </div>


                    <!-- CUSTOMER DETAILS -->
                    <div class="membership-details">


                        <!-- PHONE NUMBER -->
                        <div class="phone-info">

                            <span>Phone Number</span>

                            <strong id="customerPhone">
                                012-8839210
                            </strong>

                        </div>


                        <!-- DISCOUNT CARD -->
                        <div class="discount-box">

                            <div class="discount-title">

                                <i data-lucide="circle-check"></i>

                                <strong>Active Member</strong>

                            </div>

                            <h4>5% discount</h4>

                            <p>
                                Standard loyalty<br>
                                entitlement
                            </p>

                        </div>

                    </div>

                </section>


                <!-- ================= MEMBERSHIP FORM ================= -->
                <section class="membership-form-card"
                    id="membershipFormSection">


                    <!-- FORM HEADER -->
                    <div class="form-heading">

                        <p class="form-label">

                            <i data-lucide="contact"></i>

                            REGISTRATION CONSOLE

                        </p>

                        <h2>Membership Add / Update Form</h2>

                    </div>


                    <!-- FORM -->
                    <form id="membershipForm">


                        <!-- FULL NAME -->
                        <div class="form-group">

                            <label for="fullName">

                                Full Name (as per MyKad / Passport)

                                <span>*</span>

                            </label>

                            <input
                                type="text"
                                id="fullName"
                                placeholder="e.g. Tan Mei Ling"
                                required>

                        </div>


                        <!-- PHONE NUMBER -->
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


                        <!-- FORM BUTTONS -->
                        <div class="form-actions">

                            <button type="reset"
                                class="btn btn-reset">

                                Reset Form

                            </button>


                            <button type="submit"
                                class="btn btn-primary save-btn">

                                <i data-lucide="save"></i>

                                <span>Save Member Details</span>

                            </button>

                        </div>

                    </form>

                </section>


            </div>

        </main>

    </div>


    <!-- JAVASCRIPT -->
    <script src="js/sidebar.js"></script>
    <script src="js/customer-membership.js"></script>

</body>

</html>