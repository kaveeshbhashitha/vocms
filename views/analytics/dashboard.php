<?php
$slaBreaches = $slaBreaches ?? [];
$complianceRisk = $complianceRisk ?? [];
$vendorPerf = $vendorPerf ?? [];
?>
<h1 class="h4 mb-4">Advanced Analytics</h1>
<p class="text-muted small">Data from views: v_order_sla_breaches, v_compliance_risk_summary, v_vendor_performance.</p>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card border-warning">
            <div class="card-body">
                <h6 class="card-title">SLA Breaches</h6>
                <p class="display-6 mb-0"><?= count($slaBreaches) ?></p>
                <small class="text-muted">Orders past approval SLA</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-danger">
            <div class="card-body">
                <h6 class="card-title">Compliance Risk Orders</h6>
                <p class="display-6 mb-0"><?= count($complianceRisk) ?></p>
                <small class="text-muted">Non-compliant or pending</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-primary">
            <div class="card-body">
                <h6 class="card-title">Vendors Tracked</h6>
                <p class="display-6 mb-0"><?= count($vendorPerf) ?></p>
                <small class="text-muted">Performance metrics</small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white"><h6 class="mb-0">SLA Breaches (v_order_sla_breaches)</h6></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Order</th><th>Stage</th><th>SLA (h)</th><th>Hours pending</th><th>Created</th></tr></thead>
                    <tbody>
                        <?php foreach ($slaBreaches as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['order_number'] ?? '') ?></td>
                                <td><?= htmlspecialchars($r['stage_name'] ?? '') ?></td>
                                <td><?= (int)($r['sla_hours'] ?? 0) ?></td>
                                <td><?= (int)($r['hours_pending'] ?? 0) ?></td>
                                <td><?= htmlspecialchars($r['stage_created_at'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($slaBreaches)): ?><tr><td colspan="5" class="text-muted">None</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white"><h6 class="mb-0">Compliance Risk Summary (v_compliance_risk_summary)</h6></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Order</th><th>Date</th><th>Status</th><th>Risk</th><th>Compliant</th><th>Non-compliant</th><th>Pending</th></tr></thead>
                    <tbody>
                        <?php foreach ($complianceRisk as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['order_number'] ?? '') ?></td>
                                <td><?= htmlspecialchars($r['order_date'] ?? '') ?></td>
                                <td><?= htmlspecialchars($r['overall_compliance_status'] ?? '') ?></td>
                                <td><span class="badge bg-<?= ($r['risk_level'] ?? '') === 'HIGH' ? 'danger' : 'warning' ?>"><?= htmlspecialchars($r['risk_level'] ?? '') ?></span></td>
                                <td><?= (int)($r['compliant_count'] ?? 0) ?></td>
                                <td><?= (int)($r['non_compliant_count'] ?? 0) ?></td>
                                <td><?= (int)($r['pending_count'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($complianceRisk)): ?><tr><td colspan="7" class="text-muted">None</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white"><h6 class="mb-0">Vendor Performance (v_vendor_performance)</h6></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Vendor</th><th>Total orders</th><th>Total revenue</th><th>Approved</th><th>Compliant orders</th></tr></thead>
                    <tbody>
                        <?php foreach ($vendorPerf as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['vendor_name'] ?? '') ?> <small class="text-muted">(<?= htmlspecialchars($r['vendor_code'] ?? '') ?>)</small></td>
                                <td><?= (int)($r['total_orders'] ?? 0) ?></td>
                                <td>$<?= number_format((float)($r['total_revenue'] ?? 0), 2) ?></td>
                                <td><?= (int)($r['approved_orders'] ?? 0) ?></td>
                                <td><?= (int)($r['compliant_orders'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($vendorPerf)): ?><tr><td colspan="5" class="text-muted">No data or view not created</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
