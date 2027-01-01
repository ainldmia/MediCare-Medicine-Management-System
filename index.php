<?php
session_start();

$loginError = $_SESSION['login_error'] ?? false;
unset($_SESSION['login_error']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | MediCare Pharmacy Medicine Management System</title>

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="css/login.css">

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body>

    <!-- Header -->
    <header class="header">
        <img src="images/logo.png" alt="MediCare Logo" class="logo">

        <h3>MediCare Pharmacy Medicine Management System</h3>
    </header>

    <!-- Login Container -->
    <main class="login-container">

        <div class="login-card">

            <!-- Login Logo -->
            <img src="images/logo.png" alt="MediCare Logo" class="login-icon">

            <h1>Medicare Pharmacy</h1>
            <p class="subtitle">Medicine Management System</p>

            <div class="portal-label">
                <span>●</span> CLINICAL STAFF PORTAL • POS-V3.2
            </div>

            <!-- Error Message -->
            <?php if ($loginError): ?>

                <div class="error-message show" role="alert">
                    <i data-lucide="alert-circle"></i>

                    <span>
                        Invalid username or password. Please re-enter
                        your clinical credentials.
                    </span>

                    <button type="button" class="close-error"
                        aria-label="Dismiss error"
                        onclick="this.parentElement.style.display='none'">
                        <i data-lucide="x"></i>
                    </button>
                </div>

            <?php endif; ?>

            <!-- Login Form -->
            <form action="auth/login-process.php" method="POST">

                <label for="username">Username</label>

                <div class="input-group">
                    <i data-lucide="user"></i>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="e.g. siti.aminah"
                        autocomplete="username"
                        required>
                </div>

                <label for="password">Password</label>

                <div class="input-group">
                    <i data-lucide="lock-keyhole"></i>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required>

                    <button type="button" id="togglePassword"
                        aria-label="Toggle password visibility">

                        <svg width="20" height="20" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>

                    </button>
                </div>

                <button type="submit" class="login-button">
                    Log In
                    <i data-lucide="arrow-right"></i>
                </button>

            </form>

            <!-- Security Notice -->
            <div class="security-notice">

                <h4>
                    <i data-lucide="shield-check"></i>
                    RESTRICTED CLINICAL NODE
                </h4>

                <p>
                    Authorized Malaysian Pharmacy Dispensary Personnel
                    Only. For technical assistance, contact In-House IT
                    Support.
                </p>

            </div>

        </div>

    </main>

    <script src="js/login.js"></script>

    <script>
        if (window.lucide) window.lucide.createIcons();
    </script>

</body>

</html>