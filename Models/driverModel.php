<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/userModel.php';

class DriverModel
{
    private $conn;
    private $table = 'drivers';
    private $database;

    public function __construct()
    {
        $this->database = new Database();
        $this->conn = $this->database->getConnection();
    }

    public function createDriver($data)
    {
        $licenseNumber = isset($data['license_number']) ? trim((string)$data['license_number']) : '';
        $vehicleType   = isset($data['vehicle_type']) ? strtolower(trim((string)$data['vehicle_type'])) : '';
        $vehicleModel  = isset($data['vehicle_model']) ? trim((string)$data['vehicle_model']) : '';
        $vehiclePlate  = isset($data['vehicle_plate']) ? trim((string)$data['vehicle_plate']) : '';
        $isApproved    = isset($data['is_approved']) ? (int)(bool)$data['is_approved'] : 0;
        $availability  = isset($data['availability_status']) ? trim((string)$data['availability_status']) : 'offline';

        $allowedAvailability = ['offline', 'available', 'on_trip'];
        if (
            $licenseNumber === '' ||
            $vehicleType === '' ||
            $vehicleModel === '' ||
            $vehiclePlate === '' ||
            !in_array($availability, $allowedAvailability, true)
        ) {
            throw new InvalidArgumentException('Invalid or missing required driver fields.');
        }

        $userModel = new UserModel();
        $userData = $data;
        $userData['role'] = 'driver';

        $userId = $userModel->createUser($userData);

        try {
            $sql = "INSERT INTO {$this->table}
                        (user_id, license_number, vehicle_type, vehicle_model, vehicle_plate, is_approved, availability_status, rating_sum, rating_count)
                    VALUES
                        (:user_id, :license_number, :vehicle_type, :vehicle_model, :vehicle_plate, :is_approved, :availability_status, 0, 0)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':license_number', $licenseNumber, PDO::PARAM_STR);
            $stmt->bindValue(':vehicle_type', $vehicleType, PDO::PARAM_STR);
            $stmt->bindValue(':vehicle_model', $vehicleModel, PDO::PARAM_STR);
            $stmt->bindValue(':vehicle_plate', $vehiclePlate, PDO::PARAM_STR);
            $stmt->bindValue(':is_approved', $isApproved, PDO::PARAM_INT);
            $stmt->bindValue(':availability_status', $availability, PDO::PARAM_STR);
            $stmt->execute();

            $driverId = (int)$this->conn->lastInsertId();

            $selectSql = "SELECT d.id, d.user_id, d.license_number, d.vehicle_type, d.vehicle_model, d.vehicle_plate,
                                 d.is_approved, d.availability_status, d.rating_sum, d.rating_count,
                                 d.created_at, d.updated_at,
                                 u.username, u.email, u.phone, u.role, u.is_active, u.profile
                          FROM {$this->table} d
                          INNER JOIN users u ON u.id = d.user_id
                          WHERE d.id = :id
                          LIMIT 1";

            $selectStmt = $this->conn->prepare($selectSql);
            $selectStmt->bindValue(':id', $driverId, PDO::PARAM_INT);
            $selectStmt->execute();

            $row = $selectStmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            // Roll back the created user row if profile creation fails
            try {
                $userModel->deleteUser($userId);
            } catch (Exception $cleanupError) {
                error_log('DriverModel::createDriver cleanup failed for user_id ' . $userId . ': ' . $cleanupError->getMessage());
            }

            error_log('DriverModel::createDriver error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create driver profile.', 0, $e);
        }
    }

    public function createProfileForUser($userId, $data)
    {
        $userId        = (int)$userId;
        $licenseNumber = isset($data['license_number']) ? trim((string)$data['license_number']) : '';
        $vehicleType   = isset($data['vehicle_type']) ? strtolower(trim((string)$data['vehicle_type'])) : '';
        $vehicleModel  = isset($data['vehicle_model']) ? trim((string)$data['vehicle_model']) : '';
        $vehiclePlate  = isset($data['vehicle_plate']) ? trim((string)$data['vehicle_plate']) : '';
        $isApproved    = isset($data['is_approved']) ? (int)(bool)$data['is_approved'] : 0;
        $availability  = isset($data['availability_status']) ? trim((string)$data['availability_status']) : 'offline';

        $allowedAvailability = ['offline', 'available', 'on_trip'];
        if (
            $userId <= 0 ||
            $licenseNumber === '' ||
            $vehicleType === '' ||
            $vehicleModel === '' ||
            $vehiclePlate === '' ||
            !in_array($availability, $allowedAvailability, true)
        ) {
            throw new InvalidArgumentException('Invalid or missing required driver profile fields.');
        }

        try {
            $sql = "INSERT INTO {$this->table}
                        (user_id, license_number, vehicle_type, vehicle_model, vehicle_plate, is_approved, availability_status, rating_sum, rating_count)
                    VALUES
                        (:user_id, :license_number, :vehicle_type, :vehicle_model, :vehicle_plate, :is_approved, :availability_status, 0, 0)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':license_number', $licenseNumber, PDO::PARAM_STR);
            $stmt->bindValue(':vehicle_type', $vehicleType, PDO::PARAM_STR);
            $stmt->bindValue(':vehicle_model', $vehicleModel, PDO::PARAM_STR);
            $stmt->bindValue(':vehicle_plate', $vehiclePlate, PDO::PARAM_STR);
            $stmt->bindValue(':is_approved', $isApproved, PDO::PARAM_INT);
            $stmt->bindValue(':availability_status', $availability, PDO::PARAM_STR);
            $stmt->execute();

            return (int)$this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log('DriverModel::createProfileForUser error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create driver profile.', 0, $e);
        }
    }

    

    public function findById($id)
    {
        try {
            $sql = "SELECT d.id, d.user_id, d.license_number, d.vehicle_model, d.vehicle_plate,
                           d.is_approved, d.availability_status, d.rating_sum, d.rating_count,
                           d.created_at, d.updated_at,
                           u.username, u.email, u.phone, u.is_active
                    FROM {$this->table} d
                    INNER JOIN users u ON u.id = d.user_id
                    WHERE d.id = :id
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('DriverModel::findById error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch driver by ID.', 0, $e);
        }
    }

    public function findByUserId($userId)
    {
        try {
            $sql = "SELECT d.id, d.user_id, d.license_number, d.vehicle_model, d.vehicle_plate,
                           d.is_approved, d.availability_status, d.rating_sum, d.rating_count,
                           d.created_at, d.updated_at,
                           u.username, u.email, u.phone, u.is_active
                    FROM {$this->table} d
                    INNER JOIN users u ON u.id = d.user_id
                    WHERE d.user_id = :user_id
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':user_id', (int)$userId, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('DriverModel::findByUserId error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch driver by user ID.', 0, $e);
        }
    }


    public function getAvailableDrivers()
    {
        try {
            $sql = "SELECT d.id, d.user_id, d.license_number, d.vehicle_model, d.vehicle_plate,
                           d.is_approved, d.availability_status, d.rating_sum, d.rating_count,
                           u.username, u.phone
                    FROM {$this->table} d
                    INNER JOIN users u ON u.id = d.user_id
                    WHERE d.is_approved = 1
                      AND d.availability_status = 'available'
                      AND u.is_active = 1
                    ORDER BY d.id ASC";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('DriverModel::getAvailableDrivers error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch available drivers.', 0, $e);
        }
    }

    public function updateDriver($id, $data)
    {
        $id = (int)$id;
        if ($id <= 0 || !is_array($data) || empty($data)) {
            return false;
        }

        $setClauses = [];
        $params = [];

        if (array_key_exists('license_number', $data)) {
            $licenseNumber = trim((string)$data['license_number']);
            if ($licenseNumber === '') {
                throw new InvalidArgumentException('License number cannot be empty.');
            }
            $setClauses[] = "license_number = :license_number";
            $params[':license_number'] = [$licenseNumber, PDO::PARAM_STR];
        }

        if (array_key_exists('vehicle_model', $data)) {
            $vehicleModel = trim((string)$data['vehicle_model']);
            if ($vehicleModel === '') {
                throw new InvalidArgumentException('Vehicle model cannot be empty.');
            }
            $setClauses[] = "vehicle_model = :vehicle_model";
            $params[':vehicle_model'] = [$vehicleModel, PDO::PARAM_STR];
        }

        if (array_key_exists('vehicle_plate', $data)) {
            $vehiclePlate = trim((string)$data['vehicle_plate']);
            if ($vehiclePlate === '') {
                throw new InvalidArgumentException('Vehicle plate cannot be empty.');
            }
            $setClauses[] = "vehicle_plate = :vehicle_plate";
            $params[':vehicle_plate'] = [$vehiclePlate, PDO::PARAM_STR];
        }

        if (array_key_exists('is_approved', $data)) {
            $setClauses[] = "is_approved = :is_approved";
            $params[':is_approved'] = [(int)(bool)$data['is_approved'], PDO::PARAM_INT];
        }

        if (array_key_exists('availability_status', $data)) {
            $availability = trim((string)$data['availability_status']);
            $allowedAvailability = ['offline', 'available', 'on_trip'];
            if (!in_array($availability, $allowedAvailability, true)) {
                throw new InvalidArgumentException('Invalid availability status.');
            }
            $setClauses[] = "availability_status = :availability_status";
            $params[':availability_status'] = [$availability, PDO::PARAM_STR];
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
            error_log('DriverModel::updateDriver error: ' . $e->getMessage());
            throw new RuntimeException('Failed to update driver.', 0, $e);
        }
    }

    public function setApprovalStatus($id, $isApproved)
    {
        return $this->updateDriver($id, ['is_approved' => (int)(bool)$isApproved]);
    }

    public function setAvailabilityStatus($id, $status)
    {
        return $this->updateDriver($id, ['availability_status' => $status]);
    }


    public function addRating($id, $rating)
    {
        $id = (int)$id;
        $rating = (int)$rating;

        if ($id <= 0 || $rating < 1 || $rating > 5) {
            throw new InvalidArgumentException('Rating must be between 1 and 5.');
        }

        try {
            $sql = "UPDATE {$this->table}
                    SET rating_sum = rating_sum + :rating,
                        rating_count = rating_count + 1
                    WHERE id = :id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':rating', $rating, PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('DriverModel::addRating error: ' . $e->getMessage());
            throw new RuntimeException('Failed to add driver rating.', 0, $e);
        }
    }

    
    public function deleteDriver($id, $deleteUserAccount = false)
    {
        $id = (int)$id;

        try {
            $driver = $this->findById($id);
            if ($driver === null) {
                return false;
            }

            $sql = "DELETE FROM {$this->table} WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() <= 0) {
                return false;
            }

            if ($deleteUserAccount) {
                $userModel = new UserModel();
                $userModel->deleteUser((int)$driver['user_id']);
            }

            return true;
        } catch (PDOException $e) {
            error_log('DriverModel::deleteDriver error: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete driver.', 0, $e);
        }
    }
    
    public function driverCount()
    {
        try {
            $sql = "SELECT COUNT(*) AS total FROM {$this->table}";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return isset($row['total']) ? (int)$row['total'] : 0;
        } catch (PDOException $e) {
            error_log('DriverModel::driverCount error: ' . $e->getMessage());
            throw new RuntimeException('Failed to count drivers.', 0, $e);
        }
    }

    public function getAllDrivers()
    {
        try {
            $sql = "SELECT
                        d.*,
                        u.username AS driver_name,
                        u.email,
                        u.phone
                    FROM drivers d
                    LEFT JOIN users u ON u.id = d.user_id
                    ORDER BY d.id DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('DriverModel::getAllDrivers PDOException: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch drivers list.', 0, $e);
        }
    }

    public function closeConnection()
    {
        $this->database->closeConnection();
    }
}