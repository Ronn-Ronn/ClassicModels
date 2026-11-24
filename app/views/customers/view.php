
<?php

function ce($v): string
{
    return htmlspecialchars(
        (string)($v ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$base = '/ClassicModels/app/controllers/CustomerController.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Customers | ClassicModels</title>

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

        input {
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }

        .field {
            margin-bottom: 12px;
        }

        .scroll {
            overflow: auto;
        }

        /* Responsive Layout */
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

        <h1>Customer Management</h1>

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

        <!-- Customer Details Card -->
        <div class="card">

            <h2>Customer Details</h2>

            <!-- Customer Information Table -->
            <table>

                <?php foreach ($customer as $key => $value): ?>

                    <tr>

                        <!-- Field Name -->
                        <th>
                            <?= ce($key) ?>
                        </th>

                        <!-- Field Value -->
                        <td>
                            <?= ce($value) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </table>

            <!-- Action Buttons -->
            <p>

                <a
                    class="btn"
                    href="<?= ce($base) ?>?page=edit&amp;id=<?= (int)$customer['customerNumber'] ?>"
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
