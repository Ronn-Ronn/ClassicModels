<?php
if (!isset($menus, $purchaseBase, $page)) { http_response_code(403); exit('Access denied.'); }
function purchaseE($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function purchaseMoney($value): string { return '$' . number_format((float)$value, 2); }
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Purchases | ClassicModels</title><style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            background: #17243b;
            color: white;
            padding: 20px;
            overflow-y: auto;
        }

        .sidebar h2 {
            margin-bottom: 30px;
        }

        .sidebar h4 {
            color: #94a3b8;
            font-size: 12px;
            margin-top: 25px;
        }

        .sidebar a {
            display: block;
            color: #e2e8f0;
            padding: 12px;
            text-decoration: none;
            border-radius: 6px;
        }

        .sidebar a:hover {
            background: #30466c;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            margin: 0 0 8px;
            color: #17243b;
        }

        .page-header p {
            color: #64748b;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th, td {
            padding: 13px 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            white-space: nowrap;
        }

        th {
            background: #f8fafc;
            color: #334155;
        }

        tbody tr:hover {
            background: #f1f5f9;
        }

        .count {
            margin-bottom: 20px;
            color: #475569;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

        @media (max-width: 700px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 15px;
            }
        }

        
.toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px}
.button{display:inline-block;background:#2563eb;color:white;text-decoration:none;padding:10px 15px;border-radius:7px;font-size:14px}
.badge{display:inline-block;background:#e2e8f0;color:#334155;border-radius:20px;padding:6px 11px;font-size:12px}
.badge.shipped{background:#dcfce7;color:#166534}.badge.processing{background:#dbeafe;color:#1e40af}
.badge.cancelled{background:#fee2e2;color:#991b1b}.badge.hold{background:#fef3c7;color:#92400e}
.muted{color:#64748b}.alert{padding:15px;background:#fee2e2;color:#991b1b;border-radius:8px}
.summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:18px;margin:20px 0}
.summary span{display:block;color:#64748b;font-size:13px;margin-bottom:7px}.right{text-align:right}
.total{text-align:right;font-size:22px;font-weight:bold;margin-top:22px;color:#17243b}
.pagination{display:flex;align-items:center;justify-content:flex-end;gap:12px;margin-top:22px}
.comments{white-space:pre-wrap;overflow-wrap:anywhere}
@media print{.sidebar,.no-print{display:none!important}.main-content{margin:0;padding:0}.card{box-shadow:none}}
</style></head><body>
<?php require __DIR__ . '/../layouts/sidebar.php'; ?>
<main class="main-content">
<div class="page-header"><h1>My Purchases</h1><p>View your orders and purchase details.</p></div>
<div class="card">
<?php if ($error !== ''): ?>
<div class="alert"><?= purchaseE($error) ?></div>
<?php elseif ($page === 'details' && $order): ?>
<div class="toolbar"><a class="button no-print" href="<?= purchaseE($purchaseBase) ?>">Back to My Purchases</a><a class="button no-print" href="<?= purchaseE($shoppingBase) ?>">Continue Shopping</a></div>
<h2>Order #<?= (int)$order['orderNumber'] ?></h2>
<p class="muted"><?= purchaseE($order['customerName']) ?></p>
<div class="summary">
<div><span>Status</span><?= purchaseE($order['status']) ?></div>
<div><span>Order date</span><?= purchaseE($order['orderDate']) ?></div>
<div><span>Required date</span><?= purchaseE($order['requiredDate']) ?></div>
<div><span>Shipped date</span><?= purchaseE($order['shippedDate'] ?: 'Not shipped') ?></div>
</div>
<div class="table-wrapper"><table><thead><tr><th>Product code</th><th>Product</th><th class="right">Quantity</th><th class="right">Unit price</th><th class="right">Subtotal</th></tr></thead><tbody>
<?php foreach ($order['items'] as $item): ?>
<tr><td><?= purchaseE($item['productCode']) ?></td><td><?= purchaseE($item['productName']) ?></td><td class="right"><?= (int)$item['quantityOrdered'] ?></td><td class="right"><?= purchaseMoney($item['priceEach']) ?></td><td class="right"><?= purchaseMoney($item['lineTotal']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$order['items']): ?><tr><td colspan="5" class="empty">No order items found.</td></tr><?php endif; ?>
</tbody></table></div>
<div class="total">Order Total: <?= purchaseMoney($order['orderTotal']) ?></div>
<?php if (trim((string)($order['comments'] ?? '')) !== ''): ?>
<h3>Comments</h3><p class="comments"><?= purchaseE($order['comments']) ?></p>
<?php endif; ?>
<?php elseif (!$customer): ?>
<p class="alert">Your account is not linked to a customer profile. Ask your administrator to link it.</p>
<?php else: ?>
<div class="toolbar"><div><strong><?= purchaseE($customer['customerName']) ?></strong><p class="muted"><?= (int)$totalOrders ?> order(s)</p></div><a class="button" href="<?= purchaseE($shoppingBase) ?>">Continue Shopping</a></div>
<div class="table-wrapper"><table><thead><tr><th>Order #</th><th>Order date</th><th>Required date</th><th>Status</th><th class="right">Units</th><th class="right">Total</th><th>Action</th></tr></thead><tbody>
<?php foreach ($orders as $purchase):
$statusClass = ['Shipped'=>'shipped', 'In Process'=>'processing', 'Cancelled'=>'cancelled', 'On Hold'=>'hold'][$purchase['status']] ?? '';
?>
<tr><td>#<?= (int)$purchase['orderNumber'] ?></td><td><?= purchaseE($purchase['orderDate']) ?></td><td><?= purchaseE($purchase['requiredDate']) ?></td><td><span class="badge <?= purchaseE($statusClass) ?>"><?= purchaseE($purchase['status']) ?></span></td><td class="right"><?= (int)$purchase['itemCount'] ?></td><td class="right"><?= purchaseMoney($purchase['orderTotal']) ?></td><td><a class="button" href="<?= purchaseE($purchaseBase) ?>?page=details&amp;order=<?= (int)$purchase['orderNumber'] ?>">View Details</a></td></tr>
<?php endforeach; ?>
<?php if (!$orders): ?><tr><td colspan="7" class="empty">You have no orders yet. Visit Shopping to place your first order.</td></tr><?php endif; ?>
</tbody></table></div>
<?php if ($totalPages > 1): ?>
<nav class="pagination" aria-label="Order pages">
<?php if ($pageNumber > 1): ?><a class="button" href="<?= purchaseE($purchaseBase) ?>?p=<?= $pageNumber - 1 ?>">Previous</a><?php endif; ?>
<span>Page <?= (int)$pageNumber ?> of <?= (int)$totalPages ?></span>
<?php if ($pageNumber < $totalPages): ?><a class="button" href="<?= purchaseE($purchaseBase) ?>?p=<?= $pageNumber + 1 ?>">Next</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
</div></main></body></html>
