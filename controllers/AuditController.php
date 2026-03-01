<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../services/AuditService.php';

/**
 * Audit Trail UI - read-only, filterable by user, date, entity, action.
 */
class AuditController
{
    private AuditService $auditService;

    public function __construct()
    {
        $this->auditService = new AuditService(getDb());
    }

    public function trail(): void
    {
        requirePermission('view_audit');
        $userId = !empty($_GET['user_id']) ? (int) $_GET['user_id'] : null;
        $dateFrom = !empty($_GET['date_from']) ? trim($_GET['date_from']) : null;
        $dateTo = !empty($_GET['date_to']) ? trim($_GET['date_to']) : null;
        $entityType = !empty($_GET['entity_type']) ? trim($_GET['entity_type']) : null;
        $action = !empty($_GET['action']) ? trim($_GET['action']) : null;
        $limit = min(500, max(50, (int) ($_GET['limit'] ?? 200)));
        $entries = $this->auditService->getTrail($userId, $dateFrom, $dateTo, $entityType, $action, $limit);
        $pageTitle = 'Audit Trail';
        $currentPage = 'audit';
        $baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
        $content = $this->render($entries, compact('userId', 'dateFrom', 'dateTo', 'entityType', 'action', 'limit'));
        $flashMessage = null;
        $flashType = 'info';
        include __DIR__ . '/../views/layout.php';
    }

    private function render(array $entries, array $filters): string
    {
        ob_start();
        include __DIR__ . '/../views/audit/trail.php';
        return ob_get_clean();
    }
}
