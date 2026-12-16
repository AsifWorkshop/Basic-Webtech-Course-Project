<?php

require_once __DIR__ . '/../config/database.php';

class PaymentModel
{
    private $conn;
    private $table = 'payments';
    private $database;

    public function __construct()
    {
        $this->database = new Database();
        $this->conn = $this->database->getConnection();
    }

    public function createPayment($data)
    {
        $tripId        = isset($data['trip_id']) ? (int)$data['trip_id'] : 0;
        $amount        = isset($data['amount']) ? (float)$data['amount'] : -1;
        $paymentMethod = isset($data['payment_method']) ? strtolower(trim((string)$data['payment_method'])) : '';
        $paymentStatus = isset($data['payment_status']) ? strtolower(trim((string)$data['payment_status'])) : 'pending';
        $paidAt        = isset($data['paid_at']) && trim((string)$data['paid_at']) !== '' ? trim((string)$data['paid_at']) : null;

        $allowedMethods = ['cash', 'online'];
        $allowedStatuses = ['pending', 'paid', 'failed'];

        if ($tripId <= 0 || $amount < 0 || !in_array($paymentMethod, $allowedMethods, true) || !in_array($paymentStatus, $allowedStatuses, true)) {
            throw new InvalidArgumentException('Invalid or missing required payment fields.');
        }

        if ($paymentStatus === 'paid' && $paidAt === null) {
            $paidAt = date('Y-m-d H:i:s');
        }

        try {
            $sql = "INSERT INTO {$this->table}
                        (trip_id, amount, payment_method, payment_status, paid_at)
                    VALUES
                        (:trip_id, :amount, :payment_method, :payment_status, :paid_at)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':trip_id', $tripId, PDO::PARAM_INT);
            $stmt->bindValue(':amount', number_format($amount, 2, '.', ''), PDO::PARAM_STR);
            $stmt->bindValue(':payment_method', $paymentMethod, PDO::PARAM_STR);
            $stmt->bindValue(':payment_status', $paymentStatus, PDO::PARAM_STR);

            if ($paidAt === null) {
                $stmt->bindValue(':paid_at', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':paid_at', $paidAt, PDO::PARAM_STR);
            }

            $stmt->execute();

            return (int)$this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log('PaymentModel::createPayment error: ' . $e->getMessage());
            throw new RuntimeException('Failed to create payment record.', 0, $e);
        }
    }

    public function findById($id)
    {
        try {
            $sql = "SELECT id, trip_id, amount, payment_method, payment_status, paid_at, created_at
                    FROM {$this->table}
                    WHERE id = :id
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('PaymentModel::findById error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch payment by ID.', 0, $e);
        }
    }

    public function findByTripId($tripId)
    {
        try {
            $sql = "SELECT id, trip_id, amount, payment_method, payment_status, paid_at, created_at
                    FROM {$this->table}
                    WHERE trip_id = :trip_id
                    ORDER BY id DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':trip_id', (int)$tripId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('PaymentModel::findByTripId error: ' . $e->getMessage());
            throw new RuntimeException('Failed to fetch payments for trip.', 0, $e);
        }
    }

    public function updatePayment($id, $data)
    {
        $id = (int)$id;
        if ($id <= 0 || !is_array($data) || empty($data)) {
            return false;
        }

        $setClauses = [];
        $params = [];

        if (array_key_exists('amount', $data)) {
            $amount = (float)$data['amount'];
            if ($amount < 0) {
                throw new InvalidArgumentException('Amount cannot be negative.');
            }
            $setClauses[] = "amount = :amount";
            $params[':amount'] = [number_format($amount, 2, '.', ''), PDO::PARAM_STR];
        }

        if (array_key_exists('payment_method', $data)) {
            $paymentMethod = strtolower(trim((string)$data['payment_method']));
            if (!in_array($paymentMethod, ['cash', 'online'], true)) {
                throw new InvalidArgumentException('Invalid payment method.');
            }
            $setClauses[] = "payment_method = :payment_method";
            $params[':payment_method'] = [$paymentMethod, PDO::PARAM_STR];
        }

        if (array_key_exists('payment_status', $data)) {
            $paymentStatus = strtolower(trim((string)$data['payment_status']));
            if (!in_array($paymentStatus, ['pending', 'paid', 'failed'], true)) {
                throw new InvalidArgumentException('Invalid payment status.');
            }
            $setClauses[] = "payment_status = :payment_status";
            $params[':payment_status'] = [$paymentStatus, PDO::PARAM_STR];

            if ($paymentStatus === 'paid' && !array_key_exists('paid_at', $data)) {
                $setClauses[] = "paid_at = :paid_at";
                $params[':paid_at'] = [date('Y-m-d H:i:s'), PDO::PARAM_STR];
            } elseif ($paymentStatus !== 'paid' && !array_key_exists('paid_at', $data)) {
                $setClauses[] = "paid_at = :paid_at";
                $params[':paid_at'] = [null, PDO::PARAM_NULL];
            }
        }

        if (array_key_exists('paid_at', $data)) {
            $paidAt = trim((string)$data['paid_at']);
            $setClauses[] = "paid_at = :paid_at";
            if ($paidAt === '') {
                $params[':paid_at'] = [null, PDO::PARAM_NULL];
            } else {
                $params[':paid_at'] = [$paidAt, PDO::PARAM_STR];
            }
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
            error_log('PaymentModel::updatePayment error: ' . $e->getMessage());
            throw new RuntimeException('Failed to update payment.', 0, $e);
        }
    }

    public function markAsPaid($id, $paidAt = null)
    {
        $timestamp = ($paidAt !== null && trim((string)$paidAt) !== '')
            ? trim((string)$paidAt)
            : date('Y-m-d H:i:s');

        return $this->updatePayment($id, [
            'payment_status' => 'paid',
            'paid_at'        => $timestamp,
        ]);
    }

    public function markAsFailed($id)
    {
        return $this->updatePayment($id, [
            'payment_status' => 'failed',
            'paid_at'        => null,
        ]);
    }

    public function deletePayment($id)
    {
        try {
            $sql = "DELETE FROM {$this->table} WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('PaymentModel::deletePayment error: ' . $e->getMessage());
            throw new RuntimeException('Failed to delete payment.', 0, $e);
        }
    }

    public function closeConnection()
    {
        $this->database->closeConnection();
    }
}