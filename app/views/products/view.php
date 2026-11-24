
<?php
function pe($v): string
{
    return htmlspecialchars(
        (string)($v ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function pimg($v): string
{
    return '/ClassicModels/public/uploads/products/' .
        rawurlencode(basename((string)$v));
}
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

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .card {
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 15px #0001;
            max-width: 1200px;
        }

        .btn {
            display: inline-block;
            background: #2563eb;
            color: #fff;
            text-decoration: none;
            border: 0;
            border-radius: 6px;
            padding: 9px 13px;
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
            background: #dcfce7;
            border-radius: 6px;
        }

        .error {
            background: #fee2e2;
        }

        .fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .field {
            margin-bottom: 10px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            box-sizing: border-box;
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

        .scroll {
            overflow-x: auto;
        }

        .thumb {
            width: 65px;
            height: 55px;
            object-fit: cover;
            border-radius: 6px;
        }

        .preview {
            max-width: 250px;
            max-height: 220px;
            object-fit: contain;
        }

        /* Shared Layout for Dynamic Sidebar */

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            overflow-y: auto;
            box-sizing: border-box;
            background: #17243b;
            color: #fff;
            padding: 20px;
            z-index: 100;
        }

        .sidebar h2 {
            margin: 0 0 25px;
            color: #fff;
            font-size: 22px;
        }

        .sidebar .menu-items > a {
            color: #e2e8f0;
            text-decoration: none;
            padding: 10px 8px;
            border-radius: 6px;
            font-size: 13px;
        }

        .sidebar .menu-items > a:hover {
            background: #30466c;
        }

        .sidebar details {
            margin-bottom: 8px;
        }

        .sidebar summary {
            color: #94a3b8;
        }

        /* Responsive Layout */

        @media (max-width: 800px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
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
                <?= pe($success) ?>
            </p>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if ($error): ?>
            <p class="notice error">
                <?= pe($error) ?>
            </p>
        <?php endif; ?>

        <!-- Product Details Card -->
        <div class="card">

            <h2>Product Details</h2>

            <!-- Product Image -->
            <?php if (!empty($product['productImage'])): ?>

                <p>
                    <img
                        class="preview"
                        src="<?= pe(pimg($product['productImage'])) ?>"
                        alt="Product image"
                    >
                </p>

            <?php endif; ?>

            <!-- Product Information -->
            <table>

                <?php
                $labels = [
                    'productCode'        => 'Product Code',
                    'productName'        => 'Product Name',
                    'productLine'        => 'Product Line',
                    'productScale'       => 'Product Scale',
                    'productVendor'      => 'Product Vendor',
                    'productDescription' => 'Description',
                    'quantityInStock'    => 'Quantity in Stock',
                    'buyPrice'           => 'Buy Price',
                    'MSRP'               => 'MSRP'
                ];

                foreach ($labels as $key => $label):
                ?>

                    <tr>

                        <!-- Field Label -->
                        <th style="width: 230px">
                            <?= pe($label) ?>
                        </th>

                        <!-- Field Value -->
                        <td>
                            <?=
                                $key === 'buyPrice' || $key === 'MSRP'
                                    ? number_format(
                                        (float)$product[$key],
                                        2
                                    )
                                    : nl2br(
                                        pe($product[$key] ?? '')
                                    )
                            ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </table>

            <!-- Action Buttons -->
            <p>

                <a
                    class="btn"
                    href="<?= pe($base) ?>?page=edit&amp;id=<?= rawurlencode($product['productCode']) ?>"
                >
                    Edit
                </a>

                <a
                    class="btn secondary"
                    href="<?= pe($base) ?>"
                >
                    Back
                </a>

            </p>

        </div>

    </main>

</body>
</html>
