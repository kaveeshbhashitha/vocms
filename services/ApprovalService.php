<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/OrderApproval.php';
require_once __DIR__ . '/../models/Order.php';

/**
 * Order approval / rejection with event_logs audit
 */
class ApprovalService
{
    public function __construct(private PDO $db) {}

    /** @return OrderApproval[] */
    public function getApprovalsByOrderId(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM order_approvals WHERE order_id = ? ORDER BY created_at DESC');
        $stmt->execute([$orderId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([OrderApproval::class, 'fromRow'], $rows);
    }

    /**
     * Approve or reject current stage. Updates order_approvals (first pending by stage order) and orders.status.
     * When all stages approved, order status = approved; on reject, order status = rejected. Logs to event_logs.
     */
    public function setApprovalStatus(int $orderId, string $status, string $approverRef, ?string $comments = null): void
    {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Status must be approved or rejected');
        }

        $this->db->beginTransaction();
        try {
            // Select first pending approval (by stage order if available, else by id)
            $hasStageCol = $this->columnExists('order_approvals', 'approval_stage_id');
            if ($hasStageCol) {
                $row = $this->db->prepare(
                    'SELECT oa.id FROM order_approvals oa
                     LEFT JOIN approval_stages ast ON ast.id = oa.approval_stage_id
                     WHERE oa.order_id = ? AND oa.status = \'pending\'
                     ORDER BY COALESCE(ast.stage_order, 0), oa.id LIMIT 1'
                );
            } else {
                $row = $this->db->prepare('SELECT id FROM order_approvals WHERE order_id = ? AND status = \'pending\' ORDER BY id LIMIT 1');
            }
            $row->execute([$orderId]);
            $approvalRow = $row->fetch(PDO::FETCH_ASSOC);
            if (!$approvalRow) {
                $this->db->rollBack();
                throw new RuntimeException('No pending approval found for this order');
            }
            $this->db->prepare(
                'UPDATE order_approvals SET status = ?, comments = ?, approved_at = NOW(), approver_ref = ? WHERE id = ?'
            )->execute([$status, $comments, $approverRef, (int) $approvalRow['id']]);

            if ($status === 'rejected') {
                $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute(['rejected', $orderId]);
            } else {
                // Check if any more pending stages for this order
                $pending = $this->db->prepare('SELECT 1 FROM order_approvals WHERE order_id = ? AND status = ?');
                $pending->execute([$orderId, 'pending']);
                if (!$pending->fetch()) {
                    $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute(['approved', $orderId]);
                }
            }

            $this->logEvent('order', $orderId, 'approval_stage_' . $status, $approverRef, [
                'comments' => $comments,
                'approval_id' => (int) $approvalRow['id'],
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
        );
        $stmt->execute([$table, $column]);
        return (bool) $stmt->fetch();
    }

    /** @return Order[] Orders with pending approval */
    public function getOrdersPendingApproval(): array
    {
        $stmt = $this->db->query(
            "SELECT o.* FROM orders o
             INNER JOIN order_approvals oa ON oa.order_id = o.id AND oa.status = 'pending'
             WHERE o.status IN ('draft', 'submitted')
             ORDER BY o.created_at DESC"
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Order::class, 'fromRow'], $rows);
    }

    private function logEvent(string $entityType, int $entityId, string $action, ?string $userRef, ?array $details = null): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO event_logs (entity_type, entity_id, action, user_ref, details) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $entityType,
            $entityId,
            $action,
            $userRef,
            $details ? json_encode($details) : null,
        ]);
    }
}
