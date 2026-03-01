<?php
declare(strict_types=1);

/**
 * Payment model - transaction table: payments
 */

class Payment
{
    public function __construct(
        public int $id,
        public int $order_id,
        public string $amount,
        public string $payment_date,
        public string $payment_method,
        public ?string $reference,
        public string $created_at
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['order_id'],
            $row['amount'],
            $row['payment_date'],
            $row['payment_method'],
            $row['reference'] ?? null,
            $row['created_at']
        );
    }
}
