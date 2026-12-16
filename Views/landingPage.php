<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$isLoggedIn  = !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
$currentRole = $isLoggedIn ? (string)$_SESSION['role'] : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RideFlow — Dispatch &amp; Ride-Sharing Platform</title>
    <link rel="stylesheet" href="../css/landingPage.css">
</head>

<body>

    <!-- ===== HEADER ===== -->
    <header id="site-header">
        <div id="logo-area">
            <a id="logo" href="landingPage.php">RideFlow</a>
        </div>

        <nav id="main-nav">
            <a id="nav-how-it-works" href="#how-it-works">How It Works</a>
            <a id="nav-roles" href="#roles">Roles</a>
        </nav>

        <div id="auth-area">
            <?php if ($isLoggedIn): ?>
                <span id="role-badge">Role: <?php echo htmlspecialchars(ucfirst($currentRole)); ?></span>
                <a id="dashboard-link" class="btn btn-outline" href="login.php">Dashboard</a>
            <?php else: ?>
                <a id="login-link" class="btn btn-outline" href="login.php">Log In</a>
                <a id="signup-link" class="btn btn-primary" href="signupPage.php">Sign Up</a>
            <?php endif; ?>
        </div>
    </header>

    <main id="main-content">

        <!-- ===== HERO ===== -->
        <section id="hero">
            <h1 id="hero-title">Smart Ride Requests &amp; Live Dispatch Coordination</h1>
            <p id="hero-text">
                Request trips with clear fare expectations, coordinate driver offers through dispatchers,
                track trip status history, and manage payments on RideFlow.
            </p>

            <div id="hero-actions">
                <a id="btn-signup-passenger" class="btn btn-primary" href="signupPage.php">Sign up as Passenger</a>
                <a id="btn-signup-driver" class="btn btn-primary" href="driverSignupPage.php">Sign up as Driver</a>
                <a id="btn-apply-dispatcher" class="btn btn-outline" href="signupPage.php">Apply as Dispatcher</a>
                <a id="btn-apply-admin" class="btn btn-outline" href="signupPage.php">Apply as Admin</a>
                <a id="btn-login" class="btn btn-link" href="login.php">Log In</a>
            </div>
        </section>

        <!-- ===== HOW IT WORKS ===== -->
        <section id="how-it-works">
            <h2 id="how-title">How RideFlow Works</h2>
            <ol id="steps-list">
                <li id="step-1" class="step">Passenger creates a trip with pickup, dropoff, and passenger fare.</li>
                <li id="step-2" class="step">Dispatcher coordinates driver offers and driver responses.</li>
                <li id="step-3" class="step">Trip status history logs every state transition.</li>
                <li id="step-4" class="step">Payment and driver rating complete the trip cycle.</li>
            </ol>
        </section>

        <!-- ===== ROLES ===== -->
        <section id="roles">
            <h2 id="roles-title">Roles</h2>

            <div id="roles-grid">
                <article id="role-passenger" class="role-card">
                    <h3 id="role-passenger-title">Passenger</h3>
                    <p id="role-passenger-text">Book rides, track trip status, pay fares, and rate drivers.</p>
                    <a id="role-passenger-link" class="btn btn-primary" href="signupPage.php">Passenger Signup</a>
                </article>

                <article id="role-driver" class="role-card">
                    <h3 id="role-driver-title">Driver</h3>
                    <p id="role-driver-text">Manage availability, respond to trip offers, and complete rides.</p>
                    <a id="role-driver-link" class="btn btn-primary" href="driverSignupPage.php">Driver Signup</a>
                </article>

                <article id="role-dispatcher" class="role-card">
                    <h3 id="role-dispatcher-title">Dispatcher</h3>
                    <p id="role-dispatcher-text">Oversee trip requests, assign or send offers, and monitor active rides.</p>
                    <a id="role-dispatcher-link" class="btn btn-outline" href="signupPage.php">Dispatcher Login</a>
                </article>

                <article id="role-admin" class="role-card">
                    <h3 id="role-admin-title">Admin</h3>
                    <p id="role-admin-text">Manage users, approve drivers, and oversee platform records.</p>
                    <a id="role-admin-link" class="btn btn-outline" href="signupPage.php">Admin Login</a>
                </article>
            </div>
        </section>

    </main>

    <!-- ===== FOOTER ===== -->
    <footer id="site-footer">
        <p id="footer-text">RideFlow Dispatch Platform</p>
        <nav id="footer-links">
            <a id="footer-login" href="login.php">Login</a>
            <a id="footer-signup" href="signupPage.php">Signup</a>
        </nav>
    </footer>

    <!-- <script src="/../js/landingpage.js"></script> -->
</body>

</html>