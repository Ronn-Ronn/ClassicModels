<?php
if (!isset($menus) || !isset($cartCount)) { http_response_code(403); exit('Access denied.'); }
if (!function_exists('shopE')) {
    function shopE($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
}
$shopBase = '/ClassicModels/app/controllers/ShoppingController.php';
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Shopping | ClassicModels</title><style>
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

        /* Compact CRUD icon links */
        .crud-actions {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .crud-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 6px;
            color: #fff;
            text-decoration: none;
        }
        .crud-icon svg {
            width: 16px;
            height: 16px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .crud-view {
            background: #2563eb;
        }
        .crud-edit {
            background: #d97706;
        }
        .crud-add {
            background: #0f766e;
        }
        .crud-delete {
            background: #dc2626;
        }
        .crud-icon:hover {
            filter: brightness(.85);
        }

        .product-toolbar {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            flex-wrap:wrap;
            margin-bottom:18px;
        }
        .product-toolbar .count {
            margin:0;
        }
        .view-switch {
            display:inline-flex;
            gap:5px;
            padding:4px;
            background:#e2e8f0;
            border-radius:8px;
        }
        .view-switch button {
            border:0;
            border-radius:6px;
            background:transparent;
            color:#475569;
            padding:9px 14px;
            font-weight:600;
            cursor:pointer;
        }
        .view-switch button.active {
            background:#2563eb;
            color:#fff;
        }
        .product-grid {
            display:grid;
            grid-template-columns:repeat(auto-fill,minmax(220px,1fr));
            gap:18px;
        }
        .product-card {
            border:1px solid #e2e8f0;
            border-radius:10px;
            overflow:hidden;
            background:#fff;
            display:flex;
            flex-direction:column;
        }
        .product-card .photo {
            width:100%;
            height:190px;
            object-fit:contain;
            background:#f8fafc;
            display:block;
            cursor:zoom-in;
        }
        .product-card .no-photo {
            height:190px;
            background:#f1f5f9;
            color:#94a3b8;
            display:flex;
            align-items:center;
            justify-content:center;
        }
        .product-card-body {
            padding:15px;
            display:flex;
            flex-direction:column;
            gap:9px;
            flex:1;
            text-align:center;
        }
        .product-card h3 {
            font-size:15px;
            margin:0;
            color:#17243b;
        }
        .product-card .meta {
            font-size:12px;
            color:#64748b;
        }
        .product-card .price {
            font-size:17px;
            font-weight:700;
            color:#17243b;
        }
        .product-card .crud-actions {
            margin-top:auto;
            padding-top:8px;
            justify-content:center;
        }
        .photo-button {
            border:0;
            background:transparent;
            padding:0;
            cursor:zoom-in;
        }
        .photo-button img {
            display:block;
            width:54px;
            height:44px;
            object-fit:cover;
            border-radius:5px;
        }
        .lightbox[hidden], [hidden].product-grid, [hidden].table-wrapper {
            display:none!important;
        }
        .lightbox {
            position:fixed;
            inset:0;
            background:rgba(15,23,42,.88);
            z-index:9999;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:30px;
        }
        .lightbox-content {
            position:relative;
            max-width:min(900px,95vw);
            text-align:center;
            color:#fff;
        }
        .lightbox img {
            max-width:90vw;
            max-height:78vh;
            object-fit:contain;
            border-radius:8px;
        }
        .lightbox-close {
            position:absolute;
            right:-12px;
            top:-40px;
            border:0;
            background:#fff;
            color:#17243b;
            border-radius:50%;
            width:34px;
            height:34px;
            font-size:24px;
            cursor:pointer;
        }
    
.shop-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.shop-link{display:inline-flex;align-items:center;gap:8px;background:#2563eb;color:#fff;text-decoration:none;padding:11px 16px;border-radius:8px;font-weight:600}
.shop-search{width:100%;max-width:400px;padding:11px 14px;border:1px solid #cbd5e1;border-radius:8px;margin:0 0 18px}
.shop-button{background:#2563eb;color:white;border:0;border-radius:7px;padding:10px 14px;cursor:pointer;font-weight:600}
.shop-button:disabled{background:#94a3b8;cursor:not-allowed}
.shop-qty{width:65px;padding:8px;border:1px solid #cbd5e1;border-radius:6px}
.shop-card-form{margin-top:auto;display:flex;justify-content:center;gap:7px;align-items:center}
.shop-alert{padding:12px;border-radius:7px;margin-bottom:15px}
.shop-alert.success{background:#dcfce7;color:#166534}.shop-alert.error{background:#fee2e2;color:#991b1b}
.shop-product-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px}
.shop-cart-table{width:100%;border-collapse:collapse}.shop-cart-table th,.shop-cart-table td{padding:13px;border-bottom:1px solid #e2e8f0;text-align:left}
.shop-total{text-align:right;font-size:20px;font-weight:bold;margin-top:20px}
.shop-card{min-height:395px}.shop-card .product-card-body{height:100%}
.shop-muted{color:#64748b;font-size:13px}
</style></head><body>
<?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>
<main class="main-content">
<div class="page-header"><h1>Shopping</h1><p>Browse ClassicModels products and add items to your cart.</p></div>
<?php if ($success): ?><div class="shop-alert success"><?= shopE($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="shop-alert error"><?= shopE($error) ?></div><?php endif; ?>
<div class="card">
<div class="shop-toolbar"><div class="count">Available Products: <strong><?= count($products) ?></strong></div>
<a class="shop-link" href="<?= $shopBase ?>?page=cart">🛒 My Cart (<?= $cartCount ?>)</a></div>
<input class="shop-search" type="search" id="productSearch" placeholder="Search products by name or category..." aria-label="Search products">
<div class="shop-product-grid" id="shopGrid">
<?php foreach ($products as $product): ?>
<article class="product-card shop-card" data-search="<?= shopE(strtolower($product['productName'] . ' ' . $product['productLine'])) ?>">
<?php if (!empty($product['productImage'])): ?>
<img class="photo" src="/ClassicModels/public/uploads/products/<?= rawurlencode(basename((string)$product['productImage'])) ?>" alt="<?= shopE($product['productName']) ?>" loading="lazy">
<?php else: ?><div class="no-photo">No image available</div><?php endif; ?>
<div class="product-card-body">
<h3><?= shopE($product['productName']) ?></h3>
<div class="meta"><?= shopE($product['productCode']) ?> · <?= shopE($product['productLine']) ?> · <?= shopE($product['productScale']) ?></div>
<div class="meta">Stock: <?= (int)$product['quantityInStock'] ?></div>
<div class="price">Price: $<?= number_format((float)$product['MSRP'], 2) ?></div>
<p class="shop-muted" title="<?= shopE($product['productDescription']) ?>"><?= shopE(mb_strimwidth((string)$product['productDescription'], 0, 90, '...')) ?></p>
<form class="shop-card-form" method="post" action="<?= $shopBase ?>">
<input type="hidden" name="csrf" value="<?= shopE($_SESSION['shopping_csrf']) ?>">
<input type="hidden" name="action" value="add"><input type="hidden" name="return" value="index">
<input type="hidden" name="productCode" value="<?= shopE($product['productCode']) ?>">
<label class="shop-muted">Qty <input class="shop-qty" type="number" name="quantity" min="1" max="<?= (int)$product['quantityInStock'] ?>" value="1" required <?= (int)$product['quantityInStock'] < 1 ? 'disabled' : '' ?>></label>
<button class="shop-button" type="submit" <?= (int)$product['quantityInStock'] < 1 ? 'disabled' : '' ?>><?= (int)$product['quantityInStock'] < 1 ? 'Out of Stock' : 'Add to Cart' ?></button>
</form></div></article>
<?php endforeach; ?>
</div><p id="noResults" hidden>No matching products.</p>
</div>
<script>
const search=document.getElementById('productSearch');
search.addEventListener('input',()=>{
 let visible=0;document.querySelectorAll('.shop-card').forEach(card=>{
  const match=card.dataset.search.includes(search.value.trim().toLowerCase());
  card.hidden=!match;card.style.display=match?'':'none';if(match)visible++;
 });document.getElementById('noResults').hidden=visible>0;
});
</script>
</main></body></html>