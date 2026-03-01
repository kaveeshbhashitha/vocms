<?php
$regions = $regions ?? [];
$errors = $errors ?? [];
$post = $post ?? [];
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h2 class="h5 mb-0">Vendor Registration</h2>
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
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Vendor Name</label>
                    <input type="text" class="form-control" id="name" name="name" required
                           value="<?= htmlspecialchars($post['name'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label for="code" class="form-label">Vendor Code</label>
                    <input type="text" class="form-control" id="code" name="code" required
                           placeholder="e.g. VND-004"
                           value="<?= htmlspecialchars($post['code'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required
                           value="<?= htmlspecialchars($post['email'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label for="region_id" class="form-label">Region</label>
                    <select class="form-select" id="region_id" name="region_id" required>
                        <option value="">-- Select Region --</option>
                        <?php foreach ($regions as $r): ?>
                            <option value="<?= (int)$r->id ?>" <?= (int)($post['region_id'] ?? 0) === (int)$r->id ? 'selected' : '' ?>>
                                <?= htmlspecialchars($r->name) ?> (<?= htmlspecialchars($r->code) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Register Vendor</button>
                </div>
            </div>
        </form>
    </div>
</div>
