
<?php
// This view is loaded by ProductController.php.
// The $products variable comes from the controller.

if (!isset($products) || !is_array($products)) {
    http_response_code(403);
    exit('Access denied.');
}

function e($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Products | ClassicModels</title>

    <style>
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
    </style>
</head>

<body>

<?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

<main class="main-content">

    <div class="page-header">
        <h1>Product Management</h1>
        <p>List of products from ClassicModels database</p>
    </div>

    <?php if (!empty($success)): ?>
        <p style="padding:12px;background:#dcfce7;border-radius:6px;color:#166534;"><?= e($success) ?></p>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <p style="padding:12px;background:#fee2e2;border-radius:6px;color:#991b1b;"><?= e($error) ?></p>
    <?php endif; ?>

    <div class="card">

        <div class="product-toolbar">
            <div class="count">Total Products: <strong><?= count($products) ?></strong></div>
            <div class="view-switch" role="group" aria-label="Product display mode">
                <button type="button" id="listBtn" class="active" aria-pressed="true">☰ List View</button>
                <button type="button" id="gridBtn" aria-pressed="false">▦ Grid View</button>
            </div>
        </div>

        <div class="table-wrapper" id="listView">
            <table>
                <thead>
                    <tr>
                        <th>Actions</th>
                        <th>Image</th>
                        <th>Product Code</th>
                        <th>Product Name</th>
                        <th>Product Line</th>
                        <th>Scale</th>
                        <th>Stock</th>
                        <th>Buy Price</th>
                        <th>MSRP</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="9" class="empty">
                            No product records found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <?php $id = rawurlencode((string)$product['productCode']); ?>
                                <div class="crud-actions">
                                    <a class="crud-icon crud-view" title="View" aria-label="View product" href="/ClassicModels/app/controllers/ProductController.php?page=view&amp;id=<?= $id ?>">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </a>
                                    <a class="crud-icon crud-edit" title="Edit" aria-label="Edit product" href="/ClassicModels/app/controllers/ProductController.php?page=edit&amp;id=<?= $id ?>">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 20h9"/>
                                            <path d="M16 4a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4Z"/>
                                        </svg>
                                    </a>
                                    <a class="crud-icon crud-add" title="Add" aria-label="Add product" href="/ClassicModels/app/controllers/ProductController.php?page=create">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 5v14"/>
                                            <path d="M5 12h14"/>
                                        </svg>
                                    </a>
                                    <a class="crud-icon crud-delete" title="Delete" aria-label="Delete product" href="/ClassicModels/app/controllers/ProductController.php?page=delete&amp;id=<?= $id ?>">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M3 6h18"/>
                                            <path d="M8 6V4h8v2"/>
                                            <path d="M5 6l1 15h12l1-15"/>
                                            <path d="M10 10v7M14 10v7"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                            <td><?php if (!empty($product['productImage'])): ?>
                                <button type="button" class="photo-button js-preview" data-src="/ClassicModels/public/uploads/products/<?= rawurlencode(basename($product['productImage'])) ?>" data-title="<?= e($product['productName']) ?>" aria-label="Enlarge <?= e($product['productName']) ?> image"><img src="/ClassicModels/public/uploads/products/<?= rawurlencode(basename($product['productImage'])) ?>" alt="<?= e($product['productName']) ?>"></button>
                                <?php else: ?><span style="color:#94a3b8">No image</span><?php endif; ?></td>
                            <td><?= e($product['productCode']) ?></td>
                            <td><?= e($product['productName']) ?></td>
                            <td><?= e($product['productLine']) ?></td>
                            <td><?= e($product['productScale']) ?></td>
                            <td><?= e($product['quantityInStock']) ?></td>
                            <td><?= number_format((float)$product['buyPrice'], 2) ?></td>
                            <td><?= number_format((float)$product['MSRP'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="product-grid" id="gridView" hidden>
            <?php foreach ($products as $product): ?>
                <?php $id = rawurlencode((string)$product['productCode']); ?>
                <article class="product-card">
                    <?php if (!empty($product['productImage'])): ?>
                        <button type="button" class="photo-button js-preview" data-src="/ClassicModels/public/uploads/products/<?= rawurlencode(basename($product['productImage'])) ?>" data-title="<?= e($product['productName']) ?>" aria-label="Enlarge <?= e($product['productName']) ?> image" style="width:100%">
                            <img class="photo" src="/ClassicModels/public/uploads/products/<?= rawurlencode(basename($product['productImage'])) ?>" alt="<?= e($product['productName']) ?>" loading="lazy">
                        </button>
                    <?php else: ?>
                        <div class="no-photo">No image available</div>
                    <?php endif; ?>
                    <div class="product-card-body">
                        <h3><?= e($product['productName']) ?></h3>
                        <div class="meta"><?= e($product['productCode']) ?> · <?= e($product['productLine']) ?> · <?= e($product['productScale']) ?></div>
                        <div class="meta">Stock: <?= e($product['quantityInStock']) ?></div>
                        <div class="price">MSRP: <?= number_format((float)$product['MSRP'], 2) ?></div>
                        <div class="crud-actions">
                            <a class="crud-icon crud-view" title="View" aria-label="View product" href="/ClassicModels/app/controllers/ProductController.php?page=view&amp;id=<?= $id ?>"><svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg></a>
                            <a class="crud-icon crud-edit" title="Edit" aria-label="Edit product" href="/ClassicModels/app/controllers/ProductController.php?page=edit&amp;id=<?= $id ?>"><svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 20h9"/>
                                            <path d="M16 4a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4Z"/>
                                        </svg></a>
                            <a class="crud-icon crud-add" title="Add" aria-label="Add product" href="/ClassicModels/app/controllers/ProductController.php?page=create"><svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 5v14"/>
                                            <path d="M5 12h14"/>
                                        </svg></a>
                            <a class="crud-icon crud-delete" title="Delete" aria-label="Delete product" href="/ClassicModels/app/controllers/ProductController.php?page=delete&amp;id=<?= $id ?>"><svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M3 6h18"/>
                                            <path d="M8 6V4h8v2"/>
                                            <path d="M5 6l1 15h12l1-15"/>
                                            <path d="M10 10v7M14 10v7"/>
                                        </svg></a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$products): ?><p>No product records found.</p><?php endif; ?>
        </div>
    </div>
</main>
<div id="imageLightbox" class="lightbox" role="dialog" aria-modal="true" aria-label="Product image preview" hidden>
    <div class="lightbox-content">
        <button type="button" class="lightbox-close" id="closeLightbox" aria-label="Close image">×</button>
        <img id="lightboxImage" alt="Product image">
        <p id="lightboxTitle"></p>
    </div>
</div>
<script>
    (function () {
        const list = document.getElementById('listView');
        const grid = document.getElementById('gridView');
        const listBtn = document.getElementById('listBtn');
        const gridBtn = document.getElementById('gridBtn');

        function setView(mode) {
            const isGrid = mode === 'grid';

            list.hidden = isGrid;
            grid.hidden = !isGrid;

            listBtn.classList.toggle('active', !isGrid);
            gridBtn.classList.toggle('active', isGrid);

            listBtn.setAttribute('aria-pressed', String(!isGrid));
            gridBtn.setAttribute('aria-pressed', String(isGrid));

            try {
                localStorage.setItem('classicmodels_product_view', mode);
            } catch (e) {}
        }

        listBtn.addEventListener('click', () => setView('list'));
        gridBtn.addEventListener('click', () => setView('grid'));

        let saved = 'list';

        try {
            saved = localStorage.getItem('classicmodels_product_view') || 'list';
        } catch (e) {}

        setView(saved);

        const modal = document.getElementById('imageLightbox');
        const img = document.getElementById('lightboxImage');
        const title = document.getElementById('lightboxTitle');
        const close = document.getElementById('closeLightbox');

        let previousFocus = null;

        document.querySelectorAll('.js-preview').forEach(btn => {
            btn.addEventListener('click', () => {
                previousFocus = document.activeElement;
                img.src = btn.dataset.src;
                title.textContent = btn.dataset.title || 'Product image';
                modal.hidden = false;
                close.focus();
            });
        });

        function hide() {
            modal.hidden = true;
            img.removeAttribute('src');

            if (previousFocus) {
                previousFocus.focus();
            }
        }

        close.addEventListener('click', hide);

        modal.addEventListener('click', e => {
            if (e.target === modal) hide();
        });

        document.addEventListener('keydown', e => {
            if (!modal.hidden && e.key === 'Escape') hide();
        });
    })();
</script>

</body>
</html>
