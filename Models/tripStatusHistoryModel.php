<?php

require_once __DIR__ . '/../config/database.php';

class TripStatusHistoryModel
{
    private $conn;
    private $table = 'trip_status_history';
    private $database;

    private $allowedStatuses = [
        'requested',
        'dispatching',
        'awaiting_passenger',
        'accepted',
        'in_progress',
        'completed',
        'cancelled',
    ];

    public function __construct()
    {
        $this->database = new Database();
        $this->conn = $this->database->getConnection();
    }

    public function createHistory($data)
    {
        $tripId    = isset($data['trip_id']) ? (int)$data['trip_id'] : 0;
        $changedBy = (isset($data['changed_by']) && $data['changed_by'] !== '' && $data['changed_by'] !== null)
            ? (int)$data['changed_by']
            : null;
        $oldStatus = (isset($data['old_status']) && trim((string)$data['old_status']) !== '')
            ? strtolower(trim((string)$data['old_status']))
            : null;
        $newStatus = isset($data['new_status']) ? strtolower(trim((string)$data['new_status'])) : '';
        $changedAt = (isset($data['changed_at']) && trim((string)$data['changed_at']) !== '')
            ? trim((string)$data['changed_at'])
            : null;

        if ($tripId <= 0 || !in_array($newStatus, $this->allowedStatuses, true)) {
            throw new InvalidArgumentException('Invalid or missing required trip status history fields.');
        }

        if ($oldStatus !== null && !in_array($oldStatus, $this->allowedStatuses, true)) {
            throw new InvalidArgumentException('Invalid old_status value.');
        }

        try {
            if ($changedAt !== null) {
                $sql = "INSERT INTO {$this->table}
                            (trip_id, changed_by, old_status, new_status, changed_at)
                        VALUES
                            (:trip_id, :changed_by, :old_status, :new_status, :changed_at)";
            } else {
                $sql = "INSERT INTO {$this->table}
                            (trip_id, changed_by, old_status, new_status)
                        VALUES
                            (:trip_id, :changed_by, :old_status, :new_status)";
            }

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':trip_id', $tripId, PDO::PARAM_INT);

            if ($changedBy === null || $changedBy <= 0) {
                $stmt->bindValue(':changed_by', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':changed_by', $changedBy, PDO::PARAM_INT);
            }

            if ($oldStatus === null) {
                $stmt->bindValue(':old_status', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':old_status', $oldStatus, PDO::PARAM_STR);
            }

            $stmt->bindValue(':new_status', $newStatus, PDO::PARAM_STR);

            if ($changedAt !== null) {
                $stmt->bindValue(':changed_at', $changedAt, PDO::PARAM_STR);
            }

            $stmt->execute();

            return (int)$this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log('TripStatusHistoryModel::createHistory error: ' . $e->getMessage());
            throw new RuntimeException('Failed to record trip status history.', 0, $e);
        }
    }

    public function findById($id)
    {
        try {
            $sql = "SELECT id, trip_id, changed_by, old_status, new_status, changed_at
                    FROM {$this->table}
                    WHERE id = :id
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('TripStatusHistoryModel::findById error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch trip status history record.', 0, $e);
        }
    }

    public function getByTripId($tripId)
    {
        try {
            $sql = "SELECT id, trip_id, changed_by, old_status, new_status, changed_at
                    FROM {$this->table}
                    WHERE trip_id = :trip_id
                    ORDER BY changed_at ASC, id ASC";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':trip_id', (int)$tripId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('TripStatusHistoryModel::getByTripId error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch status history for trip.', 0, $e);
        }
    }

    public function getByChangedBy($userId)
    {
        try {
            $sql = "SELECT id, trip_id, changed_by, old_status, new_status, changed_at
                    FROM {$this->table}
                    WHERE changed_by = :changed_by
                    ORDER BY changed_at DESC, id DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':changed_by', (int)$userId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('TripStatusHistoryModel::getByChangedBy error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch status history by user.', 0, $e);
        }
    }

    public function deleteByTripId($tripId)
    {
        try {
            $sql = "DELETE FROM {$this->table} WHERE trip_id = :trip_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':trip_id', (int)$tripId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('TripStatusHistoryModel::deleteByTripId error: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete trip status history.', 0, $e);
        }
    }

    public function deleteHistory($id)
    {
        try {
            $sql = "DELETE FROM {$this->table} WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('TripStatusHistoryModel::deleteHistory error: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete status history record.', 0, $e);
        }
    }

    public function completedTripCount()
    {
        try {
            $sql = "SELECT COUNT(DISTINCT trip_id) AS total
                    FROM {$this->table}
                    WHERE new_status = :new_status";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':new_status', 'completed', PDO::PARAM_STR);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return isset($row['total']) ? (int)$row['total'] : 0;

        } catch (PDOException $e) {
            error_log('TripStatusHistoryModel::completedTripCount error: ' . $e->getMessage());
            throw new RuntimeException('Failed to count completed trips.', 0, $e);
        }
    }
    
    public function getAllTrips($status = null)
    {
        $allowedStatuses = [
            'requested',
            'dispatching',
            'awaiting_passenger_selection',
            'confirmed',
            'in_progress',
            'completed',
            'cancelled',
        ];

        $filterStatus = is_string($status) ? strtolower(trim($status)) : '';
        if ($filterStatus === '' || $filterStatus === 'all') {
            $filterStatus = null;
        } elseif (!in_array($filterStatus, $allowedStatuses, true)) {
            throw new InvalidArgumentException('Invalid trip status filter.');
        }

        try {
            $sql = "SELECT
                        h.id AS history_id,
                        h.trip_id,
                        h.changed_by,
                        h.old_status,
                        h.new_status,
                        h.changed_at,
                        t.*,
                        p.user_id AS passenger_user_id,
                        pu.username AS passenger_name,
                        pu.profile AS passenger_profile,
                        d.user_id AS driver_user_id,
                        du.username AS driver_name,
                        du.profile AS driver_profile,
                        d.vehicle_type,
                        d.vehicle_model,
                        d.vehicle_plate,
                        disp.user_id AS dispatcher_user_id,
                        dispu.username AS dispatcher_name,
                        cu.username AS changed_by_name
                    FROM trip_status_history h
                    INNER JOIN trips t ON t.id = h.trip_id
                    LEFT JOIN passengers p ON p.id = t.passenger_id
                    LEFT JOIN users pu ON pu.id = p.user_id
                    LEFT JOIN drivers d ON d.id = t.selected_driver_id
                    LEFT JOIN users du ON du.id = d.user_id
                    LEFT JOIN dispatchers disp ON disp.id = t.dispatched_by
                    LEFT JOIN users dispu ON dispu.id = disp.user_id
                    LEFT JOIN users cu ON cu.id = h.changed_by";

            if ($filterStatus !== null) {
                $sql .= " WHERE h.new_status = :status";
            }

            $sql .= " ORDER BY h.id DESC";

            $stmt = $this->conn->prepare($sql);
            if ($filterStatus !== null) {
                $stmt->bindValue(':status', $filterStatus, PDO::PARAM_STR);
            }
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('TripStatusHistoryModel::getAllTrips error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch trips list.', 0, $e);
        }
    }
    
    public function closeConnection()
    {
        $this->database->closeConnection();
    }
}