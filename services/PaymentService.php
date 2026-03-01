<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Payment.php';

/**
 * Payment recording with event_logs audit
 */
class PaymentService
{
    public function __construct(private PDO $db) {}

    /**
     * Record a payment for an order. Logs to event_logs.
     */
    public function recordPayment(
        int $orderId,
        string $amount,
        string $paymentDate,
        string $paymentMethod,
        ?string $reference = null,
        ?string $userRef = null
    ): int {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO payments (order_id, amount, payment_date, payment_method, reference) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$orderId, $amount, $paymentDate, $paymentMethod, $reference]);
            $paymentId = (int) $this->db->lastInsertId();

            $stmtLog = $this->db->prepare(
                'INSERT INTO event_logs (entity_type, entity_id, action, user_ref, details) VALUES (?, ?, ?, ?, ?)'
            );
            $stmtLog->execute([
                'order',
                $orderId,
                'payment_recorded',
                $userRef ?? 'system',
                json_encode([
                    'payment_id' => $paymentId,
                    'amount' => $amount,
                    'payment_date' => $paymentDate,
                    'reference' => $reference,
                ]),
            ]);

            // Optionally update order status to paid if fully paid
            $stmtSum = $this->db->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE order_id = ?');
            $stmtSum->execute([$orderId]);
            $paidTotal = (float) $stmtSum->fetchColumn();
            $stmtOrder = $this->db->prepare('SELECT total_amount FROM orders WHERE id = ?');
            $stmtOrder->execute([$orderId]);
            $orderTotal = (float) $stmtOrder->fetchColumn();
            if ($paidTotal >= $orderTotal && $orderTotal > 0) {
                $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute(['paid', $orderId]);
            }

            $this->db->commit();
            return $paymentId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** @return array[] Payments for order */
    public function getPaymentsByOrderId(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY payment_date DESC');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
