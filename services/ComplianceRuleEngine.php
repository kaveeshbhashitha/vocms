<?php
declare(strict_types=1);

/**
 * Dynamic compliance rule engine: evaluate rule_expression during order creation.
 * Rules with severity HIGH and auto_block=1 block the order. No hard-coded logic.
 */
class ComplianceRuleEngine
{
    public function __construct(private PDO $db) {}

    /**
     * Fetch all active rules that apply (required=1, optionally product-scoped).
     * @return array[]
     */
    public function getRulesForEvaluation(?int $productId = null): array
    {
        $sql = 'SELECT id, name, rule_type, rule_expression, severity, auto_block, required, product_id
                FROM compliance_rules WHERE required = 1 AND (product_id IS NULL OR product_id = ?) ORDER BY id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$productId ?? 0]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $productId ? $rows : array_filter($rows, fn($r) => $r['product_id'] === null || (int)$r['product_id'] === $productId);
    }

    /**
     * Evaluate a single rule against order context.
     * rule_expression: simple format e.g. "order_total_gt:1000" or "product_required:1" or empty (always pass).
     * Returns ['passed' => bool, 'blocking' => bool when severity HIGH and auto_block=1].
     */
    public function evaluateRule(array $rule, array $context): array
    {
        $expression = $rule['rule_expression'] ?? '';
        $severity = $rule['severity'] ?? 'MEDIUM';
        $autoBlock = !empty($rule['auto_block']);
        $blocking = ($severity === 'HIGH' && $autoBlock);

        if ($expression === '' || $expression === null) {
            return ['passed' => true, 'blocking' => false, 'message' => null];
        }

        $passed = $this->evaluateExpression($expression, $context);
        return [
            'passed' => $passed,
            'blocking' => !$passed && $blocking,
            'message' => $passed ? null : ('Rule failed: ' . ($rule['name'] ?? '')),
        ];
    }

    /**
     * Simple expression evaluator. Supports:
     * - order_total_gt:N (order total must be > N)
     * - order_total_lt:N
     * - product_required:productId (context must have this product in items)
     */
    private function evaluateExpression(string $expression, array $context): bool
    {
        $parts = explode(':', $expression, 2);
        $op = trim($parts[0] ?? '');
        $val = trim($parts[1] ?? '');

        switch ($op) {
            case 'order_total_gt':
                return (float)($context['order_total'] ?? 0) > (float)$val;
            case 'order_total_lt':
                return (float)($context['order_total'] ?? 0) < (float)$val;
            case 'product_required':
                $productIds = $context['product_ids'] ?? [];
                return in_array((int)$val, $productIds, true);
            default:
                return true;
        }
    }

    /**
     * Evaluate all applicable rules for an order (before or after create). Returns list of failures; any HIGH+auto_block blocks.
     */
    public function evaluateForOrder(float $orderTotal, array $productIds, ?int $productIdScope = null): array
    {
        $context = ['order_total' => $orderTotal, 'product_ids' => $productIds];
        $rules = $this->getRulesForEvaluation($productIdScope);
        $failures = [];
        $blocking = false;
        foreach ($rules as $rule) {
            $result = $this->evaluateRule($rule, $context);
            if (!$result['passed']) {
                $failures[] = ['rule' => $rule, 'message' => $result['message']];
                if ($result['blocking']) {
                    $blocking = true;
                }
            }
        }
        return ['failures' => $failures, 'blocking' => $blocking];
    }
}
