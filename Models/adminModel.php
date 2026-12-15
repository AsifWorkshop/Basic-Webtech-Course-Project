<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/userModel.php';

class AdminModel
{
    private $conn;
    private $table = 'admins';
    private $database;

    public function __construct()
    {
        $this->database = new Database();
        $this->conn = $this->database->getConnection();
    }

    public function createAdmin($data)
    {
        $userModel = new UserModel();
        $userData = $data;
        $userData['role'] = 'admin';

        $userId = $userModel->createUser($userData);

        try {
            $sql = "INSERT INTO {$this->table} (user_id) VALUES (:user_id)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            return (int)$this->conn->lastInsertId();
        } catch (PDOException $e) {
            try {
                $userModel->deleteUser($userId);
            } catch (Exception $cleanupError) {
                error_log('AdminModel::createAdmin cleanup failed for user_id ' . $userId . ': ' . $cleanupError->getMessage());
            }

            error_log('AdminModel::createAdmin error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create admin profile.', 0, $e);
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
            error_log('AdminModel::createProfileForUser error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create admin profile.', 0, $e);
        }
    }

    public function findById($id)
    {
        try {
            $sql = "SELECT a.id, a.user_id, a.created_at,
                           u.username, u.email, u.phone, u.is_active
                    FROM {$this->table} a
                    INNER JOIN users u ON u.id = a.user_id
                    WHERE a.id = :id
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('AdminModel::findById error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch admin by ID.', 0, $e);
        }
    }

    public function findByUserId($userId)
    {
        try {
            $sql = "SELECT a.id, a.user_id, a.created_at,
                           u.username, u.email, u.phone, u.is_active
                    FROM {$this->table} a
                    INNER JOIN users u ON u.id = a.user_id
                    WHERE a.user_id = :user_id
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':user_id', (int)$userId, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('AdminModel::findByUserId error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch admin by user ID.', 0, $e);
        }
    }

    public function getAllAdmins()
    {
        try {
            $sql = "SELECT a.id, a.user_id, a.created_at,
                           u.username, u.email, u.phone, u.is_active
                    FROM {$this->table} a
                    INNER JOIN users u ON u.id = a.user_id
                    ORDER BY a.id DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('AdminModel::getAllAdmins error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch admins.', 0, $e);
        }
    }

    public function deleteAdmin($id, $deleteUserAccount = false)
    {
        $id = (int)$id;

        try {
            $admin = $this->findById($id);
            if ($admin === null) {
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
                $userModel->deleteUser((int)$admin['user_id']);
            }

            return true;
        } catch (PDOException $e) {
            error_log('AdminModel::deleteAdmin error: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete admin.', 0, $e);
        }
    }

    public function closeConnection()
    {
        $this->database->closeConnection();
    }
}