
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
        <?php if ($success): ?>
            <p class="notice">
                <?= ce($success) ?>
            </p>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if ($error): ?>
            <p class="notice error">
                <?= ce($error) ?>
            </p>
        <?php endif; ?>

        <!-- Edit Product Card -->
        <div class="card">

            <h2>Edit Product</h2>

            <?php $operation = "update"; ?>

            <form
                enctype="multipart/form-data"
                method="post"
                action="<?= ce($base) ?>"
            >

                <!-- Hidden Fields -->
                <input
                    type="hidden"
                    name="csrf"
                    value="<?= ce($_SESSION['product_csrf']) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="<?= ce($operation) ?>"
                >

                <!-- Product Fields -->
                <div class="fields">

                    <!-- Product Code -->
                    <div class="field">
                        <label>Product Code *</label>

                        <input
                            type="text"
                            name="productCode"
                            maxlength="15"
                            value="<?= ce($product['productCode'] ?? '') ?>"
                            readonly
                            required
                        >
                    </div>

                    <!-- Product Name -->
                    <div class="field">
                        <label>Product Name *</label>

                        <input
                            type="text"
                            name="productName"
                            maxlength="70"
                            value="<?= ce($product['productName'] ?? '') ?>"
                            required
                        >
                    </div>

                    <!-- Product Line -->
                    <div class="field">
                        <label>Product Line *</label>

                        <select name="productLine" required>

                            <option value="">
                                Select product line
                            </option>

                            <?php foreach ($productLines as $line): ?>

                                <option
                                    value="<?= ce($line) ?>"
                                    <?= ($product['productLine'] ?? '') === $line
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= ce($line) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <!-- Product Scale -->
                    <div class="field">
                        <label>Product Scale *</label>

                        <input
                            type="text"
                            name="productScale"
                            maxlength="10"
                            value="<?= ce($product['productScale'] ?? '') ?>"
                            required
                        >
                    </div>

                    <!-- Product Vendor -->
                    <div class="field">
                        <label>Product Vendor *</label>

                        <input
                            type="text"
                            name="productVendor"
                            maxlength="50"
                            value="<?= ce($product['productVendor'] ?? '') ?>"
                            required
                        >
                    </div>

                    <!-- Quantity in Stock -->
                    <div class="field">
                        <label>Quantity in Stock *</label>

                        <input
                            type="number"
                            name="quantityInStock"
                            min="0"
                            max="32767"
                            value="<?= ce($product['quantityInStock'] ?? '0') ?>"
                            required
                        >
                    </div>

                    <!-- Buy Price -->
                    <div class="field">
                        <label>Buy Price *</label>

                        <input
                            type="number"
                            name="buyPrice"
                            min="0"
                            max="99999999.99"
                            step="0.01"
                            value="<?= ce($product['buyPrice'] ?? '0.00') ?>"
                            required
                        >
                    </div>

                    <!-- MSRP -->
                    <div class="field">
                        <label>MSRP *</label>

                        <input
                            type="number"
                            name="MSRP"
                            min="0"
                            max="99999999.99"
                            step="0.01"
                            value="<?= ce($product['MSRP'] ?? '0.00') ?>"
                            required
                        >
                    </div>

                    <!-- Product Image Upload -->
                    <div class="field">
                        <label>
                            Product Image (JPG, PNG, WebP; max 2 MB)
                        </label>

                        <input
                            type="file"
                            name="productImage"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >
                    </div>

                    <!-- Product Description -->
                    <div class="field">
                        <label>Product Description *</label>

                        <textarea
                            name="productDescription"
                            rows="4"
                            required
                        ><?= ce($product['productDescription'] ?? '') ?></textarea>
                    </div>

                </div>

                <!-- Current Product Image -->
                <?php if (!empty($product['productImage'])): ?>

                    <p>Current Product Image:</p>

                    <img
                        src="/ClassicModels/public/uploads/products/<?= rawurlencode(basename($product['productImage'])) ?>"
                        alt="Product image"
                        style="
                            max-width: 230px;
                            max-height: 200px;
                            object-fit: contain;
                        "
                    >

                <?php endif; ?>

                <!-- Form Actions -->
                <div>

                    <button
                        class="btn"
                        type="submit"
                    >
                        Save Changes
                    </button>

                    <a
                        class="btn secondary"
                        href="<?= ce($base) ?>"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </main>

</body>
</html>
