<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/userModel.php';

class PassengerModel
{
    private $conn;
    private $table = 'passengers';
    private $database;

    public function __construct()
    {
        $this->database = new Database();
        $this->conn = $this->database->getConnection();
    }

    public function createPassenger($data)
    {
        $userModel = new UserModel();
        $userData = $data;
        $userData['role'] = 'passenger';

        $userId = $userModel->createUser($userData);

        try {
            $sql = "INSERT INTO {$this->table} (user_id) VALUES (:user_id)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            $passengerId = (int)$this->conn->lastInsertId();

            $selectSql = "SELECT p.id, p.user_id, p.created_at,
                                 u.username, u.email, u.phone, u.role, u.is_active, u.profile
                          FROM {$this->table} p
                          INNER JOIN users u ON u.id = p.user_id
                          WHERE p.id = :id
                          LIMIT 1";

            $selectStmt = $this->conn->prepare($selectSql);
            $selectStmt->bindValue(':id', $passengerId, PDO::PARAM_INT);
            $selectStmt->execute();

            $row = $selectStmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            try {
                $userModel->deleteUser($userId);
            } catch (Exception $cleanupError) {
                error_log('PassengerModel::createPassenger cleanup failed for user_id ' . $userId . ': ' . $cleanupError->getMessage());
            }

            error_log('PassengerModel::createPassenger error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create passenger profile.', 0, $e);
        }
    }

    public function createProfileForUser($userId)
    {
        $userId = (int)$userId;
        if ($userId <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        try {
            $sql = "INSERT INTO {$this->table} (user_id) VALUES (:user_id)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            return (int)$this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log('PassengerModel::createProfileForUser error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create passenger profile.', 0, $e);
        }
    }

    public function findById($id)
    {
        try {
            $sql = "SELECT p.id, p.user_id, p.created_at,
                           u.username, u.email, u.phone, u.is_active
                    FROM {$this->table} p
                    INNER JOIN users u ON u.id = p.user_id
                    WHERE p.id = :id
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('PassengerModel::findById error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch passenger by ID.', 0, $e);
        }
    }

    public function findByUserId($userId)
    {
        try {
            $sql = "SELECT p.id, p.user_id, p.created_at,
                           u.username, u.email, u.phone, u.is_active
                    FROM {$this->table} p
                    INNER JOIN users u ON u.id = p.user_id
                    WHERE p.user_id = :user_id
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':user_id', (int)$userId, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('PassengerModel::findByUserId error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch passenger by user ID.', 0, $e);
        }
    }

    public function getAllPassengers()
    {
        try {
            $sql = "SELECT p.id, p.user_id, p.created_at,
                           u.username, u.email, u.phone, u.is_active
                    FROM {$this->table} p
                    INNER JOIN users u ON u.id = p.user_id
                    ORDER BY p.id DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('PassengerModel::getAllPassengers error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch passengers.', 0, $e);
        }
    }

    public function deletePassenger($id, $deleteUserAccount = false)
    {
        $id = (int)$id;

        try {
            $passenger = $this->findById($id);
            if ($passenger === null) {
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
                $userModel->deleteUser((int)$passenger['user_id']);
            }

            return true;
        } catch (PDOException $e) {
            error_log('PassengerModel::deletePassenger error: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete passenger.', 0, $e);
        }
    }

    public function passengerCount()
    {
        try {
            $sql = "SELECT COUNT(*) AS total FROM {$this->table}";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return isset($row['total']) ? (int)$row['total'] : 0;
        } catch (PDOException $e) {
            error_log('PassengerModel::passengerCount error: ' . $e->getMessage());
            throw new RuntimeException('Failed to count passengers.', 0, $e);
        }
    }


    public function closeConnection()
    {
        $this->database->closeConnection();
    }
}