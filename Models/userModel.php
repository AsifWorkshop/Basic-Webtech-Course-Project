<?php

require_once __DIR__ . '/../config/database.php';

class UserModel
{
    private $conn;
    private $table = 'users';
    private $database;

    public function __construct()
    {   
        $this->database=new Database();
        $this->conn = $this->database->getConnection();
    }

    public function createUser($data)
    {
        $username = isset($data['username']) ? trim((string)$data['username']) : '';
        $email    = isset($data['email']) ? trim((string)$data['email']) : '';
        $phone    = isset($data['phone']) ? trim((string)$data['phone']) : '';
        $role     = isset($data['role']) ? trim((string)$data['role']) : '';
        $isActive = isset($data['is_active']) ? (int)(bool)$data['is_active'] : 1;
        $profile  = isset($data['profile']) ? trim((string)$data['profile']) : '';

        $allowedRoles = ['admin', 'dispatcher', 'driver', 'passenger'];
        if ($username === '' || $email === '' || $phone === '' || !in_array($role, $allowedRoles, true)) {
            throw new InvalidArgumentException('Invalid or missing required user fields.');
        }

        if (!empty($data['password_hash'])) {
            $passwordHash = (string)$data['password_hash'];
        } elseif (!empty($data['password'])) {
            $passwordHash = password_hash((string)$data['password'], PASSWORD_DEFAULT);
        } else {
            throw new InvalidArgumentException('Password is required to create a user.');
        }

        $profileValue = ($profile !== '') ? $profile : null;
        try {
            $sql = "INSERT INTO {$this->table}
                        (username, email, phone, password_hash, role, is_active,profile)
                    VALUES
                        (:username, :email, :phone, :password_hash, :role, :is_active,:profile)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':username', $username, PDO::PARAM_STR);
            $stmt->bindValue(':email', $email, PDO::PARAM_STR);
            $stmt->bindValue(':phone', $phone, PDO::PARAM_STR);
            $stmt->bindValue(':password_hash', $passwordHash, PDO::PARAM_STR);
            $stmt->bindValue(':role', $role, PDO::PARAM_STR);
            $stmt->bindValue(':is_active', $isActive, PDO::PARAM_INT);

            if ($profileValue === null) {
                $stmt->bindValue(':profile', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':profile', $profileValue, PDO::PARAM_STR);
            }
            
            $stmt->execute();

            return (int)$this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log('UserModel::createUser error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create user.', 0, $e);
        }
    }


    public function findById($id, $includePasswordHash = false)
    {
        $columns = $includePasswordHash
            ? "id, username, email, phone, password_hash, role, is_active, created_at, updated_at"
            : "id, username, email, phone, role, is_active, created_at, updated_at";

        try {
            $sql = "SELECT {$columns} FROM {$this->table} WHERE id = :id LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('UserModel::findById error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch user by ID.', 0, $e);
        }
    }


    public function findByLogin($identifier)
    {
        try {
            $value = trim((string)$identifier);
            $sql = "SELECT id, username, email, phone, password_hash, role, is_active, created_at, updated_at
                    FROM {$this->table}
                    WHERE username = :username OR email = :email OR phone = :phone
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':username', $value, PDO::PARAM_STR);
            $stmt->bindValue(':email', $value, PDO::PARAM_STR);
            $stmt->bindValue(':phone', $value, PDO::PARAM_STR);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('UserModel::findByLogin error: ' . $e->getMessage());
            throw new RuntimeException('Failed to lookup user by login identifier.', 0, $e);
        }
    }

    public function updateUser($id, $data)
    {
        $id = (int)$id;
        if ($id <= 0 || !is_array($data) || empty($data)) {
            return false;
        }

        $setClauses = [];
        $params = [];

        if (array_key_exists('username', $data)) {
            $username = trim((string)$data['username']);
            if ($username === '') {
                throw new InvalidArgumentException('Username cannot be empty.');
            }
            $setClauses[] = "username = :username";
            $params[':username'] = [$username, PDO::PARAM_STR];
        }

        if (array_key_exists('email', $data)) {
            $email = trim((string)$data['email']);
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Invalid email address.');
            }
            $setClauses[] = "email = :email";
            $params[':email'] = [$email, PDO::PARAM_STR];
        }

        if (array_key_exists('phone', $data)) {
            $phone = trim((string)$data['phone']);
            if ($phone === '') {
                throw new InvalidArgumentException('Phone cannot be empty.');
            }
            $setClauses[] = "phone = :phone";
            $params[':phone'] = [$phone, PDO::PARAM_STR];
        }

        if (array_key_exists('password', $data) && (string)$data['password'] !== '') {
            $setClauses[] = "password_hash = :password_hash";
            $params[':password_hash'] = [password_hash((string)$data['password'], PASSWORD_DEFAULT), PDO::PARAM_STR];
        } elseif (array_key_exists('password_hash', $data) && (string)$data['password_hash'] !== '') {
            $setClauses[] = "password_hash = :password_hash";
            $params[':password_hash'] = [(string)$data['password_hash'], PDO::PARAM_STR];
        }

        if (array_key_exists('role', $data)) {
            $role = trim((string)$data['role']);
            $allowedRoles = ['admin', 'dispatcher', 'driver', 'passenger'];
            if (!in_array($role, $allowedRoles, true)) {
                throw new InvalidArgumentException('Invalid role value.');
            }
            $setClauses[] = "role = :role";
            $params[':role'] = [$role, PDO::PARAM_STR];
        }

        if (array_key_exists('is_active', $data)) {
            $setClauses[] = "is_active = :is_active";
            $params[':is_active'] = [(int)(bool)$data['is_active'], PDO::PARAM_INT];
        }

        if (empty($setClauses)) {
            return false;
        }

        try {
            $sql = "UPDATE {$this->table} SET " . implode(', ', $setClauses) . " WHERE id = :id";
            $stmt = $this->conn->prepare($sql);

            foreach ($params as $placeholder => $pair) {
                $stmt->bindValue($placeholder, $pair[0], $pair[1]);
            }
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount() > 0 || $this->findById($id) !== null;
        } catch (PDOException $e) {
            error_log('UserModel::updateUser error: ' . $e->getMessage());
            throw new RuntimeException('Failed to update user.', 0, $e);
        }
    }

    
    public function setActiveStatus($id, $isActive)
    {
        return $this->updateUser($id, ['is_active' => (int)(bool)$isActive]);
    }

    
    public function deleteUser($id)
    {
        try {
            $sql = "DELETE FROM {$this->table} WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('UserModel::deleteUser error: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete user.', 0, $e);
        }
    }


    public function totalUserCount()
    {
        try {
            $sql = "SELECT COUNT(*) AS total FROM {$this->table}";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return isset($row['total']) ? (int)$row['total'] : 0;
        } catch (PDOException $e) {
            error_log('UserModel::totalUserCount error: ' . $e->getMessage());
            throw new RuntimeException('Failed to count total users.', 0, $e);
        }
    }

    public function activeAccountCount()
    {
        try {
            $sql = "SELECT COUNT(*) AS total FROM {$this->table} WHERE is_active = :is_active";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':is_active', 1, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return isset($row['total']) ? (int)$row['total'] : 0;
        } catch (PDOException $e) {
            error_log('UserModel::activeAccountCount error: ' . $e->getMessage());
            throw new RuntimeException('Failed to count active accounts.', 0, $e);
        }
    }

    public function getAllUsers($filters = [])
    {
        $filters = is_array($filters) ? $filters : [];
        $search  = isset($filters['search']) ? trim((string)$filters['search']) : '';
        $role    = isset($filters['role']) ? strtolower(trim((string)$filters['role'])) : '';
        $status  = isset($filters['status']) ? strtolower(trim((string)$filters['status'])) : '';

        $allowedRoles = ['admin', 'dispatcher', 'driver', 'passenger'];
        $whereClauses = [];
        $params = [];

        if ($search !== '') {
            $whereClauses[] = "(username LIKE :search OR email LIKE :search OR phone LIKE :search)";
            $params[':search'] = ['%' . $search . '%', PDO::PARAM_STR];
        }

        if ($role !== '' && $role !== 'all' && in_array($role, $allowedRoles, true)) {
            $whereClauses[] = "role = :role";
            $params[':role'] = [$role, PDO::PARAM_STR];
        }

        if ($status === 'active' || $status === '1') {
            $whereClauses[] = "is_active = 1";
        } elseif ($status === 'inactive' || $status === '0') {
            $whereClauses[] = "is_active = 0";
        }

        try {
            $sql = "SELECT id, profile, username, email, phone, role, is_active, created_at, updated_at
                    FROM {$this->table}";

            if (!empty($whereClauses)) {
                $sql .= " WHERE " . implode(' AND ', $whereClauses);
            }

            $sql .= " ORDER BY id DESC";

            $stmt = $this->conn->prepare($sql);
            foreach ($params as $placeholder => $pair) {
                $stmt->bindValue($placeholder, $pair[0], $pair[1]);
            }
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('UserModel::getAllUsers error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch users list.', 0, $e);
        }
    }

    public function closeConnection(){
        $this->database->closeConnection();
    }
}
