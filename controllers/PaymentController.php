<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/PaymentService.php';
require_once __DIR__ . '/../services/OrderService.php';

/**
 * Record payment (with event_logs audit)
 */
class PaymentController
{
    private PaymentService $paymentService;
    private OrderService $orderService;

    public function __construct()
    {
        $db = getDb();
        $this->paymentService = new PaymentService($db);
        $this->orderService = new OrderService($db);
    }

    public function form(): void
    {
        $orders = $this->orderService->getOrders();
        $flashMessage = $_SESSION['flash_message'] ?? null;
        $flashType = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $amount = trim($_POST['amount'] ?? '');
            $paymentDate = trim($_POST['payment_date'] ?? date('Y-m-d'));
            $paymentMethod = trim($_POST['payment_method'] ?? 'bank_transfer');
            $reference = trim($_POST['reference'] ?? '') ?: null;
            $userRef = trim($_POST['user_ref'] ?? 'system') ?: 'system';
            $errors = [];
            if ($orderId < 1) $errors[] = 'Select an order.';
            if (!is_numeric($amount) || (float) $amount <= 0) $errors[] = 'Valid amount is required.';

            if (empty($errors)) {
                try {
                    $this->paymentService->recordPayment($orderId, $amount, $paymentDate, $paymentMethod, $reference, $userRef);
                    $_SESSION['flash_message'] = 'Payment recorded successfully.';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: ' . $this->baseUrl() . '?page=payment.form');
                    exit;
                } catch (Throwable $e) {
                    $flashMessage = $e->getMessage();
                    $flashType = 'danger';
                }
            } else {
                $flashMessage = implode(' ', $errors);
                $flashType = 'danger';
            }
        }

        ob_start();
        include __DIR__ . '/../views/payments/form.php';
        $content = ob_get_clean();
        $this->outputPage('Record Payment', 'payment', $content, $flashMessage, $flashType);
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
