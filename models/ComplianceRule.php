<?php
declare(strict_types=1);

/**
 * ComplianceRule model - master table: compliance_rules
 */

class ComplianceRule
{
    public function __construct(
        public int $id,
        public string $name,
        public string $rule_type,
        public ?int $product_id,
        public ?string $description,
        public int $required,
        public string $created_at
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['name'],
            $row['rule_type'],
            isset($row['product_id']) ? (int) $row['product_id'] : null,
            $row['description'] ?? null,
            (int) ($row['required'] ?? 1),
            $row['created_at'] ?? ''
        );
    }
}
