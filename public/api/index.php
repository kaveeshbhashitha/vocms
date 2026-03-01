<?php
/**
 * VOCMS REST API - Token-based read-only endpoints.
 * /api/orders/export, /api/compliance/status
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$root = dirname(dirname(__DIR__));
require_once $root . '/config/env.php';
require_once $root . '/config/database.php';

// CORS optional (for external ERP simulation)
if (isset($_SERVER['HTTP_ORIGIN']) && env('API_CORS', '0') === '1') {
    header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
}

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
}

function getBearerToken(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(\S+)/', $header, $m)) {
        return $m[1];
    }
    return null;
}

function validateToken(PDO $db, string $token): bool
{
    $hash = hash('sha256', $token);
    $stmt = $db->prepare('SELECT 1 FROM api_tokens WHERE token_hash = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())');
    $stmt->execute([$hash]);
    return (bool) $stmt->fetch();
}

$token = getBearerToken();
if ($token === null) {
    jsonResponse(['error' => 'Missing or invalid Authorization: Bearer token'], 401);
}

try {
    $db = getDb();
} catch (Throwable $e) {
    jsonResponse(['error' => 'Service unavailable'], 503);
}

if (!validateToken($db, $token)) {
    jsonResponse(['error' => 'Invalid or expired token'], 403);
}

// Route: /api/orders/export or /api/compliance/status
$path = trim($_GET['path'] ?? $_SERVER['PATH_INFO'] ?? '', '/');
$path = preg_replace('#^api/#', '', $path);

if ($path === 'orders/export') {
    try {
        $stmt = $db->query('SELECT * FROM v_vendor_order_summary ORDER BY order_date DESC LIMIT 500');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        jsonResponse(['data' => $rows, 'source' => 'v_vendor_order_summary']);
    } catch (Throwable $e) {
        jsonResponse(['error' => 'Export failed', 'message' => $e->getMessage()], 500);
    }
}

if ($path === 'compliance/status') {
    try {
        $stmt = $db->query('SELECT * FROM v_order_compliance_status ORDER BY order_date DESC LIMIT 500');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        jsonResponse(['data' => $rows, 'source' => 'v_order_compliance_status']);
    } catch (Throwable $e) {
        jsonResponse(['error' => 'Export failed', 'message' => $e->getMessage()], 500);
    }
}

jsonResponse(['error' => 'Not found', 'allowed' => ['orders/export', 'compliance/status']], 404);
