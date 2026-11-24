<?php
require_once __DIR__ . '/../core/Database.php';

class PurchaseModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new Database())->connect();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function customer(int $userId): array|false
    {
        $stmt = $this->db->prepare('SELECT c.customerNumber, c.customerName
            FROM users_account u JOIN customers c ON c.customerNumber = u.customerNumber
            WHERE u.id = ?');
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function countOrders(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM orders o
            JOIN users_account u ON u.customerNumber = o.customerNumber WHERE u.id = ?');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public function orders(int $userId, int $limit, int $offset): array
    {
        $stmt = $this->db->prepare('SELECT o.orderNumber, o.orderDate, o.requiredDate,
                o.shippedDate, o.status,
                COALESCE((SELECT SUM(d.quantityOrdered) FROM orderdetails d
                    WHERE d.orderNumber = o.orderNumber), 0) AS itemCount,
                COALESCE((SELECT SUM(d.quantityOrdered * d.priceEach) FROM orderdetails d
                    WHERE d.orderNumber = o.orderNumber), 0) AS orderTotal
            FROM orders o JOIN users_account u ON u.customerNumber = o.customerNumber
            WHERE u.id = :userId ORDER BY o.orderDate DESC, o.orderNumber DESC
            LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':userId', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function detail(int $userId, int $orderNumber): array|false
    {
        $stmt = $this->db->prepare('SELECT o.*, c.customerName FROM orders o
            JOIN users_account u ON u.customerNumber = o.customerNumber
            JOIN customers c ON c.customerNumber = o.customerNumber
            WHERE u.id = ? AND o.orderNumber = ?');
        $stmt->execute([$userId, $orderNumber]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return false;
        }
        $stmt = $this->db->prepare('SELECT d.productCode, p.productName,
                d.quantityOrdered, d.priceEach, d.quantityOrdered * d.priceEach AS lineTotal
            FROM orderdetails d JOIN products p ON p.productCode = d.productCode
            WHERE d.orderNumber = ? ORDER BY d.orderLineNumber');
        $stmt->execute([$orderNumber]);
        $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(quantityOrdered * priceEach), 0)
            FROM orderdetails WHERE orderNumber = ?');
        $stmt->execute([$orderNumber]);
        $order['orderTotal'] = $stmt->fetchColumn();
        return $order;
    }
}
