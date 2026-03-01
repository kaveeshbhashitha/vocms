<?php
declare(strict_types=1);

/**
 * EventLog model - audit table: event_logs
 */

class EventLog
{
    public function __construct(
        public int $id,
        public string $entity_type,
        public int $entity_id,
        public string $action,
        public ?string $user_ref,
        public ?string $details,
        public string $created_at
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['entity_type'],
            (int) $row['entity_id'],
            $row['action'],
            $row['user_ref'] ?? null,
            isset($row['details']) ? (is_string($row['details']) ? $row['details'] : json_encode($row['details'])) : null,
            $row['created_at']
        );
    }
}
