
<?php

function ce($v): string
{
    return htmlspecialchars(
        (string)($v ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$base = '/ClassicModels/app/controllers/OrderController.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Edit Order | ClassicModels</title>

    <style>
        body {
            margin: 0;
            font-family: Segoe UI, Arial;
            background: #f3f6fb;
            color: #1e293b;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            box-sizing: border-box;
            background: #17243b;
            color: white;
            padding: 20px;
            overflow: auto;
        }

        .sidebar a {
            display: block;
            color: #e2e8f0;
            padding: 12px;
            text-decoration: none;
        }

        .sidebar h4 {
            color: #94a3b8;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 15px #0001;
            max-width: 1100px;
        }

        .btn {
            display: inline-block;
            padding: 9px 13px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border: 0;
            border-radius: 6px;
            cursor: pointer;
            margin: 2px;
        }

        .secondary {
            background: #64748b;
        }

        .notice {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 6px;
            background: #dcfce7;
        }

        .error {
            background: #fee2e2;
        }

        .fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        label {
            display: block;
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 5px;
        }

        input, select, textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-family: inherit;
        }

        input[readonly] {
            background: #f1f5f9;
            cursor: not-allowed;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .field {
            margin-bottom: 12px;
        }

        @media(max-width:800px) {

            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin: 0;
                padding: 15px;
            }

            .fields {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<?php require __DIR__ . '/../layouts/sidebar.php'; ?>

<main class="main-content">

    <h1>Order Management</h1>

    <?php if (!empty($success)): ?>
        <p class="notice">
            <?= ce($success) ?>
        </p>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <p class="notice error">
            <?= ce($error) ?>
        </p>
    <?php endif; ?>

    <div class="card">

        <h2>Edit Order</h2>

        <?php $operation = "update"; ?>

        <form method="post" action="<?= ce($base) ?>">

            <!-- CSRF Token -->
            <input
                type="hidden"
                name="csrf"
                value="<?= ce($_SESSION['order_csrf']) ?>"
            >

            <!-- Action -->
            <input
                type="hidden"
                name="action"
                value="<?= ce($operation) ?>"
            >

            <div class="fields">

                <!-- Order Number -->
                <div class="field">
                    <label>Order Number *</label>

                    <input
                        type="number"
                        name="orderNumber"
                        value="<?= ce($order['orderNumber'] ?? '') ?>"
                        readonly
                        required
                    >
                </div>

                <!-- Order Date -->
                <div class="field">
                    <label>Order Date *</label>

                    <input
                        type="date"
                        name="orderDate"
                        value="<?= ce($order['orderDate'] ?? '') ?>"
                        required
                    >
                </div>

                <!-- Required Date -->
                <div class="field">
                    <label>Required Date *</label>

                    <input
                        type="date"
                        name="requiredDate"
                        value="<?= ce($order['requiredDate'] ?? '') ?>"
                        required
                    >
                </div>

                <!-- Shipped Date -->
                <div class="field">
                    <label>Shipped Date</label>

                    <input
                        type="date"
                        name="shippedDate"
                        value="<?= ce($order['shippedDate'] ?? '') ?>"
                    >
                </div>

                <!-- Order Status -->
                <div class="field">
                    <label>Order Status *</label>

                    <select name="status" required>

                        <option value="">
                            Select Status
                        </option>

                        <?php

                        $statuses = [
                            'In Process',
                            'Shipped',
                            'Cancelled',
                            'Resolved',
                            'Disputed',
                            'On Hold'
                        ];

                        foreach ($statuses as $status):

                        ?>

                            <option
                                value="<?= ce($status) ?>"
                                <?= ($order['status'] ?? '') === $status
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= ce($status) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <!-- Customer Number -->
                <div class="field">
                    <label>Customer Number *</label>

                    <input
                        type="number"
                        min="1"
                        name="customerNumber"
                        value="<?= ce($order['customerNumber'] ?? '') ?>"
                        required
                    >
                </div>

                <!-- Comments -->
                <div class="field" style="grid-column:1/-1;">

                    <label>Comments</label>

                    <textarea
                        name="comments"
                        placeholder="Enter order comments..."
                    ><?= ce($order['comments'] ?? '') ?></textarea>

                </div>

            </div>

            <button class="btn" type="submit">
                Save Changes
            </button>

            <a class="btn secondary" href="<?= ce($base) ?>">
                Cancel
            </a>

        </form>

    </div>

</main>

</body>
</html>
