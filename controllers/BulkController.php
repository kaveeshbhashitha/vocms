<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../services/OrderService.php';
require_once __DIR__ . '/../services/ApprovalService.php';
require_once __DIR__ . '/../services/VendorService.php';
require_once __DIR__ . '/../services/CustomerService.php';
require_once __DIR__ . '/../services/ProductService.php';

/**
 * Bulk operations: CSV order upload, bulk approval. Uses transactions; partial failure reported per row.
 */
class BulkController
{
    private OrderService $orderService;
    private ApprovalService $approvalService;
    private VendorService $vendorService;
    private CustomerService $customerService;
    private ProductService $productService;

    public function __construct()
    {
        $db = getDb();
        $this->orderService = new OrderService($db);
        $this->approvalService = new ApprovalService($db);
        $this->vendorService = new VendorService($db);
        $this->customerService = new CustomerService($db);
        $this->productService = new ProductService($db);
    }

    public function uploadForm(): void
    {
        requirePermission('bulk_operations');
        $result = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['csv_file']['tmp_name'])) {
            $result = $this->processCsvUpload($_FILES['csv_file']);
        }
        $pageTitle = 'Bulk Order Upload';
        $currentPage = 'bulk';
        $baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
        ob_start();
        include __DIR__ . '/../views/bulk/upload.php';
        $content = ob_get_clean();
        $flashMessage = null;
        $flashType = 'info';
        include __DIR__ . '/../views/layout.php';
    }

    /**
     * CSV format: vendor_code, customer_code, order_date, product_sku, quantity
     * One row per line item; same order_number grouped by vendor,customer,date.
     */
    private function processCsvUpload(array $file): array
    {
        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) {
            return ['success' => 0, 'failed' => 0, 'errors' => ['Could not read file']];
        }
        $header = fgetcsv($handle);
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($header ?: [], $row) ?: $row;
        }
        fclose($handle);
        $errors = [];
        $created = 0;
        $failed = 0;
        $vendors = $this->indexByCode($this->vendorService->getAllVendors(), 'code');
        $customers = $this->indexByCode($this->customerService->getAll(), 'code');
        $products = $this->indexBySku();
        $grouped = $this->groupCsvRowsByOrder($rows);
        foreach ($grouped as $key => $lines) {
            try {
                $first = $lines[0];
                $vendorId = $vendors[$first['vendor_code'] ?? ''] ?? null;
                $customerId = $customers[$first['customer_code'] ?? ''] ?? null;
                if (!$vendorId || !$customerId) {
                    $errors[] = "Row: vendor or customer not found for " . ($first['vendor_code'] ?? '') . '/' . ($first['customer_code'] ?? '');
                    $failed++;
                    continue;
                }
                $regionId = $vendorId ? (int)$this->getVendorRegionId($vendorId) : 1;
                $items = [];
                foreach ($lines as $line) {
                    $sku = $line['product_sku'] ?? '';
                    $qty = (int)($line['quantity'] ?? 0);
                    $product = $products[$sku] ?? null;
                    if (!$product || $qty < 1) {
                        $errors[] = "Row: invalid product or qty: $sku / $qty";
                        continue;
                    }
                    $items[] = ['product_id' => (int)$product['id'], 'quantity' => $qty, 'unit_price' => $product['unit_price']];
                }
                if (empty($items)) {
                    $failed++;
                    continue;
                }
                $orderId = $this->orderService->createOrder(
                    (int)$vendorId,
                    (int)$customerId,
                    $regionId,
                    $first['order_date'] ?? date('Y-m-d'),
                    $items,
                    []
                );
                $created++;
            } catch (Throwable $e) {
                $errors[] = 'Order ' . ($key ?? '') . ': ' . $e->getMessage();
                $failed++;
            }
        }
        return ['success' => $created, 'failed' => $failed, 'errors' => $errors];
    }

    private function getVendorRegionId(int $vendorId): int
    {
        $stmt = getDb()->prepare('SELECT region_id FROM vendors WHERE id = ?');
        $stmt->execute([$vendorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['region_id'] ?? 1);
    }

    private function indexBySku(): array
    {
        $out = [];
        foreach ($this->productService->getAll() as $p) {
            $out[$p->sku] = ['id' => $p->id, 'unit_price' => $p->unit_price];
        }
        return $out;
    }

    private function indexByCode(array $list, string $codeProp): array
    {
        $out = [];
        foreach ($list as $e) {
            $code = $e->$codeProp ?? '';
            $out[$code] = $e->id;
        }
        return $out;
    }

    /** Group CSV rows by vendor_code, customer_code, order_date so one order = one group of lines */
    private function groupCsvRowsByOrder(array $rows): array
    {
        $grouped = [];
        foreach ($rows as $r) {
            $key = trim($r['vendor_code'] ?? '') . '|' . trim($r['customer_code'] ?? '') . '|' . trim($r['order_date'] ?? '');
            if ($key !== '||') {
                $grouped[$key][] = $r;
            }
        }
        return $grouped;
    }
}
