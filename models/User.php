<?php
declare(strict_types=1);

/**
 * User model - RBAC users table
 */
class User
{
    public function __construct(
        public int $id,
        public string $username,
        public string $email,
        public ?int $vendor_id,
        public bool $is_active,
        public ?string $last_login_at,
        public string $created_at
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['username'],
            $row['email'],
            isset($row['vendor_id']) && $row['vendor_id'] !== null ? (int) $row['vendor_id'] : null,
            (bool) ($row['is_active'] ?? 1),
            $row['last_login_at'] ?? null,
            $row['created_at'] ?? ''
        );
    }
}
