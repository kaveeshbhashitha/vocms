<?php
$pending = $pending ?? [];
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h2 class="h5 mb-0">Order Approvals</h2>
        <p class="text-muted small mb-0 mt-1">Approve or reject orders. Actions are logged to event_logs.</p>
    </div>
    <div class="card-body">
        <?php if (empty($pending)): ?>
            <p class="text-muted">No orders pending approval.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending as $o): ?>
                            <tr>
                                <td><?= htmlspecialchars($o->order_number) ?></td>
                                <td><?= htmlspecialchars($o->order_date) ?></td>
                                <td><span class="badge bg-warning"><?= htmlspecialchars($o->status) ?></span></td>
                                <td>$<?= number_format((float)$o->total_amount, 2) ?></td>
                                <td>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Approve this order?');">
                                        <input type="hidden" name="order_id" value="<?= (int)$o->id ?>">
                                        <input type="hidden" name="action" value="approved">
                                        <input type="hidden" name="approver_ref" value="approver@company.com">
                                        <input type="text" name="comments" class="form-control form-control-sm d-inline-block w-auto me-1" placeholder="Comments">
                                        <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                    </form>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Reject this order?');">
                                        <input type="hidden" name="order_id" value="<?= (int)$o->id ?>">
                                        <input type="hidden" name="action" value="rejected">
                                        <input type="hidden" name="approver_ref" value="approver@company.com">
                                        <input type="text" name="comments" class="form-control form-control-sm d-inline-block w-auto me-1" placeholder="Reason">
                                        <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
