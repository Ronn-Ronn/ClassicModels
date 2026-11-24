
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

    <title>Order Details | ClassicModels</title>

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

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #f8fafc;
            width: 30%;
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

        .scroll {
            overflow: auto;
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

        <h2>Order Details</h2>

        <div class="scroll">

            <table>

                <?php foreach ($order as $key => $value): ?>

                    <tr>
                        <th>
                            <?= ce($key) ?>
                        </th>

                        <td>
                            <?= ce($value) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </table>

        </div>

        <p>

            <a
                class="btn"
                href="<?= ce($base) ?>?page=edit&amp;id=<?= (int)$order['orderNumber'] ?>"
            >
                Edit
            </a>

            <a
                class="btn secondary"
                href="<?= ce($base) ?>"
            >
                Back
            </a>

        </p>

    </div>

</main>

</body>
</html>
