<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/Filters/authFilter.php';
require_once __DIR__ . '/Filters/uploadFilter.php';
require_once __DIR__ . '/Controls/authControl.php';
require_once __DIR__ . '/Controls/adminDashboardControl.php';
require_once __DIR__ . '/Controls/passengerDashboardControl.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// Prefer PATH_INFO when calling index.php/api/... directly without .htaccess
if (!empty($_SERVER['PATH_INFO'])) {
    $path = trim((string)$_SERVER['PATH_INFO'], '/');
} else {
    $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

    // Strip subfolder prefix when deployed under /Basic-Webtech-Course-Project/
    $baseDir = '/Basic-Webtech-Course-Project';
    if ($baseDir !== '' && strpos($requestUri, $baseDir) === 0) {
        $requestUri = substr($requestUri, strlen($baseDir));
    }

    // Normalize path so /api/signup or /index.php/api/signup both resolve to "api/signup"
    $path = trim($requestUri, '/');
    if (strpos($path, 'index.php/') === 0) {
        $path = substr($path, strlen('index.php/'));
    } elseif ($path === 'index.php') {
        $path = '';
    }
}

// Parse JSON body for write requests (with fallback to $_POST if form-encoded)
$inputData = [];
if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
    $rawBody = file_get_contents('php://input');
    if ($rawBody !== '' && $rawBody !== false) {
        $decoded = json_decode($rawBody, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $inputData = $decoded;
        } elseif (!empty($_POST)) {
            $inputData = $_POST;
        } elseif (empty($_FILES)) {
            $inputData = null; // Malformed JSON -> AuthFilter returns 400
        }
    } elseif (!empty($_POST)) {
        $inputData = $_POST;
    }
}

$authFilter = new AuthFilter();
$auth = new Auth();
$upload = new UploadFilter();
$adminControl = new AdminDashboardControl();
$passengerControl=new PassengerDashboardControl();

$route = $method . ' /' . $path;

try {
    $output = match ($route) {
        'POST /api/signup'         => $authFilter->handleSignup($inputData, $auth),
        'POST /api/login'          => $authFilter->handleLogin($inputData, $auth),
        'POST /api/logout'         => $auth->logout(),
        'POST /api/upload/profile' => $upload->uploadProfilePicture($_FILES),
        'GET /api/auth/verify' => (function () use ($auth, $authFilter) {
            $roleParam = isset($_GET['role']) && $_GET['role'] !== '' && $_GET['role'] !== 'undefined'
                ? $_GET['role']
                : null;
            $sessionData = $auth->verifySession($roleParam);

            if (is_array($sessionData) && !empty($sessionData['success'])) {
                return $authFilter->sendResponse(200, $sessionData);
            }

            return $authFilter->sendResponse(401, [
                'success' => false,
                'message' => 'Session is not authenticated or role does not match.',
            ]);
        })(),
        'GET /api/admin/overview'  => (function () use ($adminControl, $authFilter) {
            $result = $adminControl->overview();
            $status = isset($result['status']) ? (int)$result['status'] : 200;
            unset($result['status']);
            return $authFilter->sendResponse($status, $result);
        })(),

        'GET /api/admin/users'     => (function () use ($adminControl, $authFilter) {
            $filters = [
                'search' => $_GET['search'] ?? '',
                'role'   => $_GET['role'] ?? 'all',
                'status' => $_GET['status'] ?? 'all',
            ];
            $result = $adminControl->users($filters);
            $status = isset($result['status']) ? (int)$result['status'] : 200;
            unset($result['status']);
            return $authFilter->sendResponse($status, $result);
        })(),

        'GET /api/admin/drivers'   => (function () use ($adminControl, $authFilter) {
            $result = $adminControl->getAlldrivers();
            $status = isset($result['status']) ? (int)$result['status'] : 200;
            unset($result['status']);
            return $authFilter->sendResponse($status, $result);
        })(),

        'GET /api/admin/rides'     => (function () use ($adminControl, $authFilter) {
            $status = isset($_GET['status']) ? (string)$_GET['status'] : null;
            $result = $adminControl->getAllTrips($status);
            $code = isset($result['status']) ? (int)$result['status'] : 200;
            unset($result['status']);
            return $authFilter->sendResponse($code, $result);
        })(),

        'GET /api/admin/profile'    => (function () use ($adminControl, $authFilter) {
            $result = $adminControl->getAdminProfile();
            $code = isset($result['status']) ? (int)$result['status'] : 200;
            unset($result['status']);
            return $authFilter->sendResponse($code, $result);
        })(),

        'POST /api/admin/profile'   => (function () use ($adminControl, $authFilter) {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (stripos($contentType, 'application/json') !== false) {
                $raw = file_get_contents('php://input');
                $payload = json_decode($raw, true);
                $input = is_array($payload) ? $payload : [];
            } else {
                $input = $_POST;
            }

            $result = $adminControl->updateAdminProfile($input, $_FILES ?? []);
            $code = isset($result['status']) ? (int)$result['status'] : 200;
            unset($result['status']);
            return $authFilter->sendResponse($code, $result);
        })(),

        'GET /api/passenger/profile' => (function () use ($passengerControl, $authFilter) {
            $result = $passengerControl->getPassengerProfile();
            $code = isset($result['status']) ? (int)$result['status'] : 200;
            unset($result['status']);
            return $authFilter->sendResponse($code, $result);
        })(),

        'POST /api/passenger/profile' => (function () use ($passengerControl, $authFilter) {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (stripos($contentType, 'application/json') !== false) {
                $raw = file_get_contents('php://input');
                $payload = json_decode($raw, true);
                $input = is_array($payload) ? $payload : [];
            } else {
                $input = $_POST;
            }

            $result = $passengerControl->updatePassengerProfile($input, $_FILES ?? []);
            $code = isset($result['status']) ? (int)$result['status'] : 200;
            unset($result['status']);
            return $authFilter->sendResponse($code, $result);
        })(),



        'POST /api/passenger/rides' => (function () use ($passengerControl, $authFilter) {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (stripos($contentType, 'application/json') !== false) {
                $raw = file_get_contents('php://input');
                $payload = json_decode($raw, true);
                $input = is_array($payload) ? $payload : [];
            } else {
                $input = $_POST;
            }

            $result = $passengerControl->requestRide($input);
            $code = isset($result['status']) ? (int)$result['status'] : 200;
            unset($result['status']);
            return $authFilter->sendResponse($code, $result);
        })(),

        'GET /api/passenger/rides/active' => (function () use ($passengerControl, $authFilter) {
            $result = $passengerControl->getActiveRide();
            $code = isset($result['status']) ? (int)$result['status'] : 200;
            unset($result['status']);
            return $authFilter->sendResponse($code, $result);
        })(),

        'POST /api/passenger/rides/cancel' => (function () use ($passengerControl, $authFilter) {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (stripos($contentType, 'application/json') !== false) {
                $raw = file_get_contents('php://input');
                $payload = json_decode($raw, true);
                $input = is_array($payload) ? $payload : [];
            } else {
                $input = $_POST;
            }

            $result = $passengerControl->cancelRide($input);
            $code = isset($result['status']) ? (int)$result['status'] : 200;
            unset($result['status']);
            return $authFilter->sendResponse($code, $result);
        })(),


        'GET /api/passenger/rides/offers' => (function () use ($passengerControl, $authFilter) {
            $tripId = isset($_GET['trip_id']) ? (int)$_GET['trip_id'] : 0;
            $result = $passengerControl->getRideOffers($tripId);
            $code = (int)($result['status'] ?? 200);
            unset($result['status']);
            return $authFilter->sendResponse($code, $result);
        })(),

        'POST /api/passenger/rides/offers/accept' => (function () use ($passengerControl, $authFilter) {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (stripos($contentType, 'application/json') !== false) {
                $raw = file_get_contents('php://input');
                $payload = json_decode($raw, true);
                $input = is_array($payload) ? $payload : [];
            } else {
                $input = $_POST;
            }

            $result = $passengerControl->acceptRideOffer($input);
            $code = (int)($result['status'] ?? 200);
            unset($result['status']);
            return $authFilter->sendResponse($code, $result);
        })(),

        default => $authFilter->sendResponse(404, [
            'success' => false,
            'message' => 'API endpoint not found: ' . $route,
        ]),
    };
} catch (Throwable $e) {
    error_log('Front controller error (' . $route . '): ' . $e->getMessage());
    $output = $authFilter->sendResponse(500, [
        'success' => false,
        'message' => 'Internal server error.',
    ]);
} finally {
    $auth->closeConnection();
}

echo $output;
