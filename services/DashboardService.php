<?php
declare(strict_types=1);

/**
 * Dashboard data from MySQL VIEWS only (read-only).
 * v_vendor_order_summary, v_order_compliance_status, v_vendor_revenue_analytics
 */
class DashboardService
{
    public function __construct(private PDO $db) {}

    /**
     * Order summary from view v_vendor_order_summary. Optional vendor_id for RBAC (VENDOR role).
     * @return array[]
     */
    public function getVendorOrderSummary(?int $vendorId = null): array
    {
        if ($vendorId !== null) {
            $stmt = $this->db->prepare('SELECT * FROM v_vendor_order_summary WHERE vendor_id = ? ORDER BY order_date DESC');
            $stmt->execute([$vendorId]);
        } else {
            $stmt = $this->db->query('SELECT * FROM v_vendor_order_summary ORDER BY order_date DESC, vendor_name');
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Compliance status from view v_order_compliance_status. Optional vendor_id for RBAC.
     * @return array[]
     */
    public function getOrderComplianceStatus(?int $vendorId = null): array
    {
        if ($vendorId !== null) {
            $stmt = $this->db->prepare('SELECT * FROM v_order_compliance_status WHERE vendor_id = ? ORDER BY order_date DESC');
            $stmt->execute([$vendorId]);
        } else {
            $stmt = $this->db->query('SELECT * FROM v_order_compliance_status ORDER BY order_date DESC');
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Revenue analytics from view v_vendor_revenue_analytics. Optional vendor_id for RBAC.
     * @return array[]
     */
    public function getVendorRevenueAnalytics(?int $vendorId = null): array
    {
        if ($vendorId !== null) {
            $stmt = $this->db->prepare('SELECT * FROM v_vendor_revenue_analytics WHERE vendor_id = ? ORDER BY order_date DESC, total_revenue DESC');
            $stmt->execute([$vendorId]);
        } else {
            $stmt = $this->db->query('SELECT * FROM v_vendor_revenue_analytics ORDER BY order_date DESC, total_revenue DESC');
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** SLA breaches (requires migration 003 views). Returns empty if view missing. */
    public function getOrderSlaBreaches(): array
    {
        try {
            $stmt = $this->db->query('SELECT * FROM v_order_sla_breaches ORDER BY hours_pending DESC');
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    /** Compliance risk summary (requires migration 003). */
    public function getComplianceRiskSummary(): array
    {
        try {
            $stmt = $this->db->query('SELECT * FROM v_compliance_risk_summary ORDER BY risk_level DESC, order_date DESC');
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    /** Vendor performance (requires migration 003). */
    public function getVendorPerformance(): array
    {
        try {
            $stmt = $this->db->query('SELECT * FROM v_vendor_performance ORDER BY total_revenue DESC');
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }
}
