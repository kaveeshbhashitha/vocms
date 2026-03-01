<?php
declare(strict_types=1);

/**
 * OrderItem model - transaction table: order_items
 */

class OrderItem
{
    public function __construct(
        public int $id,
        public int $order_id,
        public int $product_id,
        public int $quantity,
        public string $unit_price,
        public string $line_total,
        public string $created_at
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['order_id'],
            (int) $row['product_id'],
            (int) $row['quantity'],
            $row['unit_price'],
            $row['line_total'],
            $row['created_at']
        );
    }
}
