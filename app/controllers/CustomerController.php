
<?php

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ../views/auth/login.php');
    exit;
}

require_once __DIR__ . '/../models/CustomerModel.php';
require_once __DIR__ . '/../models/MenuModel.php';

/*
|--------------------------------------------------------------------------
| INITIALIZE MODELS
|--------------------------------------------------------------------------
*/

$model = new CustomerModel();

/*
|--------------------------------------------------------------------------
| LOAD DYNAMIC SIDEBAR MENUS
|--------------------------------------------------------------------------
| Assumes MenuModel accepts the existing PDO connection.
| Adjust this line to match your database connection class.
*/

$menuModel = new MenuModel();
$menus = $menuModel->getMenus();

/*
|--------------------------------------------------------------------------
| CSRF PROTECTION
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['customer_csrf'])) {
    $_SESSION['customer_csrf'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| REDIRECT HELPER
|--------------------------------------------------------------------------
*/

$redirect = static function (): void {
    header('Location: CustomerController.php', true, 303);
    exit;
};

/*
|--------------------------------------------------------------------------
| HANDLE POST REQUESTS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['customer_csrf'],
        (string)($_POST['csrf'] ?? '')
    )) {
        http_response_code(403);
        exit('Invalid security token. Refresh the page and try again.');
    }

    $action = (string)($_POST['action'] ?? '');

    $id = filter_var(
        $_POST['customerNumber'] ?? null,
        FILTER_VALIDATE_INT
    );

    if ($id === false || $id === null || $id <= 0) {
        $_SESSION['customer_error'] =
            'Valid customer number is required.';
        $redirect();
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE CREATE / UPDATE DATA
    |--------------------------------------------------------------------------
    */

    if ($action === 'create' || $action === 'update') {

        $fields = [
            'customerName',
            'contactLastName',
            'contactFirstName',
            'phone',
            'addressLine1',
            'addressLine2',
            'city',
            'state',
            'postalCode',
            'country'
        ];

        $data = [];

        foreach ($fields as $field) {
            $data[$field] = trim(
                (string)($_POST[$field] ?? '')
            );
        }

        $required = [
            'customerName',
            'contactLastName',
            'contactFirstName',
            'phone',
            'addressLine1',
            'city',
            'country'
        ];

        foreach ($required as $field) {

            if ($data[$field] === '') {

                $_SESSION['customer_error'] =
                    'Please complete all required fields.';

                $redirect();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | FIELD LENGTH VALIDATION
        |--------------------------------------------------------------------------
        */

        $limits = [
            'customerName' => 50,
            'contactLastName' => 50,
            'contactFirstName' => 50,
            'phone' => 50,
            'addressLine1' => 50,
            'addressLine2' => 50,
            'city' => 50,
            'state' => 50,
            'postalCode' => 15,
            'country' => 50
        ];

        foreach ($limits as $field => $limit) {

            if (strlen($data[$field]) > $limit) {

                $_SESSION['customer_error'] =
                    "$field exceeds $limit characters.";

                $redirect();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | CREDIT LIMIT VALIDATION
        |--------------------------------------------------------------------------
        */

        $credit = trim(
            (string)($_POST['creditLimit'] ?? '0')
        );

        if (
            !is_numeric($credit) ||
            !is_finite((float)$credit) ||
            (float)$credit < 0 ||
            (float)$credit > 99999999.99
        ) {

            $_SESSION['customer_error'] =
                'Enter a valid nonnegative credit limit.';

            $redirect();
        }

        $data['creditLimit'] = number_format(
            (float)$credit,
            2,
            '.',
            ''
        );

        foreach (
            ['addressLine2', 'state', 'postalCode']
            as $field
        ) {

            if ($data[$field] === '') {
                $data[$field] = null;
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | EXECUTE CRUD OPERATIONS
    |--------------------------------------------------------------------------
    */

    try {

        if ($action === 'create') {

            $data['customerNumber'] = $id;

            $model->create($data);

            $_SESSION['customer_success'] =
                'Customer added successfully.';

        } elseif ($action === 'update') {

            if (!$model->find($id)) {
                throw new RuntimeException(
                    'Customer not found.'
                );
            }

            $model->update($id, $data);

            $_SESSION['customer_success'] =
                'Customer updated successfully.';

        } elseif ($action === 'delete') {

            if (!$model->find($id)) {
                throw new RuntimeException(
                    'Customer not found.'
                );
            }

            $model->delete($id);

            $_SESSION['customer_success'] =
                'Customer deleted successfully.';

        } else {

            $_SESSION['customer_error'] =
                'Unknown action.';
        }

    } catch (PDOException $e) {

        if ($e->getCode() === '23000') {

            $_SESSION['customer_error'] =
                $action === 'delete'
                    ? 'Cannot delete: customer may have related orders or payments.'
                    : 'Save failed: customer number may already exist, or a database constraint was violated.';

        } else {

            error_log($e->getMessage());

            $_SESSION['customer_error'] =
                'Database operation failed. Check the server logs.';
        }

    } catch (RuntimeException $e) {

        $_SESSION['customer_error'] = $e->getMessage();
    }

    $redirect();
}

/*
|--------------------------------------------------------------------------
| HANDLE GET REQUESTS
|--------------------------------------------------------------------------
*/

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

/*
|--------------------------------------------------------------------------
| GET CUSTOMER RECORD
|--------------------------------------------------------------------------
*/

$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

$customer = null;

if (in_array(
    $page,
    ['view', 'edit', 'update', 'delete'],
    true
)) {

    if (
        !$id ||
        $id <= 0 ||
        !($customer = $model->find($id))
    ) {

        http_response_code(404);
        exit('Customer not found.');
    }
}

/*
|--------------------------------------------------------------------------
| GET CUSTOMER LIST
|--------------------------------------------------------------------------
*/

$customers = $page === 'index'
    ? $model->all()
    : [];

/*
|--------------------------------------------------------------------------
| FLASH MESSAGES
|--------------------------------------------------------------------------
*/

$success = $_SESSION['customer_success'] ?? '';
$error = $_SESSION['customer_error'] ?? '';

unset(
    $_SESSION['customer_success'],
    $_SESSION['customer_error']
);

/*
|--------------------------------------------------------------------------
| RENDER VIEW
|--------------------------------------------------------------------------
| $menus is now available to the customer views.
*/

require __DIR__ .
    '/../views/customers/' .
    $page .
    '.php';
