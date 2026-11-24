
<?php

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ../views/auth/login.php');
    exit;
}

require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/MenuModel.php';

// CSRF Protection
if (empty($_SESSION['order_csrf'])) {
    $_SESSION['order_csrf'] = bin2hex(random_bytes(32));
}

$model = new OrderModel();

// Load dynamic sidebar menus before rendering views.
$menuModel = new MenuModel();
$menus = $menuModel->getMenus();

// Redirect function
$redirect = static function (): void {
    header('Location: OrderController.php', true, 303);
    exit;
};

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['order_csrf'],
        (string)($_POST['csrf'] ?? '')
    )) {
        http_response_code(403);
        exit('Invalid security token. Refresh the page and try again.');
    }

    $action = (string)($_POST['action'] ?? '');

    $id = filter_var(
        $_POST['orderNumber'] ?? null,
        FILTER_VALIDATE_INT
    );

    if ($id === false || $id === null || $id <= 0) {
        $_SESSION['order_error'] = 'Valid order number is required.';
        $redirect();
    }

    // Validate CREATE and UPDATE
    if ($action === 'create' || $action === 'update') {

        $data = [];

        // Validate dates
        $dateFields = ['orderDate', 'requiredDate'];

        foreach ($dateFields as $field) {
            $value = trim((string)($_POST[$field] ?? ''));

            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

            if (!$date || $date->format('Y-m-d') !== $value) {
                $_SESSION['order_error'] = "Invalid $field.";
                $redirect();
            }

            $data[$field] = $value;
        }

        // Optional shipped date
        $shippedDate = trim((string)($_POST['shippedDate'] ?? ''));

        if ($shippedDate !== '') {
            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $shippedDate
            );

            if (!$date || $date->format('Y-m-d') !== $shippedDate) {
                $_SESSION['order_error'] = 'Invalid shipped date.';
                $redirect();
            }
        }

        $data['shippedDate'] = $shippedDate !== ''
            ? $shippedDate
            : null;

        // Validate order status
        $allowedStatuses = [
            'In Process',
            'Shipped',
            'Cancelled',
            'Resolved',
            'Disputed',
            'On Hold'
        ];

        $status = trim((string)($_POST['status'] ?? ''));

        if (!in_array($status, $allowedStatuses, true)) {
            $_SESSION['order_error'] = 'Invalid order status.';
            $redirect();
        }

        $data['status'] = $status;

        // Validate comments
        $comments = trim((string)($_POST['comments'] ?? ''));

        $data['comments'] = $comments !== ''
            ? $comments
            : null;

        // Validate customer number
        $customerNumber = filter_var(
            $_POST['customerNumber'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $customerNumber === false ||
            $customerNumber === null ||
            $customerNumber <= 0
        ) {
            $_SESSION['order_error'] = 'Valid customer number is required.';
            $redirect();
        }

        $data['customerNumber'] = $customerNumber;

        // Validate date sequence
        if ($data['requiredDate'] < $data['orderDate']) {
            $_SESSION['order_error'] =
                'Required date cannot be earlier than order date.';
            $redirect();
        }
    }

    // Execute CRUD operations
    try {

        if ($action === 'create') {

            $data['orderNumber'] = $id;

            $model->create($data);

            $_SESSION['order_success'] =
                'Order added successfully.';

        } elseif ($action === 'update') {

            if (!$model->find($id)) {
                throw new RuntimeException('Order not found.');
            }

            $model->update($id, $data);

            $_SESSION['order_success'] =
                'Order updated successfully.';

        } elseif ($action === 'delete') {

            if (!$model->find($id)) {
                throw new RuntimeException('Order not found.');
            }

            $model->delete($id);

            $_SESSION['order_success'] =
                'Order deleted successfully.';

        } else {

            $_SESSION['order_error'] = 'Unknown action.';
        }

    } catch (PDOException $e) {

        if ($e->getCode() === '23000') {

            $_SESSION['order_error'] =
                $action === 'delete'
                ? 'Cannot delete: order may have related order details.'
                : 'Save failed: order number may already exist, customer number may not exist, or a database constraint was violated.';

        } else {

            error_log($e->getMessage());

            $_SESSION['order_error'] =
                'Database operation failed. Check the server logs.';
        }

    } catch (RuntimeException $e) {

        $_SESSION['order_error'] = $e->getMessage();
    }

    $redirect();
}

// Handle GET requests
$page = (string)($_GET['page'] ?? 'index');

$allowed = [
    'index',
    'create',
    'view',
    'edit',
    'update',
    'delete'
];

if (!in_array($page, $allowed, true)) {
    http_response_code(404);
    exit('Page not found.');
}

// Get order ID
$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

$order = null;

// Find order for selected pages
if (in_array(
    $page,
    ['view', 'edit', 'update', 'delete'],
    true
)) {

    if (
        !$id ||
        $id <= 0 ||
        !($order = $model->find($id))
    ) {
        http_response_code(404);
        exit('Order not found.');
    }
}

// Retrieve all orders
$orders = $page === 'index'
    ? $model->all()
    : [];

// Flash messages
$success = $_SESSION['order_success'] ?? '';
$error = $_SESSION['order_error'] ?? '';

unset(
    $_SESSION['order_success'],
    $_SESSION['order_error']
);

// Load view
require __DIR__ . '/../views/orders/' . $page . '.php';
