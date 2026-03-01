<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/OrderCompliance.php';

/**
 * Compliance data submission for orders
 */
class ComplianceService
{
    public function __construct(private PDO $db) {}

    /**
     * Submit or update compliance for an order/rule.
     * $status: 'compliant' | 'non_compliant' | 'waived'
     */
    public function submitCompliance(int $orderId, int $complianceRuleId, string $status, ?string $notes = null): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO order_compliance (order_id, compliance_rule_id, status, submitted_at, notes)
             VALUES (?, ?, ?, NOW(), ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), submitted_at = NOW(), notes = VALUES(notes)'
        );
        $stmt->execute([$orderId, $complianceRuleId, $status, $notes]);
    }

    /** @return array[] Order compliance rows for an order */
    public function getComplianceByOrderId(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT oc.*, cr.name AS rule_name, cr.rule_type
             FROM order_compliance oc
             JOIN compliance_rules cr ON cr.id = oc.compliance_rule_id
             WHERE oc.order_id = ?
             ORDER BY cr.name'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array[] All compliance rules with order compliance if order_id given */
    public function getRulesWithOrderStatus(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT cr.id, cr.name, cr.rule_type, cr.description,
                    oc.id AS oc_id, oc.status AS compliance_status, oc.notes, oc.submitted_at
             FROM compliance_rules cr
             LEFT JOIN order_compliance oc ON oc.compliance_rule_id = cr.id AND oc.order_id = ?
             WHERE cr.required = 1
             ORDER BY cr.name'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
