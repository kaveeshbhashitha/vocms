<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/OrderItem.php';
require_once __DIR__ . '/../models/OrderCompliance.php';
require_once __DIR__ . '/../models/ComplianceRule.php';
require_once __DIR__ . '/ApprovalStageService.php';

/**
 * Order creation with transaction: orders + order_items + order_compliance
 * All inserts happen in a single PDO transaction (commit/rollback).
 */
class OrderService
{
    public function __construct(private PDO $db) {}

    /** @return Order|null Optional vendor_id: when set, returns null if order belongs to another vendor (RBAC). */
    public function getOrderById(int $id, ?int $vendorId = null): ?Order
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ?' . ($vendorId !== null ? ' AND vendor_id = ?' : ''));
        $stmt->execute($vendorId !== null ? [$id, $vendorId] : [$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Order::fromRow($row) : null;
    }

    /** @return Order[] Optional vendor_id scope for RBAC (VENDOR role sees only own orders). */
    public function getOrders(?int $vendorId = null): array
    {
        if ($vendorId !== null) {
            $stmt = $this->db->prepare('SELECT * FROM orders WHERE vendor_id = ? ORDER BY created_at DESC');
            $stmt->execute([$vendorId]);
        } else {
            $stmt = $this->db->query('SELECT * FROM orders ORDER BY created_at DESC');
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Order::class, 'fromRow'], $rows);
    }

    /**
     * Generate next order number (e.g. ORD-2024-004)
     */
    public function generateOrderNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare(
            "SELECT MAX(CAST(SUBSTRING(order_number, 10) AS UNSIGNED)) FROM orders WHERE order_number LIKE ?"
        );
        $stmt->execute(["ORD-{$year}-%"]);
        $max = $stmt->fetchColumn();
        $next = ($max ?? 0) + 1;
        return sprintf('ORD-%s-%03d', $year, $next);
    }

    /**
     * Create order with items and compliance entries in a single transaction.
     * $items: array of ['product_id' => int, 'quantity' => int, 'unit_price' => string|float]
     * $complianceRuleIds: array of compliance_rule ids to create pending entries for
     */
    public function createOrder(
        int $vendorId,
        int $customerId,
        int $regionId,
        string $orderDate,
        array $items,
        array $complianceRuleIds = []
    ): int {
        $this->db->beginTransaction();
        try {
            $orderNumber = $this->generateOrderNumber();
            $totalAmount = '0.00';

            $stmtOrder = $this->db->prepare(
                'INSERT INTO orders (order_number, vendor_id, customer_id, region_id, order_date, status, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtOrder->execute([$orderNumber, $vendorId, $customerId, $regionId, $orderDate, 'draft', $totalAmount]);
            $orderId = (int) $this->db->lastInsertId();

            $stmtItem = $this->db->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($items as $item) {
                $qty = (int) $item['quantity'];
                $price = (string) $item['unit_price'];
                $lineTotal = number_format((float) $price * $qty, 2, '.', '');
                $stmtItem->execute([$orderId, (int) $item['product_id'], $qty, $price, $lineTotal]);
                $totalAmount = number_format((float) $totalAmount + (float) $lineTotal, 2, '.', '');
            }

            $this->db->prepare('UPDATE orders SET total_amount = ? WHERE id = ?')->execute([$totalAmount, $orderId]);

            $stmtCompliance = $this->db->prepare(
                'INSERT INTO order_compliance (order_id, compliance_rule_id, status) VALUES (?, ?, ?)'
            );
            foreach ($complianceRuleIds as $ruleId) {
                $stmtCompliance->execute([$orderId, (int) $ruleId, 'pending']);
            }

            // Multi-stage approval: create one row per stage if stages exist; else legacy single row
            try {
                $stageService = new ApprovalStageService($this->db);
                $stages = $stageService->getActiveStages();
                if (!empty($stages)) {
                    $stageService->createApprovalStagesForOrder($orderId);
                } else {
                    throw new RuntimeException('No stages');
                }
            } catch (Throwable $e) {
                $stmtApproval = $this->db->prepare(
                    'INSERT INTO order_approvals (order_id, approver_ref, status) VALUES (?, ?, ?)'
                );
                $stmtApproval->execute([$orderId, 'system', 'pending']);
            }

            $this->db->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** @return ComplianceRule[] */
    public function getComplianceRulesForOrder(?int $productId = null): array
    {
        $sql = 'SELECT * FROM compliance_rules WHERE required = 1';
        $params = [];
        if ($productId !== null) {
            $sql .= ' AND (product_id IS NULL OR product_id = ?)';
            $params[] = $productId;
        }
        $sql .= ' ORDER BY name';
        $stmt = $params ? $this->db->prepare($sql) : $this->db->query($sql);
        if ($params) {
            $stmt->execute($params);
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([ComplianceRule::class, 'fromRow'], $rows);
    }
}
