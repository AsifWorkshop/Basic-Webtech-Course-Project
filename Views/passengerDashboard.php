<?php
/**
 * Views/passengerDashboard.php
 * RideFlow Passenger Dashboard
 *
 * Session/role guard hook: this file only exposes the session state as data-*
 * attributes on <body>. The authoritative check is done by ../js/passengerDashboard.js,
 * which calls ../index.php/api/auth/verify?role=passenger.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$isLoggedIn    = !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
$currentRole   = $isLoggedIn ? (string)$_SESSION['role'] : '';
$passengerName = $isLoggedIn ? (string)($_SESSION['username'] ?? '') : '';
$displayName   = $passengerName !== '' ? $passengerName : 'Passenger';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RideFlow — Passenger Dashboard</title>
    <link rel="stylesheet" href="../css/signup.css">
    <link rel="stylesheet" href="../css/adminDashboard.css">
    <link rel="stylesheet" href="../css/passengerDashboard.css">
</head>

<body id="passenger-body"
      class="admin-page"
      data-page="passenger-dashboard"
      data-expected-role="passenger"
      data-logged-in="<?php echo $isLoggedIn ? 'true' : 'false'; ?>"
      data-session-role="<?php echo htmlspecialchars($currentRole, ENT_QUOTES, 'UTF-8'); ?>"
      data-verify-url="../index.php/api/auth/verify?role=passenger"
      data-logout-url="../index.php/api/logout">

    <!-- ===== HEADER & SESSION BAR ===== -->
    <header id="passenger-header" class="admin-header">
        <div id="passenger-header-top" class="admin-header-top">
            <a id="passenger-brand" class="admin-brand" href="passengerDashboard.php">RideFlow Passenger</a>

            <div id="passenger-session" class="admin-session">
                <span id="passenger-identity"
                      class="admin-identity"
                      data-session-username="<?php echo htmlspecialchars($passengerName, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($passengerName !== '' ? $passengerName : 'Not signed in', ENT_QUOTES, 'UTF-8'); ?>
                </span>
                <button type="button" id="logout-btn" class="btn btn-outline" data-action="logout">Log Out</button>
            </div>
        </div>

        <nav id="passenger-nav" class="admin-nav" aria-label="Passenger views">
            <button type="button" id="nav-request" class="admin-nav-btn is-active"
                    data-view="request" aria-controls="request-section" aria-pressed="true">Request Ride</button>
            <button type="button" id="nav-active" class="admin-nav-btn"
                    data-view="active" aria-controls="active-section" aria-pressed="false">Active Ride &amp; Offers</button>
            <button type="button" id="nav-history" class="admin-nav-btn"
                    data-view="history" aria-controls="history-section" aria-pressed="false">Ride History</button>
            <button type="button" id="nav-profile" class="admin-nav-btn"
                    data-view="profile" aria-controls="profile-section" aria-pressed="false">Profile</button>
        </nav>
    </header>

    <!-- ===== MAIN ===== -->
    <main id="passenger-main" class="admin-main">

        <h1 class="visually-hidden">Passenger Dashboard</h1>

        <!-- Global alert / status area -->
        <div id="passenger-alert"
             class="admin-alert"
             role="alert"
             aria-live="assertive"
             data-alert-type=""
             hidden></div>

        <div id="passenger-loading" class="admin-loading" role="status" aria-live="polite" hidden>
            Loading…
        </div>

        <!-- ===== 1. REQUEST A RIDE ===== -->
        <section id="request-section" class="admin-view is-active" data-view-section="request" aria-labelledby="request-title">
            <div class="section-heading">
                <h2 id="request-title">Request a Ride</h2>
            </div>

            <form id="request-ride-form" class="admin-form" data-form="request-ride">
                <div class="form-group">
                    <label for="pickup-location">Pickup Location</label>
                    <input type="text" id="pickup-location" name="pickup_location" maxlength="255"
                           placeholder="e.g. Lalbagh Fort, Dhaka" required>
                </div>

                <div class="form-group">
                    <label for="dropoff-location">Dropoff Location</label>
                    <input type="text" id="dropoff-location" name="dropoff_location" maxlength="255"
                           placeholder="e.g. Dhanmondi 27, Dhaka" required>
                </div>

                <div class="form-group">
                    <label for="passenger-fare">Your Offered Fare (BDT)</label>
                    <input type="number" id="passenger-fare" name="passenger_fare"
                           step="0.01" min="1" placeholder="e.g. 200.00" required>
                </div>

                <div class="form-actions">
                    <button type="submit" id="request-ride-btn" class="btn btn-primary" data-action="request-ride">
                        Submit Ride Request
                    </button>
                </div>
            </form>
        </section>

        <!-- ===== 2. ACTIVE RIDE & DRIVER OFFERS ===== -->
        <section id="active-section" class="admin-view" data-view-section="active" aria-labelledby="active-title" hidden>
            <div class="section-heading">
                <h2 id="active-title">Active Ride &amp; Driver Offers</h2>
                <button type="button" id="active-refresh-btn" class="btn btn-outline" data-action="refresh-active">Refresh</button>
            </div>

            <article id="active-trip-card" class="trip-card">
                <p id="active-trip-empty">You have no active ride request right now.</p>

                <div id="active-trip-details" hidden>
                    <p>
                        <strong>Trip #<span id="active-trip-id">—</span></strong>
                        <span id="active-trip-status" class="status-badge">—</span>
                    </p>
                    <p><strong>Route:</strong>
                        <span id="active-trip-pickup">—</span> →
                        <span id="active-trip-dropoff">—</span>
                    </p>
                    <p><strong>Your Offered Fare:</strong> <span id="active-trip-fare">—</span> BDT</p>
                    <p><strong>Final Fare:</strong> <span id="active-trip-final-fare">—</span></p>

                    <button type="button" id="active-trip-cancel-btn" class="btn btn-outline" data-action="cancel-trip">
                        Cancel Ride
                    </button>
                </div>
            </article>

            <div id="driver-offers-wrapper" hidden>
                <h3 id="driver-offers-title">Available Drivers &amp; Offers</h3>

                <div class="table-wrapper">
                    <table id="driver-offers-table" class="admin-table">
                        <caption class="visually-hidden">Driver offers for your active ride</caption>
                        <thead>
                            <tr>
                                <th scope="col">Driver</th>
                                <th scope="col">Vehicle</th>
                                <th scope="col">Plate</th>
                                <th scope="col">Rating</th>
                                <th scope="col">Status</th>
                                <th scope="col">Driver Fare (BDT)</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody id="driver-offers-body" class="table-body">
                            <!-- Rows are rendered by passengerDashboard.js.
                                 Each row carries data-offer-id and data-driver-id. -->
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ===== 3. RIDE HISTORY & RATING ===== -->
        <section id="history-section" class="admin-view" data-view-section="history" aria-labelledby="history-title" hidden>
            <div class="section-heading">
                <h2 id="history-title">My Ride History</h2>
                <button type="button" id="history-refresh-btn" class="btn btn-outline" data-action="refresh-history">Refresh</button>
            </div>

            <div class="filter-bar">
                <div class="form-group">
                    <label for="history-status-filter">Filter by Outcome</label>
                    <select id="history-status-filter" name="history_status" data-filter="history-status">
                        <option value="all">All Rides</option>
                        <option value="completed">Completed (Successful)</option>
                        <option value="cancelled">Cancelled (Unsuccessful)</option>
                    </select>
                </div>
            </div>

            <div class="table-wrapper">
                <table id="history-table" class="admin-table">
                    <caption class="visually-hidden">Your completed and cancelled rides</caption>
                    <thead>
                        <tr>
                            <th scope="col">Trip ID</th>
                            <th scope="col">Driver</th>
                            <th scope="col">Pickup</th>
                            <th scope="col">Dropoff</th>
                            <th scope="col">Final Fare</th>
                            <th scope="col">Status</th>
                            <th scope="col">Rating</th>
                            <th scope="col">Completed / Updated</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody id="history-table-body" class="table-body">
                        <!-- Rows are rendered by passengerDashboard.js.
                             Each row carries data-trip-id. -->
                    </tbody>
                </table>
            </div>

            <article id="rate-ride-panel" class="rate-panel" hidden>
                <h3 id="rate-panel-title">Rate Trip #<span id="rate-trip-id-label"></span></h3>

                <form id="rate-ride-form" class="admin-form" data-form="rate-ride">
                    <input type="hidden" id="rate-trip-id" name="trip_id">

                    <div class="form-group">
                        <label for="driver-rating-select">Star Rating (1–5)</label>
                        <select id="driver-rating-select" name="driver_rating" required>
                            <option value="">Select stars</option>
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Good</option>
                            <option value="3">3 - Okay</option>
                            <option value="2">2 - Poor</option>
                            <option value="1">1 - Terrible</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="driver-rating-comment">Comment (optional)</label>
                        <textarea id="driver-rating-comment" name="driver_comment" rows="3" maxlength="500"
                                  placeholder="Share feedback about your ride..."></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" id="rate-submit-btn" class="btn btn-primary">Submit Rating</button>
                        <button type="button" id="rate-cancel-btn" class="btn btn-outline" data-action="close-rating">Close</button>
                    </div>
                </form>
            </article>
        </section>

        <!-- ===== 4. PASSENGER PROFILE ===== -->
        <section id="profile-section" class="admin-view" data-view-section="profile" aria-labelledby="profile-title" hidden>
            <div class="section-heading">
                <h2 id="profile-title">My Profile</h2>
                <button type="button" id="profile-refresh-btn" class="btn btn-outline" data-action="refresh-profile">Refresh</button>
            </div>

            <article id="passenger-profile-summary" class="profile-summary">
                <img id="passenger-avatar-preview"
                     class="avatar avatar-lg"
                     alt="Passenger profile picture"
                     width="72"
                     height="72"
                     hidden
                     style="display:none;">
                <div class="profile-meta">
                    <p>
                        <strong id="passenger-profile-display-name"><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></strong>
                    </p>
                    <p id="passenger-profile-role-badge" class="status-badge">Role: Passenger</p>
                </div>
            </article>

            <form id="passenger-profile-form" class="admin-form" data-form="passenger-profile" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="passenger-profile-username">Username</label>
                    <input type="text" id="passenger-profile-username" name="username"
                           autocomplete="username" maxlength="80" required>
                </div>

                <div class="form-group">
                    <label for="passenger-profile-email">Email</label>
                    <input type="email" id="passenger-profile-email" name="email"
                           autocomplete="email" maxlength="150" required>
                </div>

                <div class="form-group">
                    <label for="passenger-profile-phone">Phone</label>
                    <input type="tel" id="passenger-profile-phone" name="phone"
                           autocomplete="tel" maxlength="20" required>
                </div>

                <div class="form-group">
                    <label for="passenger-profile-avatar">Profile Photo</label>
                    <input type="file" id="passenger-profile-avatar" name="profile"
                           accept="image/png, image/jpeg, image/webp">
                </div>

                <div class="form-group">
                    <label for="passenger-profile-current-password">
                        Current Password <small>(required only if changing password)</small>
                    </label>
                    <input type="password" id="passenger-profile-current-password"
                           name="current_password" autocomplete="current-password">
                </div>

                <div class="form-group">
                    <label for="passenger-profile-new-password">
                        New Password <small>(leave blank to keep current)</small>
                    </label>
                    <input type="password" id="passenger-profile-new-password"
                           name="new_password" autocomplete="new-password">
                </div>

                <div class="form-actions">
                    <button type="submit" id="passenger-profile-save-btn" class="btn btn-primary" data-action="save-profile">
                        Save Changes
                    </button>
                </div>
            </form>
        </section>

    </main>

    <!-- ===== FOOTER ===== -->
    <footer id="passenger-footer" class="admin-footer">
        <p>RideFlow Dispatch Platform · Passenger</p>
    </footer>
     
    <script src="../js/passengerDashboard.js"></script>
    <script src="../js/passengerProfile.js"></script>
    <script src="../js/passengerRideRequest.js"></script>
    <script src="../js/passengerRideOffers.js"></script>
    
</body>

</html>