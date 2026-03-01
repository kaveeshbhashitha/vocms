<?php
/**
 * VOCMS - Optional auth gate. When ENABLE_RBAC=1, require login for protected routes.
 * When unset or 0, existing behavior is preserved (no login required).
 */

declare(strict_types=1);

if (!function_exists('env')) {
    return;
}
if (env('ENABLE_RBAC', '0') !== '1') {
    return;
}

$root = dirname(__DIR__);
require_once $root . '/config/database.php';
require_once $root . '/services/AuthService.php';

$auth = new AuthService(getDb());
$page = $_GET['page'] ?? '';

$allowed = ['login', 'login.do'];
if (!in_array($page, $allowed, true) && !$auth->isLoggedIn()) {
    header('Location: ' . (rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/') ?: '/') . '?page=login');
    exit;
}
