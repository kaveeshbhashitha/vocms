<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/ComplianceService.php';
require_once __DIR__ . '/../services/OrderService.php';

/**
 * Compliance input form - submit compliance data per order/rule
 */
class ComplianceController
{
    private ComplianceService $complianceService;
    private OrderService $orderService;

    public function __construct()
    {
        $db = getDb();
        $this->complianceService = new ComplianceService($db);
        $this->orderService = new OrderService($db);
    }

    public function form(): void
    {
        $orderId = (int) ($_GET['order_id'] ?? $_POST['order_id'] ?? 0);
        $orders = $this->orderService->getOrders();
        $flashMessage = $_SESSION['flash_message'] ?? null;
        $flashType = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);

        $rulesWithStatus = [];
        $order = null;
        if ($orderId > 0) {
            $order = $this->orderService->getOrderById($orderId);
            if ($order) {
                $rulesWithStatus = $this->complianceService->getRulesWithOrderStatus($orderId);
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $orderId > 0) {
            $submissions = $_POST['compliance'] ?? [];
            $errors = [];
            foreach ($submissions as $ruleId => $data) {
                $ruleId = (int) $ruleId;
                $status = $data['status'] ?? '';
                $notes = trim($data['notes'] ?? '');
                if (!in_array($status, ['pending', 'compliant', 'non_compliant', 'waived'], true)) continue;
                try {
                    $this->complianceService->submitCompliance($orderId, $ruleId, $status, $notes ?: null);
                } catch (Throwable $e) {
                    $errors[] = "Rule $ruleId: " . $e->getMessage();
                }
            }
            if (empty($errors)) {
                $_SESSION['flash_message'] = 'Compliance data saved.';
                $_SESSION['flash_type'] = 'success';
                header('Location: ' . $this->baseUrl() . '?page=compliance.form&order_id=' . $orderId);
                exit;
            }
            $rulesWithStatus = $this->complianceService->getRulesWithOrderStatus($orderId);
        }

        ob_start();
        include __DIR__ . '/../views/compliance/form.php';
        $content = ob_get_clean();
        $this->outputPage('Compliance Input', 'compliance', $content, $flashMessage, $flashType);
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
