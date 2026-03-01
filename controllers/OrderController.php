<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/OrderService.php';
require_once __DIR__ . '/../services/VendorService.php';
require_once __DIR__ . '/../services/CustomerService.php';
require_once __DIR__ . '/../services/ProductService.php';

/**
 * Order creation with multi-row items (transaction: orders + order_items + order_compliance)
 */
class OrderController
{
    private OrderService $orderService;
    private VendorService $vendorService;
    private CustomerService $customerService;
    private ProductService $productService;

    public function __construct()
    {
        $db = getDb();
        $this->orderService = new OrderService($db);
        $this->vendorService = new VendorService($db);
        $this->customerService = new CustomerService($db);
        $this->productService = new ProductService($db);
    }

    public function create(): void
    {
        $vendors = $this->vendorService->getAllVendors();
        $customers = $this->customerService->getAll();
        $products = $this->productService->getAll();
        $complianceRules = $this->orderService->getComplianceRulesForOrder(null);
        $flashMessage = $_SESSION['flash_message'] ?? null;
        $flashType = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $vendorId = (int) ($_POST['vendor_id'] ?? 0);
            $customerId = (int) ($_POST['customer_id'] ?? 0);
            $regionId = (int) ($_POST['region_id'] ?? 0);
            $orderDate = trim($_POST['order_date'] ?? date('Y-m-d'));
            $ruleIds = array_map('intval', $_POST['compliance_rule_ids'] ?? []);
            $items = [];
            if (!empty($_POST['items'])) {
                foreach ($_POST['items'] as $row) {
                    $pid = (int) ($row['product_id'] ?? 0);
                    $qty = (int) ($row['quantity'] ?? 0);
                    if ($pid > 0 && $qty > 0) {
                        $product = $this->productService->getById($pid);
                        $unitPrice = $product ? $product->unit_price : '0';
                        $items[] = ['product_id' => $pid, 'quantity' => $qty, 'unit_price' => $unitPrice];
                    }
                }
            }
            $errors = [];
            if ($vendorId < 1) $errors[] = 'Select a vendor.';
            if ($customerId < 1) $errors[] = 'Select a customer.';
            if ($regionId < 1) $errors[] = 'Select a region.';
            if (empty($items)) $errors[] = 'Add at least one order line.';

            if (!empty($errors)) {
                $content = $this->renderForm($vendors, $customers, $products, $complianceRules, $errors, $_POST);
                $this->outputPage('Create Order', 'order', $content, null, null);
                return;
            }
            try {
                $orderId = $this->orderService->createOrder($vendorId, $customerId, $regionId, $orderDate, $items, $ruleIds);
                $_SESSION['flash_message'] = "Order created successfully (ID: $orderId).";
                $_SESSION['flash_type'] = 'success';
                header('Location: ' . $this->baseUrl() . '?page=order.create');
                exit;
            } catch (Throwable $e) {
                $content = $this->renderForm($vendors, $customers, $products, $complianceRules, ['Error: ' . $e->getMessage()], $_POST);
                $this->outputPage('Create Order', 'order', $content, null, null);
                return;
            }
        }

        $content = $this->renderForm($vendors, $customers, $products, $complianceRules, [], []);
        $this->outputPage('Create Order', 'order', $content, $flashMessage, $flashType);
    }

    private function renderForm(
        array $vendors,
        array $customers,
        array $products,
        array $complianceRules,
        array $errors,
        array $post
    ): string {
        ob_start();
        include __DIR__ . '/../views/orders/create.php';
        return ob_get_clean();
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
