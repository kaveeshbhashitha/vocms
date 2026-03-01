<?php
declare(strict_types=1);

/**
 * Vendor model - master table: vendors
 */

class Vendor
{
    public function __construct(
        public int $id,
        public string $name,
        public string $code,
        public string $email,
        public int $region_id,
        public string $status,
        public string $created_at,
        public string $updated_at
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['name'],
            $row['code'],
            $row['email'],
            (int) $row['region_id'],
            $row['status'],
            $row['created_at'],
            $row['updated_at']
        );
    }
}
