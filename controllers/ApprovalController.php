<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/ApprovalService.php';
require_once __DIR__ . '/../services/OrderService.php';

/**
 * Approval screen - approve or reject orders (with event_logs)
 */
class ApprovalController
{
    private ApprovalService $approvalService;
    private OrderService $orderService;

    public function __construct()
    {
        $db = getDb();
        $this->approvalService = new ApprovalService($db);
        $this->orderService = new OrderService($db);
    }

    public function list(): void
    {
        $pending = $this->approvalService->getOrdersPendingApproval();
        $flashMessage = $_SESSION['flash_message'] ?? null;
        $flashType = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $action = $_POST['action'] ?? '';
            $comments = trim($_POST['comments'] ?? '');
            $approverRef = trim($_POST['approver_ref'] ?? 'approver@company.com');
            if ($orderId > 0 && in_array($action, ['approved', 'rejected'], true)) {
                try {
                    $this->approvalService->setApprovalStatus($orderId, $action, $approverRef, $comments ?: null);
                    $_SESSION['flash_message'] = "Order #$orderId has been $action.";
                    $_SESSION['flash_type'] = 'success';
                    header('Location: ' . $this->baseUrl() . '?page=approval.list');
                    exit;
                } catch (Throwable $e) {
                    $flashMessage = $e->getMessage();
                    $flashType = 'danger';
                }
            }
        }

        ob_start();
        include __DIR__ . '/../views/approvals/list.php';
        $content = ob_get_clean();
        $this->outputPage('Order Approvals', 'approval', $content, $flashMessage, $flashType);
    }

    private function outputPage(string $title, string $current, string $content, ?string $flashMessage, ?string $flashType): void
    {
        $pageTitle = $title;
        $currentPage = $current;
        $baseUrl = $this->baseUrl();
        $flashMessage = $flashMessage ?? null;
        $flashType = $flashType ?? 'info';
        include __DIR__ . '/../views/layout.php';
    }

    private function baseUrl(): string
    {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        return rtrim(dirname($script), '/');
    }
}
