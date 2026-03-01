<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../services/DashboardService.php';

/**
 * Advanced Analytics - reads ONLY from views (v_order_sla_breaches, v_compliance_risk_summary, v_vendor_performance).
 */
class AnalyticsController
{
    private DashboardService $dashboardService;

    public function __construct()
    {
        $this->dashboardService = new DashboardService(getDb());
    }

    public function dashboard(): void
    {
        requirePermission('view_analytics');
        $slaBreaches = $this->dashboardService->getOrderSlaBreaches();
        $complianceRisk = $this->dashboardService->getComplianceRiskSummary();
        $vendorPerf = $this->dashboardService->getVendorPerformance();
        $pageTitle = 'Analytics';
        $currentPage = 'analytics';
        $baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
        ob_start();
        include __DIR__ . '/../views/analytics/dashboard.php';
        $content = ob_get_clean();
        $flashMessage = null;
        $flashType = 'info';
        include __DIR__ . '/../views/layout.php';
    }
}
