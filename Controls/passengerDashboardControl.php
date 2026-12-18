<?php

require_once __DIR__ . '/authControl.php';
require_once __DIR__ . '/../Models/passengerModel.php';
require_once __DIR__ . '/../Models/tripModel.php';
require_once __DIR__ . '/../Models/driverOfferModel.php';

class PassengerDashboardControl
{
    private $auth;
    private $passengerModel;
    private $tripModel;
    private $driverOfferModel;

    private $activeStatuses = [
        'requested',
        'dispatching',
        'awaiting_passenger',
        'accepted',
        'in_progress',
    ];

    private $cancellableStatuses = [
        'requested',
        'dispatching',
        'awaiting_passenger',
        'accepted',
    ];

    public function __construct()
    {
        $this->auth           = new Auth();
        $this->passengerModel = new PassengerModel();
        $this->tripModel      = new TripModel();
        $this->driverOfferModel=new DriverOfferModel();
    }

    public function getPassengerProfile()
    {
        $session = $this->auth->verifySession('passenger');

        if (!is_array($session) || empty($session['success'])) {
            return [
                'status'  => 403,
                'success' => false,
                'message' => 'Unauthorized. Passenger access required.',
            ];
        }

        $userId = (int)($session['user_id'] ?? ($_SESSION['user_id'] ?? 0));
        if ($userId <= 0) {
            return [
                'status'  => 401,
                'success' => false,
                'message' => 'Invalid session user.',
            ];
        }

        try {
            $profile = $this->passengerModel->passengerProfile($userId);
            if (!$profile) {
                return [
                    'status'  => 404,
                    'success' => false,
                    'message' => 'Passenger profile not found.',
                ];
            }

            return [
                'status'  => 200,
                'success' => true,
                'message' => 'Passenger profile loaded.',
                'profile' => $profile,
                'data'    => $profile,
            ];
        } catch (Throwable $e) {
            error_log('PassengerDashboardControl::getPassengerProfile error: ' . $e->getMessage());
            return [
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to load passenger profile.',
            ];
        }
    }

