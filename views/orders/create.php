<?php
$vendors = $vendors ?? [];
$customers = $customers ?? [];
$products = $products ?? [];
$complianceRules = $complianceRules ?? [];
$errors = $errors ?? [];
$post = $post ?? [];
$regions = []; // we need regions for dropdown - get from first vendor or pass from controller
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h2 class="h5 mb-0">Create Order</h2>
        <p class="text-muted small mb-0 mt-1">Orders, items, and compliance entries are created in a single transaction.</p>
    </div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="post" action="">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="vendor_id" class="form-label">Vendor</label>
                    <select class="form-select" id="vendor_id" name="vendor_id" required>
                        <option value="">-- Select Vendor --</option>
                        <?php foreach ($vendors as $v): ?>
                            <option value="<?= (int)$v->id ?>" data-region="<?= (int)$v->region_id ?>"
                                <?= (int)($post['vendor_id'] ?? 0) === (int)$v->id ? 'selected' : '' ?>>
                                <?= htmlspecialchars($v->name) ?> (<?= htmlspecialchars($v->code) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="customer_id" class="form-label">Customer</label>
                    <select class="form-select" id="customer_id" name="customer_id" required>
                        <option value="">-- Select Customer --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int)$c->id ?>" data-region="<?= (int)$c->region_id ?>"
                                <?= (int)($post['customer_id'] ?? 0) === (int)$c->id ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c->name) ?> (<?= htmlspecialchars($c->code) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="region_id" class="form-label">Region</label>
                    <select class="form-select" id="region_id" name="region_id" required>
                        <?php
                        $regionId = (int)($post['region_id'] ?? 0);
                        $regionOptions = [1 => 'North America (NA)', 2 => 'Europe (EU)', 3 => 'Asia Pacific (APAC)'];
                        foreach ($regionOptions as $rid => $label): ?>
                            <option value="<?= $rid ?>" <?= $regionId === $rid ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="order_date" class="form-label">Order Date</label>
                    <input type="date" class="form-control" id="order_date" name="order_date" required
                           value="<?= htmlspecialchars($post['order_date'] ?? date('Y-m-d')) ?>">
                </div>
            </div>

            <h6 class="border-bottom pb-2">Order Items</h6>
            <div id="order-items">
                <div class="row g-2 align-items-end item-row">
                    <div class="col-md-5">
                        <label class="form-label small">Product</label>
                        <select class="form-select form-select-sm" name="items[0][product_id]">
                            <option value="">-- Select --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= (int)$p->id ?>" data-price="<?= htmlspecialchars($p->unit_price) ?>">
                                    <?= htmlspecialchars($p->name) ?> (<?= htmlspecialchars($p->sku) ?>) - $<?= htmlspecialchars($p->unit_price) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Qty</label>
                        <input type="number" class="form-control form-control-sm" name="items[0][quantity]" min="1" value="1">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-outline-danger btn-sm remove-row">Remove</button>
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm mt-2" id="add-row">+ Add line</button>

            <h6 class="border-bottom pb-2 mt-4">Compliance Rules (optional)</h6>
            <p class="text-muted small">Select rules to attach to this order. Entries will be created as pending.</p>
            <div class="row g-2">
                <?php foreach ($complianceRules as $cr): ?>
                    <div class="col-12 col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="compliance_rule_ids[]" value="<?= (int)$cr->id ?>" id="rule_<?= (int)$cr->id ?>">
                            <label class="form-check-label" for="rule_<?= (int)$cr->id ?>">
                                <?= htmlspecialchars($cr->name) ?> (<?= htmlspecialchars($cr->rule_type) ?>)
                            </label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Create Order</button>
            </div>
        </form>
    </div>
</div>
<script>
(function() {
    var itemIndex = 0;
    document.getElementById('add-row').onclick = function() {
        itemIndex++;
        var firstRow = document.querySelector('.item-row');
        var newRow = firstRow.cloneNode(true);
        newRow.classList.add('mt-2');
        newRow.querySelector('select[name="items[0][product_id]"]').setAttribute('name', 'items[' + itemIndex + '][product_id]');
        newRow.querySelector('input[name="items[0][quantity]"]').setAttribute('name', 'items[' + itemIndex + '][quantity]');
        newRow.querySelector('input[name="items[0][quantity]"]').value = '1';
        newRow.querySelector('.remove-row').onclick = function() { this.closest('.item-row').remove(); };
        document.getElementById('order-items').appendChild(newRow);
    };
    document.querySelectorAll('.remove-row').forEach(function(btn) {
        btn.onclick = function() { this.closest('.item-row').remove(); };
    });
})();
</script>
