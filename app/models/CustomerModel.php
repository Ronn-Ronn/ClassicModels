
<?php

require_once __DIR__ . '/../core/Database.php';

class CustomerModel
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

    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT * FROM customers
             ORDER BY customerNumber DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM customers
             WHERE customerNumber = ?'
        );

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create(array $data): void
    {
        $sql = '
            INSERT INTO customers (
                customerNumber,
                customerName,
                contactLastName,
                contactFirstName,
                phone,
                addressLine1,
                addressLine2,
                city,
                state,
                postalCode,
                country,
                salesRepEmployeeNumber,
                creditLimit
            )
            VALUES (
                :customerNumber,
                :customerName,
                :contactLastName,
                :contactFirstName,
                :phone,
                :addressLine1,
                :addressLine2,
                :city,
                :state,
                :postalCode,
                :country,
                NULL,
                :creditLimit
            )
        ';

        $this->db->prepare($sql)->execute($data);
    }

    public function update(int $id, array $data): void
    {
        unset($data['customerNumber']);

        $sql = '
            UPDATE customers SET
                customerName = :customerName,
                contactLastName = :contactLastName,
                contactFirstName = :contactFirstName,
                phone = :phone,
                addressLine1 = :addressLine1,
                addressLine2 = :addressLine2,
                city = :city,
                state = :state,
                postalCode = :postalCode,
                country = :country,
                creditLimit = :creditLimit
            WHERE customerNumber = :id
        ';

        $data['id'] = $id;

        $this->db->prepare($sql)->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM customers
             WHERE customerNumber = ?'
        );

        $stmt->execute([$id]);
    }
}
