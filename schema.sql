-- ============================================================================
-- RideFlow Database Schema (Finalized for Phase 1)
-- Target: MySQL 8.0+, InnoDB, utf8mb4
-- Auth:   Pure PHP $_SESSION ($_SESSION['user_id'], $_SESSION['role'])
--
-- Architecture & Concurrency Rules:
--   1. users.id is the central identity. Role profile tables (admins,
--      dispatchers, drivers, passengers) reference users.id (1-to-1).
--   2. trips.passenger_id, trips.dispatched_by, trips.selected_driver_id,
--      and driver_offers.driver_id / dispatcher_id reference ROLE PROFILE ids.
--   3. trip_status_history.changed_by references users.id (NULL allowed for
--      automated system actions; any role including admin may change status).
--   4. No offer_round column on driver_offers; UNIQUE(trip_id, driver_id)
--      prevents duplicate invitations per trip.
--   5. Lock order for multi-row transactions: trips -> drivers -> driver_offers.
--   6. Cancelling a confirmed trip preserves the 'selected' offer for audit
--      history and returns the driver to 'available' via application logic.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS rideflow
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE rideflow;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS trip_status_history;
DROP TABLE IF EXISTS driver_offers;
DROP TABLE IF EXISTS trips;
DROP TABLE IF EXISTS drivers;
DROP TABLE IF EXISTS passengers;
DROP TABLE IF EXISTS dispatchers;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. users: central authentication and identity table
-- ----------------------------------------------------------------------------
CREATE TABLE users (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(80)     NOT NULL,
  email         VARCHAR(150)    NOT NULL,
  phone         VARCHAR(20)     NOT NULL,
  password_hash VARCHAR(255)    NOT NULL,
  role          ENUM('admin', 'dispatcher', 'driver', 'passenger') NOT NULL,
  is_active     BOOLEAN         NOT NULL DEFAULT TRUE,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_phone (phone),
  KEY idx_users_role_active (role, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. admins: admin role profile
-- ----------------------------------------------------------------------------
CREATE TABLE admins (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    BIGINT UNSIGNED NOT NULL,
  created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_user (user_id),
  CONSTRAINT fk_admins_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. dispatchers: dispatcher role profile
-- ----------------------------------------------------------------------------
CREATE TABLE dispatchers (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    BIGINT UNSIGNED NOT NULL,
  created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dispatchers_user (user_id),
  CONSTRAINT fk_dispatchers_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. passengers: passenger role profile
--    Completed ride count is queried from trips rather than cached here.
-- ----------------------------------------------------------------------------
CREATE TABLE passengers (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    BIGINT UNSIGNED NOT NULL,
  created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_passengers_user (user_id),
  CONSTRAINT fk_passengers_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. drivers: driver profile, approval, availability, and rating aggregates
--    Average rating = rating_sum / rating_count (display "Not rated" if 0).
--    Earnings are calculated from completed trips / payments.
-- ----------------------------------------------------------------------------
CREATE TABLE drivers (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id             BIGINT UNSIGNED NOT NULL,
  license_number      VARCHAR(100)    NOT NULL,
  vehicle_model       VARCHAR(100)    NOT NULL,
  vehicle_plate       VARCHAR(50)     NOT NULL,
  is_approved         BOOLEAN         NOT NULL DEFAULT FALSE,
  availability_status ENUM('offline', 'available', 'on_trip') NOT NULL DEFAULT 'offline',
  rating_sum          INT UNSIGNED    NOT NULL DEFAULT 0,
  rating_count        INT UNSIGNED    NOT NULL DEFAULT 0,
  created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_drivers_user (user_id),
  UNIQUE KEY uq_drivers_license (license_number),
  UNIQUE KEY uq_drivers_plate (vehicle_plate),
  KEY idx_drivers_dispatch (is_approved, availability_status),
  CONSTRAINT fk_drivers_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_drivers_rating
    CHECK (rating_sum <= 5 * rating_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. trips: passenger ride request, negotiation state, and trip lifecycle
-- ----------------------------------------------------------------------------
CREATE TABLE trips (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  passenger_id       BIGINT UNSIGNED NOT NULL,
  dispatched_by      BIGINT UNSIGNED NULL,
  selected_driver_id BIGINT UNSIGNED NULL,
  pickup_location    VARCHAR(255)    NOT NULL,
  dropoff_location   VARCHAR(255)    NOT NULL,
  passenger_fare     DECIMAL(10,2)   NOT NULL,
  final_fare         DECIMAL(10,2)   NULL,
  status             ENUM(
                       'requested',
                       'dispatching',
                       'awaiting_passenger_selection',
                       'confirmed',
                       'in_progress',
                       'completed',
                       'cancelled'
                     )               NOT NULL DEFAULT 'requested',
  driver_rating      TINYINT UNSIGNED NULL,
  created_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  started_at         DATETIME        NULL,
  completed_at       DATETIME        NULL,
  PRIMARY KEY (id),
  KEY idx_trips_status_created (status, created_at),
  KEY idx_trips_passenger_created (passenger_id, created_at),
  KEY idx_trips_driver_status (selected_driver_id, status),
  KEY idx_trips_dispatcher_status (dispatched_by, status),
  CONSTRAINT fk_trips_passenger
    FOREIGN KEY (passenger_id) REFERENCES passengers(id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_trips_dispatcher
    FOREIGN KEY (dispatched_by) REFERENCES dispatchers(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_trips_driver
    FOREIGN KEY (selected_driver_id) REFERENCES drivers(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT chk_trips_fares
    CHECK (passenger_fare > 0 AND (final_fare IS NULL OR final_fare > 0)),
  CONSTRAINT chk_trips_assigned
    CHECK (
      status NOT IN ('confirmed', 'in_progress', 'completed')
      OR (selected_driver_id IS NOT NULL AND final_fare IS NOT NULL)
    ),
  CONSTRAINT chk_trips_completed
    CHECK (status <> 'completed' OR completed_at IS NOT NULL),
  CONSTRAINT chk_trips_rating
    CHECK (
      driver_rating IS NULL
      OR (driver_rating BETWEEN 1 AND 5 AND status = 'completed')
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. driver_offers: dispatcher invitations and driver accept/reject/counter
--    driver_proposed_fare NULL => driver accepted passenger_fare as-is.
-- ----------------------------------------------------------------------------
CREATE TABLE driver_offers (
  id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  trip_id              BIGINT UNSIGNED NOT NULL,
  driver_id            BIGINT UNSIGNED NOT NULL,
  dispatcher_id        BIGINT UNSIGNED NOT NULL,
  driver_proposed_fare DECIMAL(10,2)   NULL,
  status               ENUM(
                         'pending',
                         'accepted',
                         'rejected',
                         'expired',
                         'selected',
                         'not_selected'
                       )               NOT NULL DEFAULT 'pending',
  sent_at              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  responded_at         DATETIME        NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_offers_trip_driver (trip_id, driver_id),
  KEY idx_offers_driver_status (driver_id, status, sent_at),
  KEY idx_offers_trip_status (trip_id, status),
  KEY idx_offers_dispatcher (dispatcher_id),
  CONSTRAINT fk_offers_trip
    FOREIGN KEY (trip_id) REFERENCES trips(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_offers_driver
    FOREIGN KEY (driver_id) REFERENCES drivers(id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_offers_dispatcher
    FOREIGN KEY (dispatcher_id) REFERENCES dispatchers(id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_offers_counter
    CHECK (driver_proposed_fare IS NULL OR driver_proposed_fare > 0),
  CONSTRAINT chk_offers_rejected_no_counter
    CHECK (status <> 'rejected' OR driver_proposed_fare IS NULL),
  CONSTRAINT chk_offers_resolved
    CHECK (status = 'pending' OR responded_at IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. trip_status_history: audit log of trip status transitions
--    changed_by references users.id (NULL for system/automated transitions).
-- ----------------------------------------------------------------------------
CREATE TABLE trip_status_history (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  trip_id    BIGINT UNSIGNED NOT NULL,
  changed_by BIGINT UNSIGNED NULL,
  old_status ENUM(
               'requested',
               'dispatching',
               'awaiting_passenger_selection',
               'confirmed',
               'in_progress',
               'completed',
               'cancelled'
             )               NULL,
  new_status ENUM(
               'requested',
               'dispatching',
               'awaiting_passenger_selection',
               'confirmed',
               'in_progress',
               'completed',
               'cancelled'
             )               NOT NULL,
  changed_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_history_trip_changed (trip_id, changed_at),
  KEY idx_history_changed_by (changed_by),
  CONSTRAINT fk_history_trip
    FOREIGN KEY (trip_id) REFERENCES trips(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_history_user
    FOREIGN KEY (changed_by) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. payments: simulated trip payment (at most one payment record per trip)
-- ----------------------------------------------------------------------------
CREATE TABLE payments (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  trip_id        BIGINT UNSIGNED NOT NULL,
  amount         DECIMAL(10,2)   NOT NULL,
  payment_method ENUM('cash', 'online') NOT NULL,
  payment_status ENUM('pending', 'paid', 'failed') NOT NULL DEFAULT 'pending',
  paid_at        DATETIME        NULL,
  created_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payments_trip (trip_id),
  CONSTRAINT fk_payments_trip
    FOREIGN KEY (trip_id) REFERENCES trips(id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_payments_amount
    CHECK (amount > 0),
  CONSTRAINT chk_payments_paid
    CHECK (payment_status <> 'paid' OR paid_at IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




ALTER TABLE `users`
ADD COLUMN `profile` VARCHAR(255) NULL DEFAULT NULL AFTER `role`;

ALTER TABLE `drivers`
ADD COLUMN `vehicle_type` VARCHAR(50) NOT NULL DEFAULT 'car' AFTER `vehicle_model`;