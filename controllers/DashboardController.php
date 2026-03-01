<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/DashboardService.php';

/**
 * Dashboard - reads ONLY from MySQL views (v_vendor_order_summary, v_order_compliance_status, v_vendor_revenue_analytics)
 */
class DashboardController
{
    private DashboardService $dashboardService;

    public function __construct()
    {
        $this->dashboardService = new DashboardService(getDb());
    }

    public function index(): void
    {
        $vendorId = function_exists('getAuth') && getAuth() ? getAuth()->getCurrentVendorId() : null;
        $orderSummary = $this->dashboardService->getVendorOrderSummary($vendorId);
        $complianceStatus = $this->dashboardService->getOrderComplianceStatus($vendorId);
        $revenueAnalytics = $this->dashboardService->getVendorRevenueAnalytics($vendorId);

        ob_start();
        include __DIR__ . '/../views/dashboard/index.php';
        $content = ob_get_clean();

        $pageTitle = 'Dashboard';
        $currentPage = 'dashboard';
        $baseUrl = $this->baseUrl();
        $flashMessage = null;
        $flashType = 'info';
        include __DIR__ . '/../views/layout.php';
    }

    private function baseUrl(): string
    {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        return rtrim(dirname($script), '/');
    }
}
