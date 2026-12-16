<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$allowedRoles = ['passenger', 'dispatcher', 'admin'];
$selectedRole = isset($_GET['role']) ? strtolower(trim((string)$_GET['role'])) : 'passenger';
if (!in_array($selectedRole, $allowedRoles, true)) {
    $selectedRole = 'passenger';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RideFlow — Sign Up</title>
    <link rel="stylesheet" href="../css/signup.css">
</head>

<body>

    <!-- ===== HEADER ===== -->
    <header id="site-header">
        <a id="logo" href="Landingpage.php">RideFlow</a>

        <nav id="main-nav">
            <a id="nav-home" href="landingPage.php">Home</a>
            <a id="nav-login" href="login.php">Log In</a>
            <a id="nav-driver-signup" href="driverSignupPage.php">Driver Sign Up</a>
        </nav>
    </header>

    <!-- ===== MAIN ===== -->
    <main id="main-content">
        <section id="signup-card">

            <header id="signup-heading">
                <h1 id="signup-title">Create Account</h1>
                <p id="signup-subtitle">Sign up as a Passenger, Dispatcher, or Admin.</p>
            </header>

            <div id="form-message" role="alert"></div>

            <form id="signup-form">

                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <option value="passenger" <?php echo $selectedRole === 'passenger' ? 'selected' : ''; ?>>Passenger</option>
                        <option value="dispatcher" <?php echo $selectedRole === 'dispatcher' ? 'selected' : ''; ?>>Dispatcher</option>
                        <option value="admin" <?php echo $selectedRole === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Choose a username" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="you@example.com" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" placeholder="+880 1XXX-XXXXXX" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Create a password" required>
                </div>

                <div class="form-group">
                    <label for="profile_pic">Profile Picture</label>
                    <div id="upload-row">
                        <input type="file" id="profile_pic" name="profile_pic" accept="image/jpeg,image/png,image/webp">
                        <button type="button" id="upload-pic-btn" class="btn btn-outline" onclick="uploadProfilePicture()">Upload Picture</button>
                    </div>
                    <div id="upload-status"></div>
                    <input type="hidden" id="profile_path" name="profile"  value="">
                </div>

                <button type="submit" id="signup-submit-btn" class="btn btn-primary btn-block">Sign Up</button>
            </form>

            <div id="signup-footer">
                <p id="login-prompt">Already have an account? <a id="login-link" href="login.php">Log In</a></p>
                <p id="driver-prompt">Want to drive? <a id="driver-link" href="driverSignupPage.php">Go to Driver Sign Up</a></p>
            </div>

        </section>
    </main>

    <script src="../js/signupPage.js"></script>
</body>

</html>