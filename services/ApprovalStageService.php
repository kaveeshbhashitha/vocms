<?php
declare(strict_types=1);

/**
 * Multi-stage approval workflow: stage definitions and current stage per order.
 * Each stage has role_code and SLA (hours). Stage transitions logged in event_logs.
 */
class ApprovalStageService
{
    public function __construct(private PDO $db) {}

    /** @return array[] List of stages ordered by stage_order */
    public function getActiveStages(): array
    {
        $stmt = $this->db->query(
            'SELECT * FROM approval_stages WHERE is_active = 1 ORDER BY stage_order'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * For a given order, get the current pending stage (first pending in sequence).
     * Returns null if no stages or order has no pending approval.
     */
    public function getCurrentPendingStageForOrder(int $orderId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT oa.id AS approval_id, oa.order_id, oa.approval_stage_id, oa.status,
                    ast.id AS stage_id, ast.name AS stage_name, ast.stage_order, ast.role_code, ast.sla_hours,
                    oa.created_at AS stage_created_at
             FROM order_approvals oa
             LEFT JOIN approval_stages ast ON ast.id = oa.approval_stage_id
             WHERE oa.order_id = ? AND oa.status = \'pending\'
             ORDER BY COALESCE(ast.stage_order, 999), oa.id
             LIMIT 1'
        );
        $stmt->execute([$orderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Get all approval rows for an order (for display), with stage info.
     */
    public function getApprovalStagesForOrder(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT oa.*, ast.name AS stage_name, ast.stage_order, ast.role_code, ast.sla_hours
             FROM order_approvals oa
             LEFT JOIN approval_stages ast ON ast.id = oa.approval_stage_id
             WHERE oa.order_id = ?
             ORDER BY COALESCE(ast.stage_order, 999), oa.id'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create approval rows for each active stage when order is created.
     * Call this from OrderService after order insert (or keep legacy single row if no stages).
     */
    public function createApprovalStagesForOrder(int $orderId): void
    {
        $stages = $this->getActiveStages();
        if (empty($stages)) {
            return;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO order_approvals (order_id, approval_stage_id, approver_ref, status) VALUES (?, ?, ?, ?)'
        );
        foreach ($stages as $s) {
            $stmt->execute([$orderId, (int) $s['id'], 'system', 'pending']);
        }
    }
}
