<?php
declare(strict_types=1);

/**
 * Enterprise audit: write to event_logs with optional user_id, ip_address, old_value, new_value.
 * Supports filtering for Audit Trail UI.
 */
class AuditService
{
    public function __construct(private PDO $db) {}

    /**
     * Log event. Core columns always; user_id, ip_address, old_value, new_value added when table has them (migration 002).
     */
    public function log(
        string $entityType,
        int $entityId,
        string $action,
        ?string $userRef = null,
        ?array $details = null,
        ?int $userId = null,
        ?string $ipAddress = null,
        ?array $oldValue = null,
        ?array $newValue = null
    ): void {
        $cols = ['entity_type', 'entity_id', 'action', 'user_ref', 'details'];
        $vals = [$entityType, $entityId, $action, $userRef, $details ? json_encode($details) : null];
        if ($userId !== null && $this->hasColumn('event_logs', 'user_id')) {
            $cols[] = 'user_id';
            $vals[] = $userId;
        }
        if ($ipAddress !== null && $this->hasColumn('event_logs', 'ip_address')) {
            $cols[] = 'ip_address';
            $vals[] = $ipAddress;
        }
        if ($oldValue !== null && $this->hasColumn('event_logs', 'old_value')) {
            $cols[] = 'old_value';
            $vals[] = json_encode($oldValue);
        }
        if ($newValue !== null && $this->hasColumn('event_logs', 'new_value')) {
            $cols[] = 'new_value';
            $vals[] = json_encode($newValue);
        }
        $placeholders = implode(', ', array_fill(0, count($vals), '?'));
        $sql = 'INSERT INTO event_logs (' . implode(', ', $cols) . ') VALUES (' . $placeholders . ')';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($vals);
    }

    /**
     * Fetch audit trail with filters. user_id filter applied only if event_logs has user_id column (migration 002).
     * @return array[]
     */
    public function getTrail(
        ?int $userId = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $entityType = null,
        ?string $action = null,
        int $limit = 200
    ): array {
        $sql = 'SELECT id, entity_type, entity_id, action, user_ref, details, created_at FROM event_logs WHERE 1=1';
        $params = [];
        if ($userId !== null && $this->hasColumn('event_logs', 'user_id')) {
            $sql .= ' AND user_id = ?';
            $params[] = $userId;
        }
        if ($dateFrom !== null) {
            $sql .= ' AND created_at >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null) {
            $sql .= ' AND created_at <= ?';
            $params[] = $dateTo;
        }
        if ($entityType !== null) {
            $sql .= ' AND entity_type = ?';
            $params[] = $entityType;
        }
        if ($action !== null) {
            $sql .= ' AND action = ?';
            $params[] = $action;
        }
        $sql .= ' ORDER BY created_at DESC LIMIT ' . (int) $limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function hasColumn(string $table, string $column): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
        );
        $stmt->execute([$table, $column]);
        return (bool) $stmt->fetch();
    }
}
