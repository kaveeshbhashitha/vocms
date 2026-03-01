<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Vendor.php';
require_once __DIR__ . '/../models/Region.php';

/**
 * Vendor registration and lookup
 */
class VendorService
{
    public function __construct(private PDO $db) {}

    /** @return Region[] */
    public function getAllRegions(): array
    {
        $stmt = $this->db->query('SELECT * FROM regions ORDER BY name');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Region::class, 'fromRow'], $rows);
    }

    /** @return Vendor[] */
    public function getAllVendors(): array
    {
        $stmt = $this->db->query('SELECT * FROM vendors ORDER BY name');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Vendor::class, 'fromRow'], $rows);
    }

    public function getVendorById(int $id): ?Vendor
    {
        $stmt = $this->db->prepare('SELECT * FROM vendors WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Vendor::fromRow($row) : null;
    }

    /**
     * Register a new vendor. Returns new vendor id or throws.
     */
    public function register(string $name, string $code, string $email, int $regionId, string $status = 'pending'): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vendors (name, code, email, region_id, status) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$name, $code, $email, $regionId, $status]);
        return (int) $this->db->lastInsertId();
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM vendors WHERE code = ?';
        $params = [$code];
        if ($excludeId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetch();
    }
}
