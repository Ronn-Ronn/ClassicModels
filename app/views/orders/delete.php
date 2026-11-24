
<?php
function ce($v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

$base = '/ClassicModels/app/controllers/OrderController.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Delete Order | ClassicModels</title>

<style>
body{margin:0;font-family:Segoe UI,Arial;background:#f3f6fb;color:#1e293b}
.sidebar{width:250px;height:100vh;position:fixed;left:0;top:0;box-sizing:border-box;background:#17243b;color:white;padding:20px;overflow:auto}
.sidebar a{display:block;color:#e2e8f0;padding:12px;text-decoration:none}
.sidebar h4{color:#94a3b8}
.main-content{margin-left:250px;padding:30px}
.card{background:white;border-radius:12px;padding:24px;box-shadow:0 4px 15px #0001;max-width:1100px}
.btn{display:inline-block;padding:9px 13px;background:#2563eb;color:white;text-decoration:none;border:0;border-radius:6px;cursor:pointer;margin:2px}
.secondary{background:#64748b}
.danger{background:#dc2626}
.notice{padding:12px;margin-bottom:15px;border-radius:6px;background:#dcfce7}
.error{background:#fee2e2}
@media(max-width:800px){
.sidebar{position:static;width:100%;height:auto}
.main-content{margin:0;padding:15px}
}
</style>
</head>

<body>

<?php require __DIR__ . '/../layouts/sidebar.php'; ?>

<main class="main-content">

<h1>Order Management</h1>

<?php if (!empty($success)): ?>
<p class="notice"><?= ce($success) ?></p>
<?php endif; ?>

<?php if (!empty($error)): ?>
<p class="notice error"><?= ce($error) ?></p>
<?php endif; ?>

<div class="card">

<h2>Delete Order</h2>

<p>
Are you sure you want to delete
<strong>Order #<?= ce($order['orderNumber']) ?></strong>?
</p>

<p>
<strong>Order Date:</strong>
<?= ce($order['orderDate']) ?>
</p>

<p>
<strong>Status:</strong>
<?= ce($order['status']) ?>
</p>

<p>
<strong>Customer Number:</strong>
<?= ce($order['customerNumber']) ?>
</p>

<p>
Warning: This order may contain related records in
the orderdetails table. These records must be
handled before deleting the order.
</p>

<form method="post" action="<?= ce($base) ?>">

<input type="hidden"
       name="csrf"
       value="<?= ce($_SESSION['order_csrf'] ?? '') ?>">

<input type="hidden"
       name="action"
       value="delete">

<input type="hidden"
       name="orderNumber"
       value="<?= (int)$order['orderNumber'] ?>">

<button class="btn danger" type="submit">
Confirm Delete
</button>

<a class="btn secondary" href="<?= ce($base) ?>">
Cancel
</a>

</form>

</div>
</main>

</body>
</html>
