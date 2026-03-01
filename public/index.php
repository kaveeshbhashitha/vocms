<?php
/**
 * VOCMS - Front controller (single entry point)
 * Routes: ?page=dashboard | vendor.register | order.create | compliance.form | approval.list | payment.form
 */

declare(strict_types=1);

session_start();

// Bootstrap: project root is parent of public/
$root = dirname(__DIR__);
require_once $root . '/config/env.php';
require_once $root . '/config/database.php';
require_once $root . '/config/app.php';
require_once $root . '/config/auth_bootstrap.php';

$page = $_GET['page'] ?? 'dashboard';
$page = preg_replace('/[^a-z_.]/', '', $page) ?: 'dashboard';

// Route to controller action
switch ($page) {
    case 'login':
        require_once $root . '/controllers/AuthController.php';
        (new AuthController())->loginForm();
        break;
    case 'login.do':
        require_once $root . '/controllers/AuthController.php';
        (new AuthController())->login();
        break;
    case 'logout':
        require_once $root . '/controllers/AuthController.php';
        (new AuthController())->logout();
        break;
    case 'dashboard':
        require_once $root . '/controllers/DashboardController.php';
        (new DashboardController())->index();
        break;
    case 'vendor.register':
        require_once $root . '/controllers/VendorController.php';
        (new VendorController())->register();
        break;
    case 'order.create':
        require_once $root . '/controllers/OrderController.php';
        (new OrderController())->create();
        break;
    case 'compliance.form':
        require_once $root . '/controllers/ComplianceController.php';
        (new ComplianceController())->form();
        break;
    case 'approval.list':
        require_once $root . '/controllers/ApprovalController.php';
        (new ApprovalController())->list();
        break;
    case 'payment.form':
        require_once $root . '/controllers/PaymentController.php';
        (new PaymentController())->form();
        break;
    case 'analytics.dashboard':
        require_once $root . '/controllers/AnalyticsController.php';
        (new AnalyticsController())->dashboard();
        break;
    case 'audit.trail':
        require_once $root . '/controllers/AuditController.php';
        (new AuditController())->trail();
        break;
    case 'bulk.upload':
        require_once $root . '/controllers/BulkController.php';
        (new BulkController())->uploadForm();
        break;
    default:
        header('Location: ' . (rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/') ?: '/') . '?page=dashboard');
        exit;
}
