<?php

require_once __DIR__ . '/../config/database.php';

class TripModel
{
    private $conn;
    private $table = 'trips';
    private $database;

    private $allowedStatuses = [
        'requested',
        'dispatching',
        'awaiting_passenger',
        'accepted',
        'in_progress',
        'completed',
        'cancelled',
    ];

    public function __construct()
    {
        $this->database = new Database();
        $this->conn = $this->database->getConnection();
    }

    public function createTrip($data)
    {
        $passengerId    = isset($data['passenger_id']) ? (int)$data['passenger_id'] : 0;
        $pickupLocation = isset($data['pickup_location']) ? trim((string)$data['pickup_location']) : '';
        $dropoffLocation= isset($data['dropoff_location']) ? trim((string)$data['dropoff_location']) : '';
        $passengerFare  = isset($data['passenger_fare']) ? (float)$data['passenger_fare'] : -1;

        $dispatchedBy     = (isset($data['dispatched_by']) && $data['dispatched_by'] !== '' && $data['dispatched_by'] !== null) ? (int)$data['dispatched_by'] : null;
        $selectedDriverId = (isset($data['selected_driver_id']) && $data['selected_driver_id'] !== '' && $data['selected_driver_id'] !== null) ? (int)$data['selected_driver_id'] : null;
        $finalFare        = (isset($data['final_fare']) && $data['final_fare'] !== '' && $data['final_fare'] !== null) ? (float)$data['final_fare'] : null;
        $status           = isset($data['status']) ? strtolower(trim((string)$data['status'])) : 'requested';

        if ($passengerId <= 0 || $pickupLocation === '' || $dropoffLocation === '' || $passengerFare < 0) {
            throw new InvalidArgumentException('Invalid or missing required trip fields.');
        }

        if (!in_array($status, $this->allowedStatuses, true)) {
            throw new InvalidArgumentException('Invalid trip status.');
        }

        if ($finalFare !== null && $finalFare < 0) {
            throw new InvalidArgumentException('Final fare cannot be negative.');
        }

        try {
            $sql = "INSERT INTO {$this->table}
                        (passenger_id, dispatched_by, selected_driver_id, pickup_location, dropoff_location,
                         passenger_fare, final_fare, status)
                    VALUES
                        (:passenger_id, :dispatched_by, :selected_driver_id, :pickup_location, :dropoff_location,
                         :passenger_fare, :final_fare, :status)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':passenger_id', $passengerId, PDO::PARAM_INT);

            if ($dispatchedBy === null || $dispatchedBy <= 0) {
                $stmt->bindValue(':dispatched_by', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':dispatched_by', $dispatchedBy, PDO::PARAM_INT);
            }

            if ($selectedDriverId === null || $selectedDriverId <= 0) {
                $stmt->bindValue(':selected_driver_id', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':selected_driver_id', $selectedDriverId, PDO::PARAM_INT);
            }

            $stmt->bindValue(':pickup_location', $pickupLocation, PDO::PARAM_STR);
            $stmt->bindValue(':dropoff_location', $dropoffLocation, PDO::PARAM_STR);
            $stmt->bindValue(':passenger_fare', number_format($passengerFare, 2, '.', ''), PDO::PARAM_STR);

            if ($finalFare === null) {
                $stmt->bindValue(':final_fare', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':final_fare', number_format($finalFare, 2, '.', ''), PDO::PARAM_STR);
            }

            $stmt->bindValue(':status', $status, PDO::PARAM_STR);
            $stmt->execute();

            return (int)$this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log('TripModel::createTrip error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create trip.', 0, $e);
        }
    }

    public function findById($id)
    {
        try {
            $sql = "SELECT id, passenger_id, dispatched_by, selected_driver_id,
                           pickup_location, dropoff_location, passenger_fare, final_fare,
                           status, driver_rating, created_at, updated_at, started_at, completed_at
                    FROM {$this->table}
                    WHERE id = :id
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('TripModel::findById error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch trip by ID.', 0, $e);
        }
    }

    public function getByPassengerId($passengerId)
    {
        try {
            $sql = "SELECT id, passenger_id, dispatched_by, selected_driver_id,
                           pickup_location, dropoff_location, passenger_fare, final_fare,
                           status, driver_rating, created_at, updated_at, started_at, completed_at
                    FROM {$this->table}
                    WHERE passenger_id = :passenger_id
                    ORDER BY created_at DESC, id DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':passenger_id', (int)$passengerId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('TripModel::getByPassengerId error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch trips for passenger.', 0, $e);
        }
    }

    public function getByDriverId($driverId)
    {
        try {
            $sql = "SELECT id, passenger_id, dispatched_by, selected_driver_id,
                           pickup_location, dropoff_location, passenger_fare, final_fare,
                           status, driver_rating, created_at, updated_at, started_at, completed_at
                    FROM {$this->table}
                    WHERE selected_driver_id = :driver_id
                    ORDER BY created_at DESC, id DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':driver_id', (int)$driverId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('TripModel::getByDriverId error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch trips for driver.', 0, $e);
        }
    }

    public function getByStatus($status)
    {
        $status = strtolower(trim((string)$status));
        if (!in_array($status, $this->allowedStatuses, true)) {
            throw new InvalidArgumentException('Invalid trip status.');
        }

        try {
            $sql = "SELECT id, passenger_id, dispatched_by, selected_driver_id,
                           pickup_location, dropoff_location, passenger_fare, final_fare,
                           status, driver_rating, created_at, updated_at, started_at, completed_at
                    FROM {$this->table}
                    WHERE status = :status
                    ORDER BY created_at ASC, id ASC";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':status', $status, PDO::PARAM_STR);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('TripModel::getByStatus error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch trips by status.', 0, $e);
        }
    }

    public function updateTrip($id, $data)
    {
        $id = (int)$id;
        if ($id <= 0 || !is_array($data) || empty($data)) {
            return false;
        }

        $setClauses = [];
        $params = [];

        if (array_key_exists('dispatched_by', $data)) {
            $dispatcherId = ($data['dispatched_by'] !== '' && $data['dispatched_by'] !== null) ? (int)$data['dispatched_by'] : null;
            $setClauses[] = "dispatched_by = :dispatched_by";
            if ($dispatcherId === null || $dispatcherId <= 0) {
                $params[':dispatched_by'] = [null, PDO::PARAM_NULL];
            } else {
                $params[':dispatched_by'] = [$dispatcherId, PDO::PARAM_INT];
            }
        }

        if (array_key_exists('selected_driver_id', $data)) {
            $driverId = ($data['selected_driver_id'] !== '' && $data['selected_driver_id'] !== null) ? (int)$data['selected_driver_id'] : null;
            $setClauses[] = "selected_driver_id = :selected_driver_id";
            if ($driverId === null || $driverId <= 0) {
                $params[':selected_driver_id'] = [null, PDO::PARAM_NULL];
            } else {
                $params[':selected_driver_id'] = [$driverId, PDO::PARAM_INT];
            }
        }

        if (array_key_exists('pickup_location', $data)) {
            $pickup = trim((string)$data['pickup_location']);
            if ($pickup === '') {
                throw new InvalidArgumentException('Pickup location cannot be empty.');
            }
            $setClauses[] = "pickup_location = :pickup_location";
            $params[':pickup_location'] = [$pickup, PDO::PARAM_STR];
        }

        if (array_key_exists('dropoff_location', $data)) {
            $dropoff = trim((string)$data['dropoff_location']);
            if ($dropoff === '') {
                throw new InvalidArgumentException('Dropoff location cannot be empty.');
            }
            $setClauses[] = "dropoff_location = :dropoff_location";
            $params[':dropoff_location'] = [$dropoff, PDO::PARAM_STR];
        }

        if (array_key_exists('passenger_fare', $data)) {
            $fare = (float)$data['passenger_fare'];
            if ($fare < 0) {
                throw new InvalidArgumentException('Passenger fare cannot be negative.');
            }
            $setClauses[] = "passenger_fare = :passenger_fare";
            $params[':passenger_fare'] = [number_format($fare, 2, '.', ''), PDO::PARAM_STR];
        }

        if (array_key_exists('final_fare', $data)) {
            if ($data['final_fare'] === '' || $data['final_fare'] === null) {
                $setClauses[] = "final_fare = :final_fare";
                $params[':final_fare'] = [null, PDO::PARAM_NULL];
            } else {
                $finalFare = (float)$data['final_fare'];
                if ($finalFare < 0) {
                    throw new InvalidArgumentException('Final fare cannot be negative.');
                }
                $setClauses[] = "final_fare = :final_fare";
                $params[':final_fare'] = [number_format($finalFare, 2, '.', ''), PDO::PARAM_STR];
            }
        }

        if (array_key_exists('status', $data)) {
            $status = strtolower(trim((string)$data['status']));
            if (!in_array($status, $this->allowedStatuses, true)) {
                throw new InvalidArgumentException('Invalid trip status.');
            }
            $setClauses[] = "status = :status";
            $params[':status'] = [$status, PDO::PARAM_STR];
        }

        if (array_key_exists('driver_rating', $data)) {
            if ($data['driver_rating'] === '' || $data['driver_rating'] === null) {
                $setClauses[] = "driver_rating = :driver_rating";
                $params[':driver_rating'] = [null, PDO::PARAM_NULL];
            } else {
                $rating = (int)$data['driver_rating'];
                if ($rating < 1 || $rating > 5) {
                    throw new InvalidArgumentException('Driver rating must be between 1 and 5.');
                }
                $setClauses[] = "driver_rating = :driver_rating";
                $params[':driver_rating'] = [$rating, PDO::PARAM_INT];
            }
        }

        if (array_key_exists('started_at', $data)) {
            $startedAt = trim((string)$data['started_at']);
            $setClauses[] = "started_at = :started_at";
            $params[':started_at'] = ($startedAt === '') ? [null, PDO::PARAM_NULL] : [$startedAt, PDO::PARAM_STR];
        }

        if (array_key_exists('completed_at', $data)) {
            $completedAt = trim((string)$data['completed_at']);
            $setClauses[] = "completed_at = :completed_at";
            $params[':completed_at'] = ($completedAt === '') ? [null, PDO::PARAM_NULL] : [$completedAt, PDO::PARAM_STR];
        }

        if (empty($setClauses)) {
            return false;
        }

        try {
            if ($this->findById($id) === null) {
                return false;
            }

            $sql = "UPDATE {$this->table} SET " . implode(', ', $setClauses) . " WHERE id = :id";
            $stmt = $this->conn->prepare($sql);

            foreach ($params as $placeholder => $pair) {
                $stmt->bindValue($placeholder, $pair[0], $pair[1]);
            }
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            return true;
        } catch (PDOException $e) {
            error_log('TripModel::updateTrip error: ' . $e->getMessage());
            throw new RuntimeException('Failed to update trip.', 0, $e);
        }
    }

    public function updateStatus($id, $status)
    {
        $status = strtolower(trim((string)$status));
        $updateData = ['status' => $status];

        if ($status === 'in_progress') {
            $updateData['started_at'] = date('Y-m-d H:i:s');
        } elseif ($status === 'completed') {
            $updateData['completed_at'] = date('Y-m-d H:i:s');
        }

        return $this->updateTrip($id, $updateData);
    }

    public function deleteTrip($id)
    {
        try {
            $sql = "DELETE FROM {$this->table} WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('TripModel::deleteTrip error: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete trip.', 0, $e);
        }
    }

    public function closeConnection()
    {
        $this->database->closeConnection();
    }
}