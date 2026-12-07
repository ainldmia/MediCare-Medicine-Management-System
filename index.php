
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | MediCare Medicine Management System</title>

    <link rel="stylesheet" href="css/login.css">
</head>

<body>

    <!-- Header -->
    <header class="header">
        <div class="logo">✚</div>
        <h3>MediCare Medicine Management System</h3>
    </header>

    <!-- Login Container -->
    <main class="login-container">

        <div class="login-card">

            <!-- Login Logo -->
            <div class="login-icon">✚</div>

            <h1>Medicare Pharmacy</h1>
            <p class="subtitle">Medicine Management System</p>

            <div class="portal-label">
                <span>●</span> CLINICAL STAFF PORTAL • POS-V3.2
            </div>

            <!-- Error Message -->
            <div class="error-message">
                <span>ⓘ</span>
                Invalid username or password. Please re-enter
                your clinical credentials.
            </div>

            <!-- Login Form -->
            <form action="auth/login.php" method="POST">

                <label for="username">Username</label>

                <div class="input-group">
                    <span>♙</span>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="e.g. sitiaminah or RPH-9402"
                        required
                    >
                </div>

                <label for="password">Password</label>

                <div class="input-group">
                    <span>♙</span>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                    >
                    <button type="button" id="togglePassword">
                        <svg width="20" height="20" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>

                <button type="submit" class="login-button">
                    Log In →
                </button>

            </form>

            <!-- Security Notice -->
            <div class="security-notice">

                <h4>♧ RESTRICTED CLINICAL NODE</h4>

                <p>
                    Authorized Malaysian Pharmacy Dispensary Personnel
                    Only. For technical assistance, contact In-House IT
                    Support.
                </p>

            </div>

        </div>

    </main>

<script src="js/login.js"></script>

</body>
</html>
