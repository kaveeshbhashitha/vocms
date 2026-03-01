<?php
$orders = $orders ?? [];
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h2 class="h5 mb-0">Record Payment</h2>
        <p class="text-muted small mb-0 mt-1">Payments are logged to event_logs for audit.</p>
    </div>
    <div class="card-body">
        <form method="post" action="">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="order_id" class="form-label">Order</label>
                    <select class="form-select" id="order_id" name="order_id" required>
                        <option value="">-- Select Order --</option>
                        <?php foreach ($orders as $o): ?>
                            <option value="<?= (int)$o->id ?>">
                                <?= htmlspecialchars($o->order_number) ?> — $<?= number_format((float)$o->total_amount, 2) ?> (<?= htmlspecialchars($o->status) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="amount" class="form-label">Amount</label>
                    <input type="number" step="0.01" min="0.01" class="form-control" id="amount" name="amount" required placeholder="0.00">
                </div>
                <div class="col-md-3">
                    <label for="payment_date" class="form-label">Payment Date</label>
                    <input type="date" class="form-control" id="payment_date" name="payment_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="payment_method" class="form-label">Payment Method</label>
                    <select class="form-select" id="payment_method" name="payment_method">
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="check">Check</option>
                        <option value="card">Card</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="reference" class="form-label">Reference (optional)</label>
                    <input type="text" class="form-control" id="reference" name="reference" placeholder="e.g. PAY-REF-003">
                </div>
                <div class="col-12">
                    <input type="hidden" name="user_ref" value="finance@company.com">
                    <button type="submit" class="btn btn-primary">Record Payment</button>
                </div>
            </div>
        </form>
    </div>
</div>