    public function updatePassengerProfile(array $input = [], array $files = [])
    {
        $session = $this->auth->verifySession('passenger');

        if (!is_array($session) || empty($session['success'])) {
            return [
                'status'  => 403,
                'success' => false,
                'message' => 'Unauthorized. Passenger access required.',
            ];
        }

        $userId = (int)($session['user_id'] ?? ($_SESSION['user_id'] ?? 0));
        if ($userId <= 0) {
            return [
                'status'  => 401,
                'success' => false,
                'message' => 'Invalid session user.',
            ];
        }

        $avatarFile = isset($files['profile']) && is_array($files['profile']) ? $files['profile'] : [];

        try {
            $updated = $this->passengerModel->updatePassengerProfile($userId, $input, $avatarFile);

            if (session_status() === PHP_SESSION_ACTIVE && !empty($updated['username'])) {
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
            error_log('PassengerDashboardControl::updatePassengerProfile error: ' . $e->getMessage());
            return [
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to update passenger profile.',
            ];
        }
    }

    public function requestRide(array $input = [])
    {
        $session = $this->auth->verifySession('passenger');

        if (!is_array($session) || empty($session['success'])) {
            return [
                'status'  => 403,
                'success' => false,
                'message' => 'Unauthorized. Passenger access required.',
            ];
        }

        $userId = (int)($session['user_id'] ?? ($_SESSION['user_id'] ?? 0));
        if ($userId <= 0) {
            return [
                'status'  => 401,
                'success' => false,
                'message' => 'Invalid session user.',
            ];
        }

        $pickup  = isset($input['pickup_location']) ? trim((string)$input['pickup_location']) : '';
        $dropoff = isset($input['dropoff_location']) ? trim((string)$input['dropoff_location']) : '';
        $fare    = isset($input['passenger_fare']) ? (float)$input['passenger_fare'] : 0.0;

        if ($pickup === '' || $dropoff === '' || $fare <= 0) {
            return [
                'status'  => 400,
                'success' => false,
                'message' => 'Pickup location, dropoff location, and offered fare are required.',
            ];
        }

        try {
            $passengerId = $this->resolvePassengerId($userId);

            if ($this->findActiveTripForPassenger($passengerId) !== null) {
                return [
                    'status'  => 409,
                    'success' => false,
                    'message' => 'You already have an active ride request.',
                ];
            }

            $tripId = $this->tripModel->createTrip([
                'passenger_id'     => $passengerId,
                'pickup_location'  => $pickup,
                'dropoff_location' => $dropoff,
                'passenger_fare'   => $fare,
                'status'           => 'requested',
            ]);

            $trip = $this->tripModel->findById($tripId);

            return [
                'status'  => 201,
                'success' => true,
                'message' => 'Ride request submitted.',
                'trip'    => $trip,
                'data'    => $trip,
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status'  => 400,
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } catch (RuntimeException $e) {
            return [
                'status'  => 404,
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } catch (Throwable $e) {
            error_log('PassengerDashboardControl::requestRide error: ' . $e->getMessage());
            return [
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to submit ride request.',
            ];
        }
    }

    public function getActiveRide()
    {
        $session = $this->auth->verifySession('passenger');

        if (!is_array($session) || empty($session['success'])) {
            return [
                'status'  => 403,
                'success' => false,
                'message' => 'Unauthorized. Passenger access required.',
            ];
        }

        $userId = (int)($session['user_id'] ?? ($_SESSION['user_id'] ?? 0));
        if ($userId <= 0) {
            return [
                'status'  => 401,
                'success' => false,
                'message' => 'Invalid session user.',
            ];
        }

        try {
            $passengerId = $this->resolvePassengerId($userId);
            $trip = $this->findActiveTripForPassenger($passengerId);

            return [
                'status'  => 200,
                'success' => true,
                'message' => $trip ? 'Active ride loaded.' : 'No active ride request.',
                'trip'    => $trip,
                'data'    => $trip,
            ];
        } catch (RuntimeException $e) {
            return [
                'status'  => 404,
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } catch (Throwable $e) {
            error_log('PassengerDashboardControl::getActiveRide error: ' . $e->getMessage());
            return [
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to load active ride.',
            ];
        }
    }

    public function cancelRide(array $input = [])
    {
        $session = $this->auth->verifySession('passenger');

        if (!is_array($session) || empty($session['success'])) {
            return [
                'status'  => 403,
                'success' => false,
                'message' => 'Unauthorized. Passenger access required.',
            ];
        }

        $userId = (int)($session['user_id'] ?? ($_SESSION['user_id'] ?? 0));
        $tripId = (int)($input['trip_id'] ?? 0);

        if ($userId <= 0) {
            return [
                'status'  => 401,
                'success' => false,
                'message' => 'Invalid session user.',
            ];
        }

        if ($tripId <= 0) {
            return [
                'status'  => 400,
                'success' => false,
                'message' => 'Invalid trip ID.',
            ];
        }

        try {
            $passengerId = $this->resolvePassengerId($userId);
            $trip = $this->tripModel->findById($tripId);

            if (!$trip || (int)$trip['passenger_id'] !== $passengerId) {
                return [
                    'status'  => 404,
                    'success' => false,
                    'message' => 'Trip not found for this passenger.',
                ];
            }

            if (!in_array(strtolower((string)$trip['status']), $this->cancellableStatuses, true)) {
                return [
                    'status'  => 400,
                    'success' => false,
                    'message' => 'Ride cannot be cancelled in its current state.',
                ];
            }

            if (!$this->tripModel->updateStatus($tripId, 'cancelled')) {
                return [
                    'status'  => 500,
                    'success' => false,
                    'message' => 'Failed to cancel ride.',
                ];
            }

            $updated = $this->tripModel->findById($tripId);

            return [
                'status'  => 200,
                'success' => true,
                'message' => 'Ride cancelled.',
                'trip'    => $updated,
                'data'    => $updated,
            ];
        } catch (RuntimeException $e) {
            return [
                'status'  => 404,
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } catch (Throwable $e) {
            error_log('PassengerDashboardControl::cancelRide error: ' . $e->getMessage());
            return [
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to cancel ride.',
            ];
        }
    }

    private function resolvePassengerId(int $userId): int
    {
        $profile = $this->passengerModel->passengerProfile($userId);
        if (is_array($profile) && !empty($profile['passenger_id'])) {
            return (int)$profile['passenger_id'];
        }
        if (is_array($profile) && !empty($profile['id']) && isset($profile['user_id']) && (int)$profile['user_id'] === $userId) {
            // Only use if your passengerProfile() returns passengers.id as id; otherwise expose a small getter on PassengerModel.
        }

        throw new RuntimeException('Passenger record not found.');
    }

    private function findActiveTripForPassenger(int $passengerId): ?array
    {
        $trips = $this->tripModel->getByPassengerId($passengerId);

        foreach ($trips as $trip) {
            $status = strtolower((string)($trip['status'] ?? ''));
            if (in_array($status, $this->activeStatuses, true)) {
                return $trip;
            }
        }

        return null;
    }


    public function getRideOffers(int $tripId = 0)
    {
        $session = $this->auth->verifySession('passenger');
        if (!is_array($session) || empty($session['success'])) {
            return ['status' => 403, 'success' => false, 'message' => 'Unauthorized. Passenger access required.'];
        }

        $userId = (int)($session['user_id'] ?? ($_SESSION['user_id'] ?? 0));
        if ($userId <= 0) {
            return ['status' => 401, 'success' => false, 'message' => 'Invalid session user.'];
        }

        try {
            $passengerId = $this->resolvePassengerId($userId);

            if ($tripId <= 0) {
                $activeTrip = $this->findActiveTripForPassenger($passengerId);
                $tripId = $activeTrip ? (int)$activeTrip['id'] : 0;
            }

            if ($tripId <= 0) {
                return ['status' => 200, 'success' => true, 'offers' => [], 'data' => []];
            }

            $trip = $this->tripModel->findById($tripId);
            if (!$trip || (int)$trip['passenger_id'] !== $passengerId) {
                return ['status' => 404, 'success' => false, 'message' => 'Trip not found for this passenger.'];
            }

            $offers = $this->driverOfferModel->getOffersWithDriverDetailsByTripId($tripId);

            return [
                'status'  => 200,
                'success' => true,
                'offers'  => $offers,
                'data'    => $offers,
            ];
        } catch (Throwable $e) {
            error_log('PassengerDashboardControl::getRideOffers error: ' . $e->getMessage());
            return ['status' => 500, 'success' => false, 'message' => 'Failed to load driver offers.'];
        }
    }

    public function acceptRideOffer(array $input = [])
    {
        $session = $this->auth->verifySession('passenger');
        if (!is_array($session) || empty($session['success'])) {
            return ['status' => 403, 'success' => false, 'message' => 'Unauthorized. Passenger access required.'];
        }

        $userId  = (int)($session['user_id'] ?? ($_SESSION['user_id'] ?? 0));
        $tripId  = (int)($input['trip_id'] ?? 0);
        $offerId = (int)($input['offer_id'] ?? 0);

        if ($userId <= 0) {
            return ['status' => 401, 'success' => false, 'message' => 'Invalid session user.'];
        }
        if ($tripId <= 0 || $offerId <= 0) {
            return ['status' => 400, 'success' => false, 'message' => 'Trip ID and offer ID are required.'];
        }

        try {
            $passengerId = $this->resolvePassengerId($userId);
            $trip = $this->tripModel->findById($tripId);

            if (!$trip || (int)$trip['passenger_id'] !== $passengerId) {
                return ['status' => 404, 'success' => false, 'message' => 'Trip not found for this passenger.'];
            }

            $offer = $this->driverOfferModel->findById($offerId);
            if (!$offer || (int)$offer['trip_id'] !== $tripId) {
                return ['status' => 404, 'success' => false, 'message' => 'Offer not found for this trip.'];
            }

            if (strtolower((string)$offer['status']) !== 'pending') {
                return ['status' => 400, 'success' => false, 'message' => 'Only pending offers can be accepted.'];
            }

            $this->driverOfferModel->respondToOffer($offerId, 'accepted');
            $this->driverOfferModel->expirePendingOffersForTrip($tripId, $offerId);

            $tripUpdate = [
                'selected_driver_id' => (int)$offer['driver_id'],
                'status'             => 'accepted',
            ];
            if ($offer['driver_proposed_fare'] !== null && $offer['driver_proposed_fare'] !== '') {
                $tripUpdate['final_fare'] = (float)$offer['driver_proposed_fare'];
            }

            $this->tripModel->updateTrip($tripId, $tripUpdate);

            $updatedTrip   = $this->tripModel->findById($tripId);
            $updatedOffers = $this->driverOfferModel->getOffersWithDriverDetailsByTripId($tripId);

            return [
                'status'  => 200,
                'success' => true,
                'message' => 'Driver offer accepted.',
                'trip'    => $updatedTrip,
                'offers'  => $updatedOffers,
                'data'    => ['trip' => $updatedTrip, 'offers' => $updatedOffers],
            ];
        } catch (Throwable $e) {
            error_log('PassengerDashboardControl::acceptRideOffer error: ' . $e->getMessage());
            return ['status' => 500, 'success' => false, 'message' => 'Failed to accept driver offer.'];
        }
    }

    public function closeConnection()
    {
        $this->tripModel->closeConnection();
        $this->passengerModel->closeConnection();
        $this->auth->closeConnection();
    }
}