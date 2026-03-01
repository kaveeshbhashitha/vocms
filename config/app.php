<?php
/**
 * VOCMS - Application helpers. getAuth() for RBAC (available when DB and AuthService exist).
 */

declare(strict_types=1);

function getAuth(): ?AuthService
{
    static $auth = null;
    if ($auth === null && function_exists('getDb')) {
        require_once dirname(__DIR__) . '/services/AuthService.php';
        $auth = new AuthService(getDb());
    }
    return $auth;
}

function requirePermission(string $permission): void
{
    if (!function_exists('env') || env('ENABLE_RBAC', '0') !== '1') {
        return;
    }
    $auth = getAuth();
    if ($auth === null || $auth->hasPermission($permission)) {
        return;
    }
    header('HTTP/1.1 403 Forbidden');
    echo 'Access denied.';
    exit;
}

function requireLogin(): void
{
    if (env('ENABLE_RBAC', '0') !== '1') {
        return;
    }
    $auth = getAuth();
    if ($auth !== null && !$auth->isLoggedIn()) {
        header('Location: ' . (rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/') ?: '/') . '?page=login');
        exit;
    }
}
