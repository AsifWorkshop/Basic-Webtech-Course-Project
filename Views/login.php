<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RideFlow — Log In</title>
    <link rel="stylesheet" href="../css/signup.css">
    <link rel="stylesheet" href="../css/login.css">
</head>

<body>

    <!-- ===== HEADER ===== -->
    <header id="site-header">
        <a id="logo" href="Landingpage.php">RideFlow</a>

        <nav id="main-nav">
            <a id="nav-home" href="Landingpage.php">Home</a>
            <a id="nav-signup" href="signupPage.php">Sign Up</a>
            <a id="nav-driver-signup" href="driverSignupPage.php">Driver Sign Up</a>
        </nav>
    </header>

    <!-- ===== MAIN ===== -->
    <main id="main-content">
        <section id="login-card">

            <header id="login-heading">
                <h1 id="login-title">Log In</h1>
                <p id="login-subtitle">Welcome back. Enter your details to continue.</p>
            </header>

            <div id="form-message" role="alert"></div>

            <form id="login-form">

                <div class="form-group">
                    <label for="login">Email or Username</label>
                    <input type="text" id="login" name="login" placeholder="you@example.com or username" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>

                <button type="submit" id="login-submit-btn" class="btn btn-primary btn-block">Log In</button>
            </form>

            <div id="login-footer">
                <p id="signup-prompt">Don't have an account? <a id="signup-link" href="signupPage.php">Sign Up</a></p>
                <p id="driver-prompt">Want to drive? <a id="driver-link" href="driverSignupPage.php">Driver Sign Up</a></p>
            </div>

        </section>
    </main>

    <script src="../js/login.js"></script>
</body>

</html>