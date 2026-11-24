
<?php

require_once __DIR__ . '/../core/Database.php';

class OrderModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new Database())->connect();

        $this->db->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }

    // Retrieve all orders
    public function all(): array
    {
        $sql = 'SELECT * FROM orders
                ORDER BY orderNumber DESC';

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Find order by orderNumber
    public function find(int $id): array|false
    {
        $sql = 'SELECT * FROM orders
                WHERE orderNumber = ?';

        $stmt = $this->db->prepare($sql);

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Create new order
    public function create(array $data): void
    {
        $sql = 'INSERT INTO orders (
                    orderNumber,
                    orderDate,
                    requiredDate,
                    shippedDate,
                    status,
                    comments,
                    customerNumber
                )
                VALUES (
                    :orderNumber,
                    :orderDate,
                    :requiredDate,
                    :shippedDate,
                    :status,
                    :comments,
                    :customerNumber
                )';

        $stmt = $this->db->prepare($sql);

        $stmt->execute($data);
    }

    // Update existing order
    public function update(int $id, array $data): void
    {
        unset($data['orderNumber']);

        $sql = 'UPDATE orders SET
                    orderDate = :orderDate,
                    requiredDate = :requiredDate,
                    shippedDate = :shippedDate,
                    status = :status,
                    comments = :comments,
                    customerNumber = :customerNumber
                WHERE orderNumber = :id';

        $data['id'] = $id;

        $stmt = $this->db->prepare($sql);

        $stmt->execute($data);
    }

    // Delete order
    public function delete(int $id): void
    {
        $sql = 'DELETE FROM orders
                WHERE orderNumber = ?';

        $stmt = $this->db->prepare($sql);

        $stmt->execute([$id]);
    }
}
