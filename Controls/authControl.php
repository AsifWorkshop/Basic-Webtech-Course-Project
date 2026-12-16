<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../Models/userModel.php';
require_once __DIR__ . '/../Models/passengerModel.php';
require_once __DIR__ . '/../Models/driverModel.php';
require_once __DIR__ . '/../Models/dispatcherModel.php';
require_once __DIR__ . '/../Models/adminModel.php';

class Auth
{
    private $conn;
    private $database;
    private $userModel;

    public function __construct()
    {
        $this->database = new Database();
        $this->conn = $this->database->getConnection();
        $this->userModel = new UserModel();
    }

    private function ensureSessionStarted()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public function login($identifier, $password)
    {
        $identifier = trim((string)$identifier);
        $password = (string)$password;

        if ($identifier === '' || $password === '') {
            throw new InvalidArgumentException('Login identifier and password are required.');
        }

        try {
            $user = $this->userModel->findByLogin($identifier);

            if (!$user || !password_verify($password, $user['password_hash'])) {
                return false;
            }

            if ((int)$user['is_active'] !== 1) {
                throw new RuntimeException('Your account is inactive. Please contact support.');
            }

            $this->ensureSessionStarted();
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['role']    = (string)$user['role'];

            return [
                'success' => true,
                'user_id'  => (int)$user['id'],
                'username' => $user['username'],
                'email'    => $user['email'],
                'phone'    => $user['phone'],
                'role'     => (string)$user['role'],
            ];
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Exception $e) {
            error_log('Auth::login error: ' . $e->getMessage());
            throw new RuntimeException('Login failed due to a system error.', 0, $e);
        }
    }

    public function logout()
    {
        $this->ensureSessionStarted();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        return true;
    }

    public function signup($role, $data)
    {
        if (!is_array($data)) {
            throw new InvalidArgumentException('Signup data must be an array.');
        }

        $role = strtolower(trim((string)$role));
        $allowedRoles = ['passenger', 'driver', 'dispatcher', 'admin'];

        if (!in_array($role, $allowedRoles, true)) {
            throw new InvalidArgumentException('Invalid role specified for signup.');
        }

        $data['role'] = $role;

        try {
            if ($role === 'passenger') {
                $passengerModel = new PassengerModel();
                $profileId = $passengerModel->createPassenger($data);
                $passengerModel->closeConnection();
                if ($profileId) {
                    $profileId["success"] = true;
                }
                return $profileId;
            }

            if ($role === 'driver') {
                $driverModel = new DriverModel();
                $profileId = $driverModel->createDriver($data);
                $driverModel->closeConnection();
                if ($profileId) {
                    $profileId["success"] = true;
                }
                return $profileId;
            }

            if ($role === 'dispatcher') {
                $dispatcherModel = new DispatcherModel();
                $profileId = $dispatcherModel->createDispatcher($data);
                $dispatcherModel->closeConnection();
                if ($profileId) {
                    $profileId["success"] = true;
                }
                return $profileId;
            }

            $adminModel = new AdminModel();
            $profileId = $adminModel->createAdmin($data);
            $adminModel->closeConnection();

            if ($profileId) {
                $profileId["success"] = true;
            }
            return $profileId;
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Exception $e) {
            error_log('Auth::signup error: ' . $e->getMessage());
            throw new RuntimeException('Signup failed.', 0, $e);
        }
    }

    public function verifySession($requiredRoles = null)
    {
        $this->ensureSessionStarted();

        if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
            return false;
        }

        $sessionUserId = (int)$_SESSION['user_id'];
        $sessionRole = (string)$_SESSION['role'];

        if ($sessionUserId <= 0) {
            return false;
        }

        try {
            $user = $this->userModel->findById($sessionUserId);

            if (!$user || (int)$user['is_active'] !== 1 || (string)$user['role'] !== $sessionRole) {
                $this->logout();
                return false;
            }

            if ($requiredRoles !== null) {
                $allowed = is_array($requiredRoles) ? $requiredRoles : [$requiredRoles];
                $allowed = array_map(function ($r) {
                    return strtolower(trim((string)$r));
                }, $allowed);

                if (!in_array(strtolower($sessionRole), $allowed, true)) {
                    return false;
                }
            }

            return [
                'success' => true,
                'user_id'  => (int)$user['id'],
                'username' => $user['username'],
                'email'    => $user['email'],
                'phone'    => $user['phone'],
                'role'     => (string)$user['role'],
            ];
        } catch (Exception $e) {
            error_log('Auth::verifySession error: ' . $e->getMessage());
            return false;
        }
    }

    public function closeConnection()
    {
        $this->userModel->closeConnection();
        $this->database->closeConnection();
    }
}
