<?php $result = $result ?? null; ?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h2 class="h5 mb-0">Bulk Order Upload</h2>
        <p class="text-muted small mb-0 mt-1">Upload CSV: vendor_code, customer_code, order_date, product_sku, quantity. One row per line item; same vendor+customer+date = one order.</p>
    </div>
    <div class="card-body">
        <?php if ($result !== null): ?>
            <div class="alert alert-<?= ($result['failed'] ?? 0) > 0 ? 'warning' : 'success' ?>">
                <strong>Created:</strong> <?= (int)($result['success'] ?? 0) ?> order(s).
                <?php if (!empty($result['failed'])): ?>
                    <strong>Failed:</strong> <?= (int)$result['failed'] ?>.
                <?php endif; ?>
            </div>
            <?php if (!empty($result['errors'])): ?>
                <ul class="small text-danger">
                    <?php foreach (array_slice($result['errors'], 0, 20) as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                    <?php if (count($result['errors']) > 20): ?>
                        <li>... and <?= count($result['errors']) - 20 ?> more.</li>
                    <?php endif; ?>
                </ul>
            <?php endif; ?>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="csv_file" class="form-label">CSV file</label>
                <input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv" required>
            </div>
            <button type="submit" class="btn btn-primary">Upload &amp; Create Orders</button>
        </form>
        <hr>
        <p class="small text-muted mb-0">Example CSV header: vendor_code,customer_code,order_date,product_sku,quantity</p>
        <p class="small text-muted">Example row: VND-001,CUST-001,2024-03-01,WGT-A,10</p>
    </div>
</div>
