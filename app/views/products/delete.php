
<?php
function ce($v): string
{
    return htmlspecialchars(
        (string)($v ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$base = '/ClassicModels/app/controllers/ProductController.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products | ClassicModels</title>

    <style>
        body {
            margin: 0;
            font-family: Segoe UI, Arial, sans-serif;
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

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #f8fafc;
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

        .danger {
            background: #dc2626;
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

        input,
        select,
        textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }

        select,
        textarea {
            font: inherit;
        }

        textarea {
            resize: vertical;
        }

        input[readonly] {
            background: #f1f5f9;
        }

        .field {
            margin-bottom: 12px;
        }

        .scroll {
            overflow: auto;
        }

        @media (max-width: 800px) {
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

    <!-- Sidebar -->
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">

        <h1>Product Management</h1>

        <!-- Success Message -->
        <?php if (!empty($success)): ?>
            <p class="notice">
                <?= ce($success) ?>
            </p>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <p class="notice error">
                <?= ce($error) ?>
            </p>
        <?php endif; ?>

        <!-- Delete Product Card -->
        <div class="card">

            <h2>Delete Product</h2>

            <!-- Confirmation Message -->
            <p>
                Are you sure you want to delete
                <strong>
                    <?= ce($product['productName']) ?>
                </strong>
                (<?= ce($product['productCode']) ?>)?
            </p>

            <!-- Foreign Key Warning -->
            <p>
                Products referenced by existing order details
                cannot be deleted until those references are resolved.
            </p>

            <!-- Product Image -->
            <?php if (!empty($product['productImage'])): ?>

                <p>
                    <img
                        src="/ClassicModels/public/uploads/products/<?= rawurlencode(basename((string)$product['productImage'])) ?>"
                        alt="Product image"
                        style="
                            max-width: 180px;
                            max-height: 150px;
                            object-fit: contain;
                            border-radius: 6px;
                        "
                    >
                </p>

            <?php endif; ?>

            <!-- Delete Form -->
            <form
                method="post"
                action="<?= ce($base) ?>"
            >

                <!-- CSRF Token -->
                <input
                    type="hidden"
                    name="csrf"
                    value="<?= ce($_SESSION['product_csrf']) ?>"
                >

                <!-- Action -->
                <input
                    type="hidden"
                    name="action"
                    value="delete"
                >

                <!-- Product Code -->
                <input
                    type="hidden"
                    name="productCode"
                    value="<?= ce($product['productCode']) ?>"
                >

                <!-- Form Buttons -->
                <button
                    class="btn danger"
                    type="submit"
                >
                    Confirm Delete
                </button>

                <a
                    class="btn secondary"
                    href="<?= ce($base) ?>"
                >
                    Cancel
                </a>

            </form>

        </div>

    </main>

</body>
</html>
