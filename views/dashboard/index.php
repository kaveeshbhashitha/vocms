<?php
// Dashboard reads ONLY from MySQL views (see DashboardService)
$orderSummary = $orderSummary ?? [];
$complianceStatus = $complianceStatus ?? [];
$revenueAnalytics = $revenueAnalytics ?? [];
?>
<h1 class="h4 mb-4">Dashboard</h1>
<p class="text-muted small">Data below is read from MySQL views: v_vendor_order_summary, v_order_compliance_status, v_vendor_revenue_analytics.</p>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Order Summary <small class="text-muted">(v_vendor_order_summary)</small></h2>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Vendor</th>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th>Paid</th>
                                <th>Outstanding</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderSummary as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['vendor_name'] ?? '') ?> <small class="text-muted">(<?= htmlspecialchars($row['vendor_code'] ?? '') ?>)</small></td>
                                    <td><?= htmlspecialchars($row['order_number'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($row['order_date'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($row['customer_name'] ?? '') ?></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($row['order_status'] ?? '') ?></span></td>
                                    <td>$<?= number_format((float)($row['total_amount'] ?? 0), 2) ?></td>
                                    <td>$<?= number_format((float)($row['paid_amount'] ?? 0), 2) ?></td>
                                    <td>$<?= number_format((float)($row['outstanding_amount'] ?? 0), 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($orderSummary)): ?>
                                <tr><td colspan="8" class="text-muted">No data</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Compliance Status <small class="text-muted">(v_order_compliance_status)</small></h2>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Lines</th>
                                <th>Compliant</th>
                                <th>Non-compliant</th>
                                <th>Pending</th>
                                <th>Overall</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($complianceStatus as $row): ?>
                                <?php
                                $overall = $row['overall_compliance_status'] ?? 'unknown';
                                $badgeClass = $overall === 'compliant' ? 'success' : ($overall === 'non_compliant' ? 'danger' : ($overall === 'pending' ? 'warning' : 'secondary'));
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['order_number'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($row['order_date'] ?? '') ?></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($row['order_status'] ?? '') ?></span></td>
                                    <td><?= (int)($row['line_count'] ?? 0) ?></td>
                                    <td><?= (int)($row['compliant_count'] ?? 0) ?></td>
                                    <td><?= (int)($row['non_compliant_count'] ?? 0) ?></td>
                                    <td><?= (int)($row['pending_count'] ?? 0) ?></td>
                                    <td><span class="badge bg-<?= $badgeClass ?>"><?= htmlspecialchars($overall) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($complianceStatus)): ?>
                                <tr><td colspan="8" class="text-muted">No data</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Revenue Analytics <small class="text-muted">(v_vendor_revenue_analytics)</small></h2>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Vendor</th>
                                <th>Date</th>
                                <th>Order Count</th>
                                <th>Total Revenue</th>
                                <th>Total Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($revenueAnalytics as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['vendor_name'] ?? '') ?> <small class="text-muted">(<?= htmlspecialchars($row['vendor_code'] ?? '') ?>)</small></td>
                                    <td><?= htmlspecialchars($row['order_date'] ?? '') ?></td>
                                    <td><?= (int)($row['order_count'] ?? 0) ?></td>
                                    <td>$<?= number_format((float)($row['total_revenue'] ?? 0), 2) ?></td>
                                    <td>$<?= number_format((float)($row['total_paid'] ?? 0), 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($revenueAnalytics)): ?>
                                <tr><td colspan="5" class="text-muted">No data</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
