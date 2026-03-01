<?php
declare(strict_types=1);

/**
 * OrderApproval model - transaction table: order_approvals
 */

class OrderApproval
{
    public function __construct(
        public int $id,
        public int $order_id,
        public string $approver_ref,
        public string $status,
        public ?string $comments,
        public ?string $approved_at,
        public string $created_at,
        public string $updated_at
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['order_id'],
            $row['approver_ref'],
            $row['status'],
            $row['comments'] ?? null,
            $row['approved_at'] ?? null,
            $row['created_at'],
            $row['updated_at']
        );
    }
}
