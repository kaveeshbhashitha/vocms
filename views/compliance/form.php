<?php
$orders = $orders ?? [];
$orderId = $orderId ?? 0;
$order = $order ?? null;
$rulesWithStatus = $rulesWithStatus ?? [];
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h2 class="h5 mb-0">Compliance Input</h2>
        <p class="text-muted small mb-0 mt-1">Select an order and submit compliance status per rule.</p>
    </div>
    <div class="card-body">
        <form method="get" action="" class="mb-4">
            <div class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label for="order_id_select" class="form-label">Order</label>
                    <select class="form-select" id="order_id_select" name="order_id" onchange="this.form.submit()">
                        <option value="">-- Select Order --</option>
                        <?php foreach ($orders as $o): ?>
                            <option value="<?= (int)$o->id ?>" <?= (int)$orderId === (int)$o->id ? 'selected' : '' ?>>
                                <?= htmlspecialchars($o->order_number) ?> — <?= htmlspecialchars($o->order_date) ?> (<?= htmlspecialchars($o->status) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-secondary">Load</button>
                </div>
            </div>
        </form>

        <?php if ($order && !empty($rulesWithStatus)): ?>
            <form method="post" action="">
                <input type="hidden" name="order_id" value="<?= (int)$order->id ?>">
                <p class="text-muted small">Order: <strong><?= htmlspecialchars($order->order_number) ?></strong></p>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Rule</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rulesWithStatus as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['name']) ?></td>
                                    <td><?= htmlspecialchars($r['rule_type']) ?></td>
                                    <td>
                                        <select class="form-select form-select-sm" name="compliance[<?= (int)$r['id'] ?>][status]">
                                            <option value="pending" <?= ($r['compliance_status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
                                            <option value="compliant" <?= ($r['compliance_status'] ?? '') === 'compliant' ? 'selected' : '' ?>>Compliant</option>
                                            <option value="non_compliant" <?= ($r['compliance_status'] ?? '') === 'non_compliant' ? 'selected' : '' ?>>Non-compliant</option>
                                            <option value="waived" <?= ($r['compliance_status'] ?? '') === 'waived' ? 'selected' : '' ?>>Waived</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm" name="compliance[<?= (int)$r['id'] ?>][notes]" value="<?= htmlspecialchars($r['notes'] ?? '') ?>" placeholder="Notes">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-primary">Save Compliance</button>
            </form>
        <?php elseif ($orderId > 0 && empty($rulesWithStatus)): ?>
            <p class="text-muted">No required compliance rules defined, or order not found.</p>
        <?php else: ?>
            <p class="text-muted">Select an order above to manage compliance.</p>
        <?php endif; ?>
    </div>
</div>
