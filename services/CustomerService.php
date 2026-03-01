<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Customer.php';

class CustomerService
{
    public function __construct(private PDO $db) {}

    /** @return Customer[] */
    public function getAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM customers ORDER BY name');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Customer::class, 'fromRow'], $rows);
    }

    public function getById(int $id): ?Customer
    {
        $stmt = $this->db->prepare('SELECT * FROM customers WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Customer::fromRow($row) : null;
    }
}
