<?php
declare(strict_types=1);

/**
 * OrderCompliance model - transaction table: order_compliance
 */

class OrderCompliance
{
    public function __construct(
        public int $id,
        public int $order_id,
        public int $compliance_rule_id,
        public string $status,
        public ?string $submitted_at,
        public ?string $notes,
        public string $created_at,
        public string $updated_at
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['order_id'],
            (int) $row['compliance_rule_id'],
            $row['status'],
            $row['submitted_at'] ?? null,
            $row['notes'] ?? null,
            $row['created_at'],
            $row['updated_at']
        );
    }
}
