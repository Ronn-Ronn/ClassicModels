<?php
require_once __DIR__ . '/../core/Database.php';

class ShoppingModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new Database())->connect();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT productCode, productName, productLine, productScale, productDescription,
                    quantityInStock, MSRP, productImage
             FROM products ORDER BY productName'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(string $code): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT productCode, productName, productLine, productScale, productDescription,
                    quantityInStock, MSRP, productImage
             FROM products WHERE productCode = ?'
        );
        $stmt->execute([$code]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function customer(int $userId): array|false
    {
        $s = $this->db->prepare('SELECT c.* FROM users_account u JOIN customers c ON c.customerNumber=u.customerNumber WHERE u.id=?');
        $s->execute([$userId]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    // Integer cents avoid rounding drift when comparing the review and saved order.
    public static function cents(string $price): int
    {
        if (!preg_match('/^([0-9]+)(?:\.([0-9]{1,2}))?$/D', $price, $m)) {
            throw new RuntimeException('Invalid product price.');
        }
        return (int)$m[1] * 100 + (int)str_pad($m[2] ?? '', 2, '0');
    }

    public function placeOrder(int $userId, array $cart, array $review, string $token, string $requiredDate): int
    {
        if (!$cart || count($cart)>32767) throw new RuntimeException('Your cart is empty or too large.');
        ksort($cart); // Every purchase locks products in the same order.
        $this->db->beginTransaction();
        try {
            $s=$this->db->prepare('SELECT customerNumber FROM users_account WHERE id=? FOR UPDATE');
            $s->execute([$userId]);
            $customer=$s->fetchColumn();
            if (!$customer) throw new RuntimeException('Your account needs a linked customer profile before checkout.');
            $s=$this->db->prepare('SELECT orderNumber FROM shopping_order_requests WHERE user_id=? AND request_token=?');
            $s->execute([$userId,$token]);
            $previous=$s->fetchColumn();
            if ($previous) { $this->db->commit(); return (int)$previous; }
            if ((int)$customer !== (int)($review['customerNumber']??0)) throw new RuntimeException('Customer profile changed. Review checkout again.');
            $items=[];
            foreach ($cart as $code=>$qty) {
                if (!is_int($qty) || $qty<1 || $qty>32767) throw new RuntimeException('Invalid quantity.');
                $s=$this->db->prepare('SELECT productCode,productName,quantityInStock,MSRP FROM products WHERE productCode=? FOR UPDATE');
                $s->execute([$code]); $product=$s->fetch(PDO::FETCH_ASSOC);
                if (!$product || (int)$product['quantityInStock']<$qty) throw new RuntimeException('A product is unavailable or has insufficient stock. Update your cart.');
                $price=self::cents((string)$product['MSRP']);
                if (($review['items'][$code]??null) !== [$qty,$price]) throw new RuntimeException('Cart or prices changed. Review checkout again.');
                $items[]=[$code,$qty,$product['MSRP']];
            }
            if (count($items)!==count($review['items']??[])) throw new RuntimeException('Cart changed. Review checkout again.');
            $s=$this->db->prepare("INSERT INTO orders(orderDate,requiredDate,status,customerNumber) VALUES(CURRENT_DATE(),?,'In Process',?)");
            $s->execute([$requiredDate,$customer]);
            $order=(int)$this->db->lastInsertId();
            foreach ($items as $i=>[$code,$qty,$price]) {
                $s=$this->db->prepare('INSERT INTO orderdetails(orderNumber,productCode,quantityOrdered,priceEach,orderLineNumber) VALUES(?,?,?,?,?)');
                $s->execute([$order,$code,$qty,$price,$i+1]);
                $s=$this->db->prepare('UPDATE products SET quantityInStock=quantityInStock-? WHERE productCode=? AND quantityInStock>=?');
                $s->execute([$qty,$code,$qty]);
                if ($s->rowCount()!==1) throw new RuntimeException('Stock changed. Please retry.');
            }
            $s=$this->db->prepare('INSERT INTO shopping_order_requests(user_id,request_token,orderNumber) VALUES(?,?,?)');
            $s->execute([$userId,$token,$order]);
            $this->db->commit();
            return $order;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function receipt(int $order, int $userId): array|false
    {
        $s=$this->db->prepare('SELECT o.* FROM orders o JOIN shopping_order_requests r ON r.orderNumber=o.orderNumber WHERE o.orderNumber=? AND r.user_id=?');
        $s->execute([$order,$userId]);
        $result=$s->fetch(PDO::FETCH_ASSOC);
        if (!$result) return false;
        $s=$this->db->prepare('SELECT d.*,p.productName FROM orderdetails d JOIN products p ON p.productCode=d.productCode WHERE d.orderNumber=? ORDER BY d.orderLineNumber');
        $s->execute([$order]); $result['items']=$s->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }
}
