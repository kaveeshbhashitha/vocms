<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Product.php';

class ProductService
{
    public function __construct(private PDO $db) {}

    /** @return Product[] */
    public function getAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM products ORDER BY name');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Product::class, 'fromRow'], $rows);
    }

    public function getById(int $id): ?Product
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Product::fromRow($row) : null;
    }
}
