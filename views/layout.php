<?php
$pageTitle = $pageTitle ?? 'VOCMS';
$currentPage = $currentPage ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | Vendor Order & Compliance Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="<?= $baseUrl ?? '' ?>?page=dashboard">VOCMS</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="<?= $baseUrl ?? '' ?>?page=dashboard">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage === 'analytics' ? 'active' : '' ?>" href="<?= $baseUrl ?? '' ?>?page=analytics.dashboard">Analytics</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage === 'vendor' ? 'active' : '' ?>" href="<?= $baseUrl ?? '' ?>?page=vendor.register">Vendor Registration</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage === 'order' ? 'active' : '' ?>" href="<?= $baseUrl ?? '' ?>?page=order.create">Create Order</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage === 'compliance' ? 'active' : '' ?>" href="<?= $baseUrl ?? '' ?>?page=compliance.form">Compliance</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage === 'approval' ? 'active' : '' ?>" href="<?= $baseUrl ?? '' ?>?page=approval.list">Approvals</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage === 'payment' ? 'active' : '' ?>" href="<?= $baseUrl ?? '' ?>?page=payment.form">Record Payment</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage === 'audit' ? 'active' : '' ?>" href="<?= $baseUrl ?? '' ?>?page=audit.trail">Audit Trail</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage === 'bulk' ? 'active' : '' ?>" href="<?= $baseUrl ?? '' ?>?page=bulk.upload">Bulk Operations</a></li>
            </ul>
            <ul class="navbar-nav">
                <?php if (function_exists('getAuth') && getAuth() && getAuth()->isLoggedIn()): ?>
                    <li class="nav-item"><span class="nav-link text-light"><?= htmlspecialchars(getAuth()->getCurrentUser()?->username ?? '') ?></span></li>
                    <li class="nav-item"><a class="nav-link" href="<?= $baseUrl ?? '' ?>?page=logout">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= $baseUrl ?? '' ?>?page=login">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container py-4">
    <?php if (!empty($flashMessage)): ?>
        <div class="alert alert-<?= htmlspecialchars($flashType ?? 'info') ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($flashMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?= $content ?? '' ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
