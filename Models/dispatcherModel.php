<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/userModel.php';

class DispatcherModel
{
    private $conn;
    private $table = 'dispatchers';
    private $database;

    public function __construct()
    {
        $this->database = new Database();
        $this->conn = $this->database->getConnection();
    }

    public function createDispatcher($data)
    {
        $userModel = new UserModel();
        $userData = $data;
        $userData['role'] = 'dispatcher';

        $userId = $userModel->createUser($userData);

        try {
            $sql = "INSERT INTO {$this->table} (user_id) VALUES (:user_id)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            $dispatcherId = (int)$this->conn->lastInsertId();

            $selectSql = "SELECT d.id, d.user_id, d.created_at,
                                 u.username, u.email, u.phone, u.role, u.is_active, u.profile
                          FROM {$this->table} d
                          INNER JOIN users u ON u.id = d.user_id
                          WHERE d.id = :id
                          LIMIT 1";

            $selectStmt = $this->conn->prepare($selectSql);
            $selectStmt->bindValue(':id', $dispatcherId, PDO::PARAM_INT);
            $selectStmt->execute();

            $row = $selectStmt->fetch(PDO::FETCH_ASSOC);
            // if($row){
            //     $row['success']=true;
            // }
            return $row ?: null;
        } catch (PDOException $e) {
            try {
                $userModel->deleteUser($userId);
            } catch (Exception $cleanupError) {
                error_log('DispatcherModel::createDispatcher cleanup failed for user_id ' . $userId . ': ' . $cleanupError->getMessage());
            }

            error_log('DispatcherModel::createDispatcher error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create dispatcher profile.', 0, $e);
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
            error_log('DispatcherModel::createProfileForUser error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create dispatcher profile.', 0, $e);
        }
    }

    public function findById($id)
    {
        try {
            $sql = "SELECT d.id, d.user_id, d.created_at,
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
            error_log('DispatcherModel::findById error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch dispatcher by ID.', 0, $e);
        }
    }

    public function findByUserId($userId)
    {
        try {
            $sql = "SELECT d.id, d.user_id, d.created_at,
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
            error_log('DispatcherModel::findByUserId error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch dispatcher by user ID.', 0, $e);
        }
    }

    public function getAllDispatchers()
    {
        try {
            $sql = "SELECT d.id, d.user_id, d.created_at,
                           u.username, u.email, u.phone, u.is_active
                    FROM {$this->table} d
                    INNER JOIN users u ON u.id = d.user_id
                    ORDER BY d.id DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('DispatcherModel::getAllDispatchers error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch dispatchers.', 0, $e);
        }
    }

    public function deleteDispatcher($id, $deleteUserAccount = false)
    {
        $id = (int)$id;

        try {
            $dispatcher = $this->findById($id);
            if ($dispatcher === null) {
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
                $userModel->deleteUser((int)$dispatcher['user_id']);
            }

            return true;
        } catch (PDOException $e) {
            error_log('DispatcherModel::deleteDispatcher error: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete dispatcher.', 0, $e);
        }
    }
   
    public function dispatcherCount()
    {
        try {
            $sql = "SELECT COUNT(*) AS total FROM {$this->table}";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return isset($row['total']) ? (int)$row['total'] : 0;
        } catch (PDOException $e) {
            error_log('DispatcherModel::dispatcherCount error: ' . $e->getMessage());
            throw new RuntimeException('Failed to count dispatchers.', 0, $e);
        }
    }

    public function closeConnection()
    {
        $this->database->closeConnection();
    }
}