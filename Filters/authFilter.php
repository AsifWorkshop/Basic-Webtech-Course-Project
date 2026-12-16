<?php

class AuthFilter
{
    public function sendResponse($statusCode, $payload)
    {
        http_response_code((int)$statusCode);
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        return json_encode($payload);
    }

    public function handleSignup($data, $auth)
    {
        if (!is_array($data)) {
            return $this->sendResponse(400, [
                'success' => false,
                'message' => 'Invalid JSON payload.',
            ]);
        }

        $role     = isset($data['role']) ? strtolower(trim((string)$data['role'])) : 'passenger';
        $username = isset($data['username']) ? trim((string)$data['username']) : '';
        $email    = isset($data['email']) ? strtolower(trim((string)$data['email'])) : '';
        $phone    = isset($data['phone']) ? trim((string)$data['phone']) : '';
        $password = isset($data['password']) ? (string)$data['password'] : '';
        $profile  = isset($data['profile']) ? trim((string)$data['profile']) : '';

        $errors = [];

        // Role: only allowed lowercase role strings
        if (!preg_match('/^(passenger|driver|dispatcher|admin)$/', $role)) {
            $errors[] = 'Invalid user role selected.';
        }

        // Username: 3-20 chars, letters, numbers, underscores, or dots (no leading/trailing dot/underscore)
        if (!preg_match('/^(?=.{3,20}$)[A-Za-z0-9]+([._-][A-Za-z0-9]+)*$/', $username)) {
            $errors[] = 'Username must be 3-20 characters using letters, numbers, dots, hyphens, or underscores.';
        }

        // Email: standard string format check
        if (!preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $email)) {
            $errors[] = 'A valid email address is required.';
        }

        // Phone: optional '+' followed by 7-15 digits (allows spaces/hyphens inside if needed)
        if (!preg_match('/^\+?[0-9][0-9\s\-]{6,18}[0-9]$/', $phone)) {
            $errors[] = 'A valid phone number is required.';
        }

        // Password: at least 8 chars, at least 1 letter and 1 number
        if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,128}$/', $password)) {
            $errors[] = 'Password must be at least 8 characters and include at least one letter and one number.';
        }

        // Profile path: optional relative path under uploads/ with safe filename characters
        if ($profile !== '') {
            $profile = ltrim(str_replace('\\', '/', $profile), '/');
            if (!preg_match('/^uploads\/[A-Za-z0-9._\/-]+\.(jpg|jpeg|png|webp)$/i', $profile) || strpos($profile, '..') !== false) {
                $errors[] = 'Invalid profile picture path.';
            }
        } else {
            $profile = null;
        }

        $cleanData = [
            'username' => $username,
            'email'    => $email,
            'phone'    => $phone,
            'password' => $password,
            'role'     => $role,
            'profile'  => $profile,
        ];

        // Extra driver string fields
        if ($role === 'driver') {
            $licenseNumber = isset($data['license_number']) ? strtoupper(trim((string)$data['license_number'])) : '';
            $vehicleType   = isset($data['vehicle_type']) ? trim((string)$data['vehicle_type']) : '';
            $vehicleModel  = isset($data['vehicle_model']) ? trim((string)$data['vehicle_model']) : '';
            $vehiclePlate  = isset($data['vehicle_plate']) ? strtoupper(trim((string)$data['vehicle_plate'])) : '';

            if (!preg_match('/^[A-Z0-9\s\-]{4,30}$/', $licenseNumber)) {
                $errors[] = 'License number must be 4-30 characters (letters, numbers, spaces, or hyphens).';
            }

            if (!preg_match('/^[A-Za-z0-9\s\-]{2,30}$/', $vehicleType)) {
                $errors[] = 'Vehicle type must be 2-30 valid characters.';
            }

            if (!preg_match('/^[A-Za-z0-9\s.\-\/]{2,60}$/', $vehicleModel)) {
                $errors[] = 'Vehicle model must be 2-60 valid characters.';
            }

            if (!preg_match('/^[A-Z0-9\s\-]{3,20}$/', $vehiclePlate)) {
                $errors[] = 'Vehicle plate number must be 3-20 valid characters.';
            }

            $cleanData['license_number'] = $licenseNumber;
            $cleanData['vehicle_type']   = $vehicleType;
            $cleanData['vehicle_model']  = $vehicleModel;
            $cleanData['vehicle_plate']  = $vehiclePlate;
        }

        if (!empty($errors)) {
            return $this->sendResponse(422, [
                'success' => false,
                'message' => $errors[0],
                'errors'  => $errors,
            ]);
        }

        try {
            $result = $auth->signup($role, $cleanData);

            if (!is_array($result) || empty($result['success'])) {
                return $this->sendResponse(400, [
                    'success' => false,
                    'message' => 'Could not complete registration.',
                ]);
            }

            return $this->sendResponse(201, $result);
        } catch (InvalidArgumentException $e) {
            return $this->sendResponse(422, [
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        } catch (RuntimeException $e) {
            return $this->sendResponse(400, [
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        } catch (Throwable $e) {
            error_log('AuthFilter::handleSignup error: ' . $e->getMessage());
            return $this->sendResponse(500, [
                'success' => false,
                'message' => 'Internal server error during signup.',
            ]);
        }
    }

    public function handleLogin($data, $auth)
    {
        if (!is_array($data)) {
            return $this->sendResponse(400, [
                'success' => false,
                'message' => 'Invalid JSON payload.',
            ]);
        }

        $identifier = isset($data['login'])
            ? trim((string)$data['login'])
            : (isset($data['identifier']) ? trim((string)$data['identifier']) : '');
        $password = isset($data['password']) ? (string)$data['password'] : '';

        $errors = [];

        // Identifier: either a valid email string or a valid username string
        $isValidEmail = (bool)preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', strtolower($identifier));
        $isValidUsername = (bool)preg_match('/^(?=.{3,20}$)[A-Za-z0-9]+([._-][A-Za-z0-9]+)*$/', $identifier);

        if ($identifier === '' || (!$isValidEmail && !$isValidUsername)) {
            $errors[] = 'Enter a valid email address or username.';
        }

        // Password: non-empty string with no whitespace/control chars
        if ($password === '' || !preg_match('/^\S{6,128}$/', $password)) {
            $errors[] = 'Password must be 6-128 characters with no spaces.';
        }

        if (!empty($errors)) {
            return $this->sendResponse(422, [
                'success' => false,
                'message' => $errors[0],
                'errors'  => $errors,
            ]);
        }

        try {
            $normalizedIdentifier = $isValidEmail ? strtolower($identifier) : $identifier;
            $result = $auth->login($normalizedIdentifier, $password);

            if ($result === false || !is_array($result)) {
                return $this->sendResponse(401, [
                    'success' => false,
                    'message' => 'Invalid email/username or password.',
                ]);
            }

            return $this->sendResponse(200, $result);
        } catch (InvalidArgumentException $e) {
            return $this->sendResponse(422, [
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        } catch (RuntimeException $e) {
            return $this->sendResponse(403, [
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        } catch (Throwable $e) {
            error_log('AuthFilter::handleLogin error: ' . $e->getMessage());
            return $this->sendResponse(500, [
                'success' => false,
                'message' => 'Internal server error during login.',
            ]);
        }
    }

}