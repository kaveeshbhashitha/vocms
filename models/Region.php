<?php
declare(strict_types=1);

/**
 * Region model - master table: regions
 */

class Region
{
    public function __construct(
        public int $id,
        public string $name,
        public string $code,
        public string $created_at
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['name'],
            $row['code'],
            $row['created_at'] ?? ''
        );
    }
}
