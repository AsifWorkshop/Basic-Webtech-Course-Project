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

            $selectSql = "SELECT a.*, u.username, u.email, u.phone, u.role, u.is_active, u.profile, u.created_at AS user_created_at
                          FROM {$this->table} a
                          INNER JOIN users u ON u.id = a.user_id
                          WHERE a.user_id = :user_id
                          LIMIT 1";
            $selectStmt = $this->conn->prepare($selectSql);
            $selectStmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $selectStmt->execute();
            $row = $selectStmt->fetch(PDO::FETCH_ASSOC);

            return $row ?: null;
            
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


    public function adminProfile($userId)
    {
        $userId = (int)$userId;
        if ($userId <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        try {
            $sql = "SELECT a.id AS admin_id,
                           a.user_id,
                           a.created_at AS admin_created_at,
                           u.username,
                           u.email,
                           u.phone,
                           u.role,
                           u.is_active,
                           u.profile,
                           u.created_at
                    FROM {$this->table} a
                    INNER JOIN users u ON u.id = a.user_id
                    WHERE a.user_id = :user_id
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('AdminModel::adminProfile error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch admin profile.', 0, $e);
        }
    }

    public function updateAdminProfile($userId, array $data, array $file = [])
    {
        $userId   = (int)$userId;
        $username = isset($data['username']) ? trim((string)$data['username']) : '';
        $email    = isset($data['email']) ? trim((string)$data['email']) : '';
        $phone    = isset($data['phone']) ? trim((string)$data['phone']) : '';
        $currentPassword = isset($data['current_password']) ? (string)$data['current_password'] : '';
        $newPassword     = isset($data['new_password']) ? (string)$data['new_password'] : '';

        if ($userId <= 0 || $username === '' || $email === '' || $phone === '') {
            throw new InvalidArgumentException('Username, email, and phone are required.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Please enter a valid email address.');
        }

        try {
            $fetchSql = "SELECT id, password_hash, profile FROM users WHERE id = :id LIMIT 1";
            $fetchStmt = $this->conn->prepare($fetchSql);
            $fetchStmt->bindValue(':id', $userId, PDO::PARAM_INT);
            $fetchStmt->execute();
            $currentUser = $fetchStmt->fetch(PDO::FETCH_ASSOC);

            if (!$currentUser) {
                throw new RuntimeException('Admin user account not found.');
            }

            // Ensure username, email, and phone are not taken by another account
            $dupSql = "SELECT id FROM users
                       WHERE id <> :id
                         AND (username = :username OR email = :email OR phone = :phone)
                       LIMIT 1";
            $dupStmt = $this->conn->prepare($dupSql);
            $dupStmt->bindValue(':id', $userId, PDO::PARAM_INT);
            $dupStmt->bindValue(':username', $username, PDO::PARAM_STR);
            $dupStmt->bindValue(':email', $email, PDO::PARAM_STR);
            $dupStmt->bindValue(':phone', $phone, PDO::PARAM_STR);
            $dupStmt->execute();

            if ($dupStmt->fetch()) {
                throw new InvalidArgumentException('Username, email, or phone is already in use by another account.');
            }

            // Optional password change
            $passwordSqlPart = '';
            $newHash = null;
            if ($newPassword !== '') {
                if (strlen($newPassword) < 6) {
                    throw new InvalidArgumentException('New password must be at least 6 characters.');
                }
                if ($currentPassword === '' || !password_verify($currentPassword, (string)$currentUser['password_hash'])) {
                    throw new InvalidArgumentException('Current password is incorrect.');
                }
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $passwordSqlPart = ', password_hash = :password_hash';
            }

            // Optional profile image upload into /uploads/
            $profileSqlPart = '';
            $uploadedFilename = null;
            if (!empty($file) && isset($file['error']) && (int)$file['error'] !== UPLOAD_ERR_NO_FILE) {
                if ((int)$file['error'] !== UPLOAD_ERR_OK) {
                    throw new InvalidArgumentException('Profile image upload failed.');
                }

                $tmpPath = (string)$file['tmp_name'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($tmpPath);

                $allowedMimes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                ];

                if (!isset($allowedMimes[$mime])) {
                    throw new InvalidArgumentException('Only JPG, PNG, and WEBP images are allowed.');
                }

                $uploadDir = __DIR__ . '/../uploads';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }

                $uploadedFilename = 'admin_' . $userId . '_' . time() . '.' . $allowedMimes[$mime];
                $destination = $uploadDir . '/' . $uploadedFilename;

                if (!move_uploaded_file($tmpPath, $destination)) {
                    throw new RuntimeException('Failed to save uploaded profile image.');
                }

                $profileSqlPart = ', profile = :profile';
            }

            $updateSql = "UPDATE users
                          SET username = :username,
                              email = :email,
                              phone = :phone{$passwordSqlPart}{$profileSqlPart}
                          WHERE id = :id";

            $updateStmt = $this->conn->prepare($updateSql);
            $updateStmt->bindValue(':username', $username, PDO::PARAM_STR);
            $updateStmt->bindValue(':email', $email, PDO::PARAM_STR);
            $updateStmt->bindValue(':phone', $phone, PDO::PARAM_STR);
            $updateStmt->bindValue(':id', $userId, PDO::PARAM_INT);

            if ($newHash !== null) {
                $updateStmt->bindValue(':password_hash', $newHash, PDO::PARAM_STR);
            }
            if ($uploadedFilename !== null) {
                $updateStmt->bindValue(':profile', $uploadedFilename, PDO::PARAM_STR);
            }

            $updateStmt->execute();

            return $this->adminProfile($userId);
        } catch (PDOException $e) {
            error_log('AdminModel::updateAdminProfile error: ' . $e->getMessage());
            throw new RuntimeException('Failed to update admin profile.', 0, $e);
        }
    }

    public function closeConnection()
    {
        $this->database->closeConnection();
    }
}