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
    <title>RideFlow — Driver Sign Up</title>
    <link rel="stylesheet" href="../css/signup.css">
    <link rel="stylesheet" href="../css/driver-signup.css">
</head>

<body>

    <!-- ===== HEADER ===== -->
    <header id="site-header">
        <a id="logo" href="Landingpage.php">RideFlow</a>

        <nav id="main-nav">
            <a id="nav-home" href="landingPage.php">Home</a>
            <a id="nav-login" href="login.php">Log In</a>
            <a id="nav-passenger-signup" href="signupPage.php">Passenger / Staff Sign Up</a>
        </nav>
    </header>

    <!-- ===== MAIN ===== -->
    <main id="main-content">
        <section id="signup-card" class="wide">

            <header id="signup-heading">
                <h1 id="signup-title">Driver Registration</h1>
                <p id="signup-subtitle">Create your account and submit driver and vehicle details.</p>
            </header>

            <div id="form-message" role="alert"></div>

            <form id="driver-signup-form">

                <!-- Account Details -->
                <fieldset id="account-fieldset" class="form-section">
                    <legend id="account-legend">Account Details</legend>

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
                        <input type="hidden" id="profile_path" name="profile" value="">
                    </div>
                </fieldset>

                <!-- Driver & Vehicle Details -->
                <fieldset id="vehicle-fieldset" class="form-section">
                    <legend id="vehicle-legend">Driver &amp; Vehicle Details</legend>

                    <div class="form-group">
                        <label for="license_number">License Number</label>
                        <input type="text" id="license_number" name="license_number" placeholder="Driving license number" required>
                    </div>

                    <div class="form-group">
                        <label for="vehicle_type">Vehicle Type</label>
                        <input type="text" id="vehicle_type" name="vehicle_type" placeholder="e.g. Sedan, Bike, CNG" required>
                    </div>

                    <div class="form-group">
                        <label for="vehicle_model">Vehicle Model</label>
                        <input type="text" id="vehicle_model" name="vehicle_model" placeholder="e.g. Toyota Corolla 2018" required>
                    </div>

                    <div class="form-group">
                        <label for="vehicle_plate">Vehicle Plate Number</label>
                        <input type="text" id="vehicle_plate" name="vehicle_plate" placeholder="e.g. DHAKA METRO LA-12-3456" required>
                    </div>
                </fieldset>

                <button type="submit" id="driver-signup-submit-btn" class="btn btn-primary btn-block">Register as Driver</button>
            </form>

            <div id="signup-footer">
                <p id="login-prompt">Already registered? <a id="login-link" href="login.php?role=driver">Log In</a></p>
            </div>

        </section>
    </main>

    <script src="../js/driverSignupPage.js"></script>
</body>

</html>