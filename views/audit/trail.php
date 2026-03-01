<?php
$entries = $entries ?? [];
$userId = $filters['userId'] ?? null;
$dateFrom = $filters['dateFrom'] ?? null;
$dateTo = $filters['dateTo'] ?? null;
$entityType = $filters['entityType'] ?? null;
$action = $filters['action'] ?? null;
$limit = $filters['limit'] ?? 200;
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h2 class="h5 mb-0">Audit Trail</h2>
        <span class="text-muted small">Read-only • Enterprise traceability</span>
    </div>
    <div class="card-body">
        <form method="get" class="row g-2 mb-4">
            <input type="hidden" name="page" value="audit.trail">
            <div class="col-md-2">
                <label class="form-label small">Entity type</label>
                <select name="entity_type" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="order" <?= $entityType === 'order' ? 'selected' : '' ?>>order</option>
                    <option value="vendor" <?= $entityType === 'vendor' ? 'selected' : '' ?>>vendor</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Action</label>
                <input type="text" name="action" class="form-control form-control-sm" placeholder="e.g. approval_approved" value="<?= htmlspecialchars($action ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Date from</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($dateFrom ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Date to</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($dateTo ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Limit</label>
                <select name="limit" class="form-select form-select-sm">
                    <option value="50" <?= (int)$limit === 50 ? 'selected' : '' ?>>50</option>
                    <option value="200" <?= (int)$limit === 200 ? 'selected' : '' ?>>200</option>
                    <option value="500" <?= (int)$limit === 500 ? 'selected' : '' ?>>500</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Time</th>
                        <th>Entity</th>
                        <th>ID</th>
                        <th>Action</th>
                        <th>User ref</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $e): ?>
                        <tr>
                            <td><?= htmlspecialchars($e['created_at'] ?? '') ?></td>
                            <td><?= htmlspecialchars($e['entity_type'] ?? '') ?></td>
                            <td><?= (int)($e['entity_id'] ?? 0) ?></td>
                            <td><?= htmlspecialchars($e['action'] ?? '') ?></td>
                            <td><?= htmlspecialchars($e['user_ref'] ?? '') ?></td>
                            <td class="small"><?= htmlspecialchars(is_string($e['details'] ?? '') ? $e['details'] : json_encode($e['details'] ?? [])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($entries)): ?>
                        <tr><td colspan="6" class="text-muted">No audit entries match the filter.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
