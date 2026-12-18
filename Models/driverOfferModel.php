<?php

require_once __DIR__ . '/../config/database.php';

class DriverOfferModel
{
    private $conn;
    private $table = 'driver_offers';
    private $database;

    private $allowedStatuses = [
        'pending',
        'accepted',
        'rejected',
        'expired',
    ];

    public function __construct()
    {
        $this->database = new Database();
        $this->conn = $this->database->getConnection();
    }

    public function createOffer($data)
    {
        $tripId             = isset($data['trip_id']) ? (int)$data['trip_id'] : 0;
        $driverId           = isset($data['driver_id']) ? (int)$data['driver_id'] : 0;
        $dispatcherId       = isset($data['dispatcher_id']) ? (int)$data['dispatcher_id'] : 0;
        $driverProposedFare = (isset($data['driver_proposed_fare']) && $data['driver_proposed_fare'] !== '' && $data['driver_proposed_fare'] !== null)
            ? (float)$data['driver_proposed_fare']
            : null;
        $status             = isset($data['status']) ? strtolower(trim((string)$data['status'])) : 'pending';
        $sentAt             = (isset($data['sent_at']) && trim((string)$data['sent_at']) !== '')
            ? trim((string)$data['sent_at'])
            : null;
        $respondedAt        = (isset($data['responded_at']) && trim((string)$data['responded_at']) !== '')
            ? trim((string)$data['responded_at'])
            : null;

        if ($tripId <= 0 || $driverId <= 0 || $dispatcherId <= 0 || !in_array($status, $this->allowedStatuses, true)) {
            throw new InvalidArgumentException('Invalid or missing required driver offer fields.');
        }

        if ($driverProposedFare !== null && $driverProposedFare < 0) {
            throw new InvalidArgumentException('Driver proposed fare cannot be negative.');
        }

        try {
            if ($sentAt !== null) {
                $sql = "INSERT INTO {$this->table}
                            (trip_id, driver_id, dispatcher_id, driver_proposed_fare, status, sent_at, responded_at)
                        VALUES
                            (:trip_id, :driver_id, :dispatcher_id, :driver_proposed_fare, :status, :sent_at, :responded_at)";
            } else {
                $sql = "INSERT INTO {$this->table}
                            (trip_id, driver_id, dispatcher_id, driver_proposed_fare, status, responded_at)
                        VALUES
                            (:trip_id, :driver_id, :dispatcher_id, :driver_proposed_fare, :status, :responded_at)";
            }

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':trip_id', $tripId, PDO::PARAM_INT);
            $stmt->bindValue(':driver_id', $driverId, PDO::PARAM_INT);
            $stmt->bindValue(':dispatcher_id', $dispatcherId, PDO::PARAM_INT);

            if ($driverProposedFare === null) {
                $stmt->bindValue(':driver_proposed_fare', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':driver_proposed_fare', number_format($driverProposedFare, 2, '.', ''), PDO::PARAM_STR);
            }

            $stmt->bindValue(':status', $status, PDO::PARAM_STR);

            if ($sentAt !== null) {
                $stmt->bindValue(':sent_at', $sentAt, PDO::PARAM_STR);
            }

            if ($respondedAt === null) {
                $stmt->bindValue(':responded_at', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':responded_at', $respondedAt, PDO::PARAM_STR);
            }

            $stmt->execute();

            return (int)$this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log('DriverOfferModel::createOffer error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create driver offer.', 0, $e);
        }
    }

    public function findById($id)
    {
        try {
            $sql = "SELECT id, trip_id, driver_id, dispatcher_id, driver_proposed_fare,
                           status, sent_at, responded_at
                    FROM {$this->table}
                    WHERE id = :id
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('DriverOfferModel::findById error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch driver offer by ID.', 0, $e);
        }
    }

    public function getByTripId($tripId)
    {
        try {
            $sql = "SELECT id, trip_id, driver_id, dispatcher_id, driver_proposed_fare,
                           status, sent_at, responded_at
                    FROM {$this->table}
                    WHERE trip_id = :trip_id
                    ORDER BY sent_at DESC, id DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':trip_id', (int)$tripId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('DriverOfferModel::getByTripId error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch offers for trip.', 0, $e);
        }
    }

    public function getByDriverId($driverId, $status = null)
    {
        try {
            if ($status !== null && trim((string)$status) !== '') {
                $status = strtolower(trim((string)$status));
                if (!in_array($status, $this->allowedStatuses, true)) {
                    throw new InvalidArgumentException('Invalid offer status.');
                }

                $sql = "SELECT id, trip_id, driver_id, dispatcher_id, driver_proposed_fare,
                               status, sent_at, responded_at
                        FROM {$this->table}
                        WHERE driver_id = :driver_id AND status = :status
                        ORDER BY sent_at DESC, id DESC";

                $stmt = $this->conn->prepare($sql);
                $stmt->bindValue(':driver_id', (int)$driverId, PDO::PARAM_INT);
                $stmt->bindValue(':status', $status, PDO::PARAM_STR);
            } else {
                $sql = "SELECT id, trip_id, driver_id, dispatcher_id, driver_proposed_fare,
                               status, sent_at, responded_at
                        FROM {$this->table}
                        WHERE driver_id = :driver_id
                        ORDER BY sent_at DESC, id DESC";

                $stmt = $this->conn->prepare($sql);
                $stmt->bindValue(':driver_id', (int)$driverId, PDO::PARAM_INT);
            }

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (PDOException $e) {
            error_log('DriverOfferModel::getByDriverId error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch offers for driver.', 0, $e);
        }
    }

    public function updateOffer($id, $data)
    {
        $id = (int)$id;
        if ($id <= 0 || !is_array($data) || empty($data)) {
            return false;
        }

        $setClauses = [];
        $params = [];

        if (array_key_exists('driver_proposed_fare', $data)) {
            if ($data['driver_proposed_fare'] === '' || $data['driver_proposed_fare'] === null) {
                $setClauses[] = "driver_proposed_fare = :driver_proposed_fare";
                $params[':driver_proposed_fare'] = [null, PDO::PARAM_NULL];
            } else {
                $fare = (float)$data['driver_proposed_fare'];
                if ($fare < 0) {
                    throw new InvalidArgumentException('Driver proposed fare cannot be negative.');
                }
                $setClauses[] = "driver_proposed_fare = :driver_proposed_fare";
                $params[':driver_proposed_fare'] = [number_format($fare, 2, '.', ''), PDO::PARAM_STR];
            }
        }

        if (array_key_exists('status', $data)) {
            $status = strtolower(trim((string)$data['status']));
            if (!in_array($status, $this->allowedStatuses, true)) {
                throw new InvalidArgumentException('Invalid offer status.');
            }
            $setClauses[] = "status = :status";
            $params[':status'] = [$status, PDO::PARAM_STR];

            if (in_array($status, ['accepted', 'rejected'], true) && !array_key_exists('responded_at', $data)) {
                $setClauses[] = "responded_at = :responded_at";
                $params[':responded_at'] = [date('Y-m-d H:i:s'), PDO::PARAM_STR];
            }
        }

        if (array_key_exists('responded_at', $data)) {
            $respondedAt = trim((string)$data['responded_at']);
            $setClauses[] = "responded_at = :responded_at";
            $params[':responded_at'] = ($respondedAt === '') ? [null, PDO::PARAM_NULL] : [$respondedAt, PDO::PARAM_STR];
        }

        if (empty($setClauses)) {
            return false;
        }

        try {
            if ($this->findById($id) === null) {
                return false;
            }

            $sql = "UPDATE {$this->table} SET " . implode(', ', $setClauses) . " WHERE id = :id";
            $stmt = $this->conn->prepare($sql);

            foreach ($params as $placeholder => $pair) {
                $stmt->bindValue($placeholder, $pair[0], $pair[1]);
            }
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            return true;
        } catch (PDOException $e) {
            error_log('DriverOfferModel::updateOffer error: ' . $e->getMessage());
            throw new RuntimeException('Failed to update driver offer.', 0, $e);
        }
    }

    public function respondToOffer($id, $status, $proposedFare = null)
    {
        $status = strtolower(trim((string)$status));
        if (!in_array($status, ['accepted', 'rejected'], true)) {
            throw new InvalidArgumentException('Offer response status must be accepted or rejected.');
        }

        $updateData = [
            'status'       => $status,
            'responded_at' => date('Y-m-d H:i:s'),
        ];

        if ($proposedFare !== null) {
            $updateData['driver_proposed_fare'] = $proposedFare;
        }

        return $this->updateOffer($id, $updateData);
    }

    public function expirePendingOffersForTrip($tripId, $excludeOfferId = null)
    {
        $tripId = (int)$tripId;
        if ($tripId <= 0) {
            throw new InvalidArgumentException('Invalid trip ID.');
        }

        try {
            if ($excludeOfferId !== null && (int)$excludeOfferId > 0) {
                $sql = "UPDATE {$this->table}
                        SET status = 'expired',
                            responded_at = COALESCE(responded_at, :responded_at)
                        WHERE trip_id = :trip_id
                          AND status = 'pending'
                          AND id != :exclude_id";
                $stmt = $this->conn->prepare($sql);
                $stmt->bindValue(':responded_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);
                $stmt->bindValue(':trip_id', $tripId, PDO::PARAM_INT);
                $stmt->bindValue(':exclude_id', (int)$excludeOfferId, PDO::PARAM_INT);
            } else {
                $sql = "UPDATE {$this->table}
                        SET status = 'expired',
                            responded_at = COALESCE(responded_at, :responded_at)
                        WHERE trip_id = :trip_id
                          AND status = 'pending'";
                $stmt = $this->conn->prepare($sql);
                $stmt->bindValue(':responded_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);
                $stmt->bindValue(':trip_id', $tripId, PDO::PARAM_INT);
            }

            $stmt->execute();
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log('DriverOfferModel::expirePendingOffersForTrip error: ' . $e->getMessage());
            throw new RuntimeException('Failed to expire pending offers.', 0, $e);
        }
    }

    public function deleteOffer($id)
    {
        try {
            $sql = "DELETE FROM {$this->table} WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('DriverOfferModel::deleteOffer error: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete driver offer.', 0, $e);
        }
    }


    public function getOffersWithDriverDetailsByTripId($tripId)
    {
        try {
            $sql = "SELECT o.id AS offer_id,
                           o.trip_id,
                           o.driver_id,
                           o.dispatcher_id,
                           o.driver_proposed_fare,
                           o.status,
                           o.sent_at,
                           o.responded_at,
                           u.username AS driver_name,
                           d.vehicle_model,
                           d.vehicle_type,
                           d.vehicle_plate,
                           d.rating_sum,
                           d.rating_count,
                           CASE
                               WHEN d.rating_count > 0 THEN ROUND(d.rating_sum / d.rating_count, 1)
                               ELSE NULL
                           END AS rating
                    FROM {$this->table} o
                    LEFT JOIN drivers d ON d.id = o.driver_id
                    LEFT JOIN users u ON u.id = d.user_id
                    WHERE o.trip_id = :trip_id
                    ORDER BY o.sent_at DESC, o.id DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':trip_id', (int)$tripId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('DriverOfferModel::getOffersWithDriverDetailsByTripId SQL error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch driver offers for trip.', 0, $e);
        }
    }

    public function closeConnection()
    {
        $this->database->closeConnection();
    }
}
