
<?php

require_once __DIR__ . '/../core/Database.php';

class ProductModel
{
    private PDO $db;

    // ========================================================
    // CONSTRUCTOR - DATABASE CONNECTION
    // ========================================================

    public function __construct()
    {
        $this->db = (new Database())->connect();

        $this->db->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }


    // ========================================================
    // GET ALL PRODUCTS
    // ========================================================

    public function all(): array
    {
        $sql = "
            SELECT *
            FROM products
            ORDER BY productName
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }


    // ========================================================
    // GET ALL PRODUCT LINES
    // ========================================================

    public function lines(): array
    {
        $sql = "
            SELECT productLine
            FROM productlines
            ORDER BY productLine
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_COLUMN);
    }


    // ========================================================
    // FIND PRODUCT BY PRODUCT CODE
    // ========================================================

    public function find(string $code): array|false
    {
        $sql = "
            SELECT *
            FROM products
            WHERE productCode = ?
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([$code]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    // ========================================================
    // CREATE NEW PRODUCT
    // ========================================================

    public function create(array $d): void
    {
        $sql = "
            INSERT INTO products (
                productCode,
                productName,
                productLine,
                productScale,
                productVendor,
                productDescription,
                quantityInStock,
                buyPrice,
                MSRP,
                productImage
            )
            VALUES (
                :productCode,
                :productName,
                :productLine,
                :productScale,
                :productVendor,
                :productDescription,
                :quantityInStock,
                :buyPrice,
                :MSRP,
                :productImage
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute($d);
    }


    // ========================================================
    // UPDATE EXISTING PRODUCT
    // ========================================================

    public function update(string $code, array $d): void
    {
        // Remove Product Code from Update Data
        unset($d['productCode']);

        // Add Product Code for WHERE Condition
        $d['code'] = $code;

        $sql = "
            UPDATE products
            SET
                productName = :productName,
                productLine = :productLine,
                productScale = :productScale,
                productVendor = :productVendor,
                productDescription = :productDescription,
                quantityInStock = :quantityInStock,
                buyPrice = :buyPrice,
                MSRP = :MSRP,
                productImage = :productImage
            WHERE productCode = :code
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute($d);
    }


    // ========================================================
    // DELETE PRODUCT
    // ========================================================

    public function delete(string $code): void
    {
        $sql = "
            DELETE FROM products
            WHERE productCode = ?
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([$code]);
    }
}
