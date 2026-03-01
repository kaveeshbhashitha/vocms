<?php
declare(strict_types=1);

/**
 * Order model - transaction table: orders
 */

class Order
{
    public function __construct(
        public int $id,
        public string $order_number,
        public int $vendor_id,
        public int $customer_id,
        public int $region_id,
        public string $order_date,
        public string $status,
        public string $total_amount,
        public string $created_at,
        public string $updated_at
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['order_number'],
            (int) $row['vendor_id'],
            (int) $row['customer_id'],
            (int) $row['region_id'],
            $row['order_date'],
            $row['status'],
            $row['total_amount'],
            $row['created_at'],
            $row['updated_at']
        );
    }
}
