-- =============================================================================
-- VOCMS Enterprise - Migration 003: Analytics views (SLA breaches, compliance risk, vendor performance)
-- Run after 001 and 002. Views depend on approval_stages and order_approvals.approval_stage_id.
-- =============================================================================

USE vocms;

-- v_order_sla_breaches: orders where current approval stage exceeded SLA hours
DROP VIEW IF EXISTS v_order_sla_breaches;
CREATE VIEW v_order_sla_breaches AS
SELECT
  o.id AS order_id,
  o.order_number,
  o.vendor_id,
  o.order_date,
  o.status AS order_status,
  oa.id AS approval_id,
  oa.approval_stage_id,
  ast.name AS stage_name,
  ast.stage_order,
  ast.sla_hours,
  TIMESTAMPDIFF(HOUR, oa.created_at, NOW()) AS hours_pending,
  oa.created_at AS stage_created_at
FROM orders o
INNER JOIN order_approvals oa ON oa.order_id = o.id AND oa.status = 'pending'
LEFT JOIN approval_stages ast ON ast.id = oa.approval_stage_id AND ast.is_active = 1
WHERE ast.sla_hours IS NOT NULL
  AND TIMESTAMPDIFF(HOUR, oa.created_at, NOW()) > ast.sla_hours
  AND o.status IN ('draft', 'submitted');

-- v_compliance_risk_summary: orders with compliance issues (from existing v_order_compliance_status)
DROP VIEW IF EXISTS v_compliance_risk_summary;
CREATE VIEW v_compliance_risk_summary AS
SELECT
  vcs.order_id,
  vcs.order_number,
  vcs.vendor_id,
  vcs.order_date,
  vcs.order_status,
  vcs.overall_compliance_status,
  vcs.compliant_count,
  vcs.non_compliant_count,
  vcs.pending_count,
  CASE
    WHEN vcs.overall_compliance_status = 'non_compliant' THEN 'HIGH'
    WHEN vcs.overall_compliance_status = 'pending' AND vcs.pending_count > 0 THEN 'MEDIUM'
    ELSE 'LOW'
  END AS risk_level
FROM v_order_compliance_status vcs
WHERE vcs.overall_compliance_status IN ('non_compliant', 'pending');

-- v_vendor_performance: aggregate metrics per vendor (order count, revenue, compliance rate)
DROP VIEW IF EXISTS v_vendor_performance;
CREATE VIEW v_vendor_performance AS
SELECT
  v.id AS vendor_id,
  v.name AS vendor_name,
  v.code AS vendor_code,
  v.status AS vendor_status,
  COUNT(DISTINCT o.id) AS total_orders,
  COALESCE(SUM(o.total_amount), 0) AS total_revenue,
  COALESCE(SUM(CASE WHEN o.status = 'approved' OR o.status = 'paid' OR o.status = 'closed' THEN 1 ELSE 0 END), 0) AS approved_orders,
  COALESCE(SUM(CASE WHEN vcs.overall_compliance_status = 'compliant' THEN 1 ELSE 0 END), 0) AS compliant_orders,
  COUNT(DISTINCT vcs.order_id) AS orders_with_compliance
FROM vendors v
LEFT JOIN orders o ON o.vendor_id = v.id
LEFT JOIN v_order_compliance_status vcs ON vcs.vendor_id = v.id
GROUP BY v.id, v.name, v.code, v.status;
