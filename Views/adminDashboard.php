<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$isLoggedIn  = !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
$currentRole = $isLoggedIn ? (string)$_SESSION['role'] : '';
$adminName   = $isLoggedIn ? (string)($_SESSION['username'] ?? 'Admin') : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RideFlow — Admin Dashboard</title>
    <link rel="stylesheet" href="../css/signup.css">
    <link rel="stylesheet" href="../css/adminDashboard.css">
</head>

<body id="admin-body"
      class="admin-page"
      data-page="admin-dashboard"
      data-expected-role="admin"
      data-logged-in="<?php echo $isLoggedIn ? 'true' : 'false'; ?>"
      data-session-role="<?php echo htmlspecialchars($currentRole, ENT_QUOTES, 'UTF-8'); ?>"
      data-verify-url="../index.php/api/auth/verify?role=admin"
      data-logout-url="../index.php/api/logout">

    <!-- ===== HEADER & SESSION BAR ===== -->
    <header id="admin-header" class="admin-header">
        <div id="admin-header-top" class="admin-header-top">
            <a id="admin-brand" class="admin-brand" href="adminDashboard.php">RideFlow Admin</a>

            <div id="admin-session" class="admin-session">
                <span id="admin-identity"
                      class="admin-identity"
                      data-session-username="<?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($adminName !== '' ? $adminName : 'Not signed in', ENT_QUOTES, 'UTF-8'); ?>
                </span>
                <button type="button" id="logout-btn" class="btn btn-outline" data-action="logout">Log Out</button>
            </div>
        </div>

        <nav id="admin-nav" class="admin-nav" aria-label="Admin views">
            <button type="button" id="nav-overview" class="admin-nav-btn is-active"
                    data-view="overview" aria-controls="overview-section" aria-pressed="true">Overview</button>
            <button type="button" id="nav-users" class="admin-nav-btn"
                    data-view="users" aria-controls="users-section" aria-pressed="false">Users</button>
            <button type="button" id="nav-drivers" class="admin-nav-btn"
                    data-view="drivers" aria-controls="drivers-section" aria-pressed="false">Drivers</button>
            <button type="button" id="nav-rides" class="admin-nav-btn"
                    data-view="rides" aria-controls="rides-section" aria-pressed="false">Rides &amp; Dispatches</button>
            <button type="button" id="nav-profile" class="admin-nav-btn"
                    data-view="profile" aria-controls="profile-section" aria-pressed="false">Profile</button>
        </nav>
    </header>

    <!-- ===== MAIN ===== -->
    <main id="admin-main" class="admin-main">

        <!-- Global alert / status area -->
        <div id="admin-alert"
             class="admin-alert"
             role="alert"
             aria-live="assertive"
             data-alert-type=""
             hidden></div>

        <div id="admin-loading" class="admin-loading" role="status" aria-live="polite" hidden>
            Loading…
        </div>

        <!-- ===== OVERVIEW ===== -->
        <section id="overview-section" class="admin-view is-active" data-view-section="overview" aria-labelledby="overview-title">
            <div class="section-heading">
                <h2 id="overview-title">Overview</h2>
                <button type="button" id="overview-refresh-btn" class="btn btn-outline" data-action="refresh-overview">Refresh</button>
            </div>

            <div id="overview-stats" class="stats-grid">
                <article class="stat-card" data-stat="total-users">
                    <h3 class="stat-label">Total Users</h3>
                    <p class="stat-value" id="stat-total-users">—</p>
                </article>

                <article class="stat-card" data-stat="active-accounts">
                    <h3 class="stat-label">Active Accounts</h3>
                    <p class="stat-value" id="stat-active-accounts">—</p>
                </article>

                <article class="stat-card" data-stat="drivers">
                    <h3 class="stat-label">Drivers</h3>
                    <p class="stat-value" id="stat-drivers">—</p>
                </article>

                <article class="stat-card" data-stat="dispatchers">
                    <h3 class="stat-label">Dispatchers</h3>
                    <p class="stat-value" id="stat-dispatchers">—</p>
                </article>

                <article class="stat-card" data-stat="passengers">
                    <h3 class="stat-label">Passengers</h3>
                    <p class="stat-value" id="stat-passengers">—</p>
                </article>

                <article class="stat-card" data-stat="total-rides">
                    <h3 class="stat-label">Total Rides / Dispatches</h3>
                    <p class="stat-value" id="stat-total-rides">—</p>
                </article>
            </div>
        </section>

        <!-- ===== USERS MANAGEMENT ===== -->
        <section id="users-section" class="admin-view" data-view-section="users" aria-labelledby="users-title" hidden>
            <div class="section-heading">
                <h2 id="users-title">Users</h2>
                <button type="button" id="users-refresh-btn" class="btn btn-outline" data-action="refresh-users">Refresh</button>
            </div>

            <form id="users-filter-form" class="filter-bar" role="search" data-form="users-filter">
                <div class="form-group">
                    <label for="user-search">Search</label>
                    <input type="search" id="user-search" name="search"
                           placeholder="Username, email, or phone" autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="user-role-filter">Role</label>
                    <select id="user-role-filter" name="role" data-filter="role">
                        <option value="all">All roles</option>
                        <option value="passenger">Passenger</option>
                        <option value="driver">Driver</option>
                        <option value="dispatcher">Dispatcher</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="user-status-filter">Status</label>
                    <select id="user-status-filter" name="status" data-filter="status">
                        <option value="all">All statuses</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </form>

            <div class="table-wrapper">
                <table id="users-table" class="admin-table">
                    <caption class="visually-hidden">List of registered users</caption>
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Profile</th>
                            <th scope="col">Username</th>
                            <th scope="col">Email</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="users-table-body" class="table-body">
                        <!-- Rows are rendered by adminDashboard.js.
                             Row template:
                             <tr data-user-id="" data-username="">
                               <td data-cell="id"></td>
                               <td data-cell="profile"><img class="avatar" alt=""></td>
                               <td data-cell="username"></td>
                               <td data-cell="email"></td>
                               <td data-cell="phone"></td>
                               <td data-cell="role"></td>
                               <td data-cell="status"><span class="status-badge"></span></td>
                               <td data-cell="actions">
                                 <button type="button" class="btn btn-outline btn-sm" data-action="toggle-status" data-user-id=""></button>
                                 <select data-role-select data-user-id=""></select>
                                 <button type="button" class="btn btn-primary btn-sm" data-action="update-role" data-user-id="">Update Role</button>
                               </td>
                             </tr>
                        -->
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ===== DRIVERS & VEHICLES OVERSIGHT ===== -->
        <section id="drivers-section" class="admin-view" data-view-section="drivers" aria-labelledby="drivers-title" hidden>
            <div class="section-heading">
                <h2 id="drivers-title">Drivers &amp; Vehicles</h2>
                <button type="button" id="drivers-refresh-btn" class="btn btn-outline" data-action="refresh-drivers">Refresh</button>
            </div>

            <div class="table-wrapper">
                <table id="drivers-table" class="admin-table">
                    <caption class="visually-hidden">Registered drivers and their vehicles</caption>
                    <thead>
                        <tr>
                            <th scope="col">Driver</th>
                            <th scope="col">License Number</th>
                            <th scope="col">Vehicle Type</th>
                            <th scope="col">Vehicle Model</th>
                            <th scope="col">Plate Number</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody id="drivers-table-body" class="table-body">
                        <!-- Rows are rendered by adminDashboard.js.
                             Row template:
                             <tr data-driver-id="">
                               <td data-cell="driver"></td>
                               <td data-cell="license"></td>
                               <td data-cell="vehicle-type"></td>
                               <td data-cell="vehicle-model"></td>
                               <td data-cell="plate"></td>
                               <td data-cell="status"><span class="status-badge"></span></td>
                             </tr>
                        -->
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ===== RIDES & DISPATCHES MONITORING ===== -->
        <section id="rides-section" class="admin-view" data-view-section="rides" aria-labelledby="rides-title" hidden>
            <div class="section-heading">
                <h2 id="rides-title">Rides &amp; Dispatches</h2>
                <button type="button" id="rides-refresh-btn" class="btn btn-outline" data-action="refresh-rides">Refresh</button>
            </div>

            <form id="rides-filter-form" class="filter-bar" role="search" data-form="rides-filter">
                <div class="form-group">
                    <label for="ride-status-filter">Status</label>
                    <select id="ride-status-filter" name="status" data-filter="status">
                        <option value="all">All statuses</option>
                        <option value="requested">Requested</option>
                        <option value="dispatching">Dispatching</option>
                        <option value="awaiting_passenger">Awaiting Passenger</option>
                        <option value="accepted">Accepted</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
            </form>

            <div class="table-wrapper">
                <table id="rides-table" class="admin-table">
                    <caption class="visually-hidden">Ride and dispatch monitoring</caption>
                    <thead>
                        <tr>
                            <th scope="col">Ride ID</th>
                            <th scope="col">Passenger</th>
                            <th scope="col">Driver</th>
                            <th scope="col">Pickup</th>
                            <th scope="col">Dropoff</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody id="rides-table-body" class="table-body">
                        <!-- Rows are rendered by adminDashboard.js.
                             Row template:
                             <tr data-ride-id="">
                               <td data-cell="id"></td>
                               <td data-cell="passenger"></td>
                               <td data-cell="driver"></td>
                               <td data-cell="pickup"></td>
                               <td data-cell="dropoff"></td>
                               <td data-cell="status"><span class="status-badge"></span></td>
                             </tr>
                        -->
                    </tbody>
                </table>
            </div>
        </section>


        <!-- ===== ADMIN PROFILE ===== -->
        <section id="profile-section" class="admin-view" data-view-section="profile" aria-labelledby="profile-title" hidden>
            <div class="section-heading">
                <h2 id="profile-title">My Profile</h2>
                <button type="button" id="profile-refresh-btn" class="btn btn-outline" data-action="refresh-profile">Refresh</button>
            </div>

            <div class="profile-summary" id="admin-profile-summary">
                <img id="admin-profile-avatar-preview"
                     src="../uploads/default-avatar.png"
                     alt="Admin profile picture"
                     width="72"
                     height="72">
                <div class="profile-meta">
                    <p><strong id="admin-profile-display-name"><?php echo htmlspecialchars($adminName !== '' ? $adminName : 'Admin', ENT_QUOTES, 'UTF-8'); ?></strong></p>
                    <p id="admin-profile-role-badge">Role: Admin</p>
                    <p id="admin-profile-created-at">Member since: —</p>
                </div>
            </div>

            <form id="admin-profile-form" class="admin-form" data-form="admin-profile" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="admin-profile-username">Username</label>
                    <input type="text" id="admin-profile-username" name="username" maxlength="80" required>
                </div>

                <div class="form-group">
                    <label for="admin-profile-email">Email</label>
                    <input type="email" id="admin-profile-email" name="email" maxlength="150" required>
                </div>

                <div class="form-group">
                    <label for="admin-profile-phone">Phone</label>
                    <input type="tel" id="admin-profile-phone" name="phone" maxlength="20" required>
                </div>

                <div class="form-group">
                    <label for="admin-profile-avatar">Profile Photo</label>
                    <input type="file" id="admin-profile-avatar" name="profile" accept="image/png, image/jpeg, image/webp">
                </div>

                <div class="form-group">
                    <label for="admin-profile-current-password">Current Password <small>(required only if changing password)</small></label>
                    <input type="password" id="admin-profile-current-password" name="current_password" autocomplete="current-password">
                </div>

                <div class="form-group">
                    <label for="admin-profile-new-password">New Password <small>(leave blank to keep current)</small></label>
                    <input type="password" id="admin-profile-new-password" name="new_password" autocomplete="new-password">
                </div>

                <div class="form-actions">
                    <button type="submit" id="admin-profile-save-btn" class="btn btn-primary" data-action="save-profile">Save Changes</button>
                </div>
            </form>
        </section>

    </main>

    <!-- ===== FOOTER ===== -->
    <footer id="admin-footer" class="admin-footer">
        <p>RideFlow Dispatch Platform · Admin Console</p>
    </footer>

    <script src="../js/adminDashboardOverview.js"></script>
    <script src="../js/userList.js"></script>
    <script src="../js/driverList.js"></script>
    <script src="../js/rideList.js"></script>
    <script src="../js/adminProfile.js"></script>
</body>

</html>