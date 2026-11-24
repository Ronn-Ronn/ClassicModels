
<?php

session_start();

/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| LOAD DYNAMIC MENUS
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../models/MenuModel.php';

$menus = [];

try {

    $menuModel = new MenuModel();

    $menus = $menuModel->getMenus();

} catch (Throwable $e) {

    error_log(
        'Dashboard menu loading error: ' . $e->getMessage()
    );

    $menuError = 'Unable to load navigation menus.';
}

/*
|--------------------------------------------------------------------------
| USER INFORMATION
|--------------------------------------------------------------------------
*/

$name = htmlspecialchars(
    $_SESSION['full_name'] ?? 'User',
    ENT_QUOTES,
    'UTF-8'
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>ClassicModels Dashboard</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }

        /*
        |--------------------------------------------------------------------------
        | SIDEBAR
        |--------------------------------------------------------------------------
        */

        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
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
            transition: background 0.2s;
        }

        .sidebar a:hover {
            background: #30466c;
        }

        .sidebar a.active {
            background: #2563eb;
            color: white;
            font-weight: bold;
        }

        /*
        |--------------------------------------------------------------------------
        | MAIN CONTENT
        |--------------------------------------------------------------------------
        */

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        .menu-error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        /*
        |--------------------------------------------------------------------------
        | RESPONSIVE DESIGN
        |--------------------------------------------------------------------------
        */

        @media (max-width: 700px) {

            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
            }

        }

    </style>

</head>

<body>

    <!-- DYNAMIC SIDEBAR -->

    <?php
    require_once __DIR__ . '/layouts/sidebar.php';
    ?>

    <!-- MAIN CONTENT -->

    <main class="main-content">

        <h1>ClassicModels Management System</h1>
        <p>Welcome to the ClassicModels MVC Application.</p>


        <?php if (!empty($menuError)): ?>

            <div class="menu-error">
                <?= htmlspecialchars(
                    $menuError,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

        <?php endif; ?>

        <div class="card">

            <h2>Welcome, <?= $name ?>!</h2>

            <p>ClassicModels Management System</p>

            <p>
                Select a menu from the sidebar to continue.
            </p>

        </div>

    </main>

</body>
</html>
