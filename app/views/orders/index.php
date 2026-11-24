
<?php
// This view is loaded by OrderController.php.
// The $orders variable comes from the controller.

if (!isset($orders) || !is_array($orders)) {
    http_response_code(403);
    exit('Access denied.');
}

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars(
            (string) ($value ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Orders | ClassicModels</title>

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

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-shipped {
            background: #dcfce7;
            color: #166534;
        }

        .status-process {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-other {
            background: #f1f5f9;
            color: #475569;
        }

        /* CRUD Actions */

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
    </style>
</head>

<body>

<?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

<main class="main-content">

    <div class="page-header">
        <h1>Order Management</h1>
        <p>List of orders from ClassicModels database</p>
    </div>

    <?php if (!empty($success)): ?>
        <p style="padding:12px;background:#dcfce7;border-radius:6px;color:#166534;">
            <?= e($success) ?>
        </p>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <p style="padding:12px;background:#fee2e2;border-radius:6px;color:#991b1b;">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <div class="card">

        <div class="count">
            Total Orders:
            <strong><?= count($orders) ?></strong>
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Actions</th>
                        <th>Order No.</th>
                        <th>Order Date</th>
                        <th>Required Date</th>
                        <th>Shipped Date</th>
                        <th>Status</th>
                        <th>Comments</th>
                        <th>Customer No.</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($orders)): ?>

                    <tr>
                        <td colspan="8" class="empty">
                            No order records found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($orders as $order): ?>

                        <?php
                            $id = (int) $order['orderNumber'];

                            $status = $order['status'] ?? '';

                            $statusClass = match ($status) {
                                'Shipped' => 'status-shipped',
                                'In Process' => 'status-process',
                                'Cancelled' => 'status-cancelled',
                                default => 'status-other'
                            };
                        ?>

                        <tr>
                            <td>
                                <div class="crud-actions">

                                    <!-- VIEW -->
                                    <a class="crud-icon crud-view"
                                       title="View"
                                       aria-label="View order"
                                       href="/ClassicModels/app/controllers/OrderController.php?page=view&amp;id=<?= $id ?>">

                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </a>

                                    <!-- EDIT -->
                                    <a class="crud-icon crud-edit"
                                       title="Edit"
                                       aria-label="Edit order"
                                       href="/ClassicModels/app/controllers/OrderController.php?page=edit&amp;id=<?= $id ?>">

                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 20h9"/>
                                            <path d="M16 4a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4Z"/>
                                        </svg>
                                    </a>

                                    <!-- ADD -->
                                    <a class="crud-icon crud-add"
                                       title="Add"
                                       aria-label="Add order"
                                       href="/ClassicModels/app/controllers/OrderController.php?page=create">

                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 5v14"/>
                                            <path d="M5 12h14"/>
                                        </svg>
                                    </a>

                                    <!-- DELETE -->
                                    <a class="crud-icon crud-delete"
                                       title="Delete"
                                       aria-label="Delete order"
                                       href="/ClassicModels/app/controllers/OrderController.php?page=delete&amp;id=<?= $id ?>">

                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M3 6h18"/>
                                            <path d="M8 6V4h8v2"/>
                                            <path d="M5 6l1 15h12l1-15"/>
                                            <path d="M10 10v7M14 10v7"/>
                                        </svg>
                                    </a>

                                </div>
                            </td>

                            <td><?= e($order['orderNumber']) ?></td>

                            <td><?= e($order['orderDate']) ?></td>

                            <td><?= e($order['requiredDate']) ?></td>

                            <td>
                                <?= e($order['shippedDate'] ?? 'Not Shipped') ?>
                            </td>

                            <td>
                                <span class="status <?= e($statusClass) ?>">
                                    <?= e($status) ?>
                                </span>
                            </td>

                            <td>
                                <?= e($order['comments'] ?? '') ?>
                            </td>

                            <td>
                                <?= e($order['customerNumber']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</main>

</body>
</html>
