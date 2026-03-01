<?php
declare(strict_types=1);

/**
 * Product model - master table: products
 */

class Product
{
    public function __construct(
        public int $id,
        public string $name,
        public string $sku,
        public string $unit_price,
        public int $compliance_required,
        public string $created_at
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['name'],
            $row['sku'],
            $row['unit_price'],
            (int) $row['compliance_required'],
            $row['created_at']
        );
    }
}
