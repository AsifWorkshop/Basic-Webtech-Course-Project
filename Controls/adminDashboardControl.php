<?php

require_once __DIR__ . '/authControl.php';
require_once __DIR__ . '/../Models/userModel.php';
require_once __DIR__ . '/../Models/driverModel.php';
require_once __DIR__ . '/../Models/dispatcherModel.php';
require_once __DIR__ . '/../Models/passengerModel.php';
require_once __DIR__ . '/../Models/tripStatusHistoryModel.php';
require_once __DIR__ . '/../Models/adminModel.php';

class AdminDashboardControl
{
    private $auth;
    private $userModel;
    private $driverModel;
    private $dispatcherModel;
    private $passengerModel;
    private $tripHistoryModel;
    private $adminModel;


    public function __construct()
    {
        $this->auth             = new Auth();
        $this->userModel        = new UserModel();
        $this->driverModel      = new DriverModel();
        $this->dispatcherModel  = new DispatcherModel();
        $this->passengerModel   = new PassengerModel();
        $this->tripHistoryModel = new TripStatusHistoryModel();
        $this->adminModel=new AdminModel();
    }

    public function overview()
    {
        $session = $this->auth->verifySession('admin');

        if (!is_array($session) || empty($session['success'])) {
            return [
                'status'  => 403,
                'success' => false,
                'message' => 'Unauthorized. Admin access required.',
            ];
        }

        try {
            $data = [
                'total_users'     => $this->userModel->totalUserCount(),
                'active_accounts' => $this->userModel->activeAccountCount(),
                'drivers'         => $this->driverModel->driverCount(),
                'dispatchers'     => $this->dispatcherModel->dispatcherCount(),
                'passengers'      => $this->passengerModel->passengerCount(),
                'total_rides'     => $this->tripHistoryModel->completedTripCount(),
            ];

            return [
                'status'  => 200,
                'success' => true,
                'message' => 'Admin overview fetched successfully.',
                'data'    => $data,
                'overview'=> $data,
            ];
        } catch (Throwable $e) {
            error_log('AdminDashboardControl::overview error: ' . $e->getMessage());
            return [
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to load admin overview.',
            ];
        }
    }
    
    public function users($filters = [])
    {
        $session = $this->auth->verifySession('admin');

        if (!is_array($session) || empty($session['success'])) {
            return [
                'status'  => 403,
                'success' => false,
                'message' => 'Unauthorized. Admin access required.',
            ];
        }

        try {
            $users = $this->userModel->getAllUsers($filters);

            return [
                'status'  => 200,
                'success' => true,
                'message' => 'Users fetched successfully.',
                'users'   => $users,
                'data'    => $users,
            ];
        } catch (Throwable $e) {
            error_log('AdminDashboardControl::users error: ' . $e->getMessage());
            return [
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to load users.',
            ];
        }
    }
    
    public function getAlldrivers()
    {
        $session = $this->auth->verifySession('admin');

        if (!is_array($session) || empty($session['success'])) {
            return [
                'status'  => 403,
                'success' => false,
                'message' => 'Unauthorized. Admin access required.',
            ];
        }

        try {
            $drivers = $this->driverModel->getAllDrivers();

            return [
                'status'  => 200,
                'success' => true,
                'message' => 'Drivers fetched successfully.',
                'drivers' => $drivers,
                'data'    => $drivers,
            ];
        } catch (Throwable $e) {
            error_log('AdminDashboardControl::getAlldrivers error: ' . $e->getMessage());
            return [
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to load drivers.',
            ];
        }
    }

    public function getAllTrips($status = null)
    {
        $session = $this->auth->verifySession('admin');

        if (!is_array($session) || empty($session['success'])) {
            return [
                'status'  => 403,
                'success' => false,
                'message' => 'Unauthorized. Admin access required.',
            ];
        }

        try {
            $trips = $this->tripHistoryModel->getAllTrips($status);

            return [
                'status'  => 200,
                'success' => true,
                'message' => 'Trips fetched successfully.',
                'rides'   => $trips,
                'trips'   => $trips,
                'data'    => $trips,
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status'  => 400,
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } catch (Throwable $e) {
            error_log('AdminDashboardControl::getAllTrips error: ' . $e->getMessage());
            return [
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to load rides and dispatches.',
            ];
        }
    }


    public function getAdminProfile()
    {
        $session = $this->auth->verifySession('admin');

        if (!is_array($session) || empty($session['success'])) {
            return [
                'status'  => 403,
                'success' => false,
                'message' => 'Unauthorized. Admin access required.',
            ];
        }

        $userId = (int)($session['user_id'] ?? ($_SESSION['user_id'] ?? 0));

        try {
            $profile = $this->adminModel->adminProfile($userId);
            if (!$profile) {
                return [
                    'status'  => 404,
                    'success' => false,
                    'message' => 'Admin profile not found.',
                ];
            }

            return [
                'status'  => 200,
                'success' => true,
                'message' => 'Admin profile loaded.',
                'profile' => $profile,
                'data'    => $profile,
            ];
        } catch (Throwable $e) {
            error_log('AdminDashboardControl::getAdminProfile error: ' . $e->getMessage());
            return [
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to load admin profile.',
            ];
        }
    }

    public function updateAdminProfile(array $input = [], array $files = [])
    {
        $session = $this->auth->verifySession('admin');

        if (!is_array($session) || empty($session['success'])) {
            return [
                'status'  => 403,
                'success' => false,
                'message' => 'Unauthorized. Admin access required.',
            ];
        }

        $userId = (int)($session['user_id'] ?? ($_SESSION['user_id'] ?? 0));
        $avatarFile = isset($files['profile']) && is_array($files['profile']) ? $files['profile'] : [];

        try {
            $updated = $this->adminModel->updateAdminProfile($userId, $input, $avatarFile);

            if (!empty($updated['username'])) {
                $_SESSION['username'] = $updated['username'];
            }

            return [
                'status'  => 200,
                'success' => true,
                'message' => 'Profile updated successfully.',
                'profile' => $updated,
                'data'    => $updated,
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status'  => 400,
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } catch (Throwable $e) {
            error_log('AdminDashboardControl::updateAdminProfile error: ' . $e->getMessage());
            return [
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to update admin profile.',
            ];
        }
    }

    public function closeConnection()
    {
        $this->tripHistoryModel->closeConnection();
        $this->passengerModel->closeConnection();
        $this->dispatcherModel->closeConnection();
        $this->driverModel->closeConnection();
        $this->userModel->closeConnection();
        $this->auth->closeConnection();
        $this->adminModel->closeConnection();
    }
}