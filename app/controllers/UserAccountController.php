<?php declare(strict_types=1);


// ========================================
// SESSION MANAGEMENT
// ========================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    header('Location: ../views/auth/login.php');
    exit;
}


// ========================================
// LOAD MODEL
// ========================================

require_once __DIR__ . '/../models/UserAccountModel.php';

$model = new UserAccountModel();


// ========================================
// DATABASE CONNECTION
// ========================================

$db = (new Database())->connect();


// ========================================
// ADMINISTRATOR VERIFICATION
// ========================================

$s = $db->prepare("
    SELECT LOWER(r.role_name)
    FROM users_account u
    JOIN roles r
        ON r.role_id = u.role_id
    WHERE u.id = ?
      AND r.status = 'ACTIVE'
");

$s->execute([
    (int) $_SESSION['user_id']
]);

if (!in_array(
    (string) $s->fetchColumn(),
    ['admin', 'super admin'],
    true
)) {
    http_response_code(403);
    exit('Administrator permission required.');
}


// ========================================
// GENERATE CSRF TOKEN
// ========================================

if (empty($_SESSION['user_account_csrf'])) {
    $_SESSION['user_account_csrf'] = bin2hex(
        random_bytes(32)
    );
}


// ========================================
// HANDLE POST REQUEST
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // Validate CSRF token
        if (!hash_equals(
            $_SESSION['user_account_csrf'],
            (string) ($_POST['csrf_token'] ?? '')
        )) {
            throw new RuntimeException(
                'Invalid CSRF token.'
            );
        }


        // Get requested action
        $action = (string) ($_POST['action'] ?? '');


        // CREATE USER
        if ($action === 'create') {

            $model->create($_POST);

        }

        // UPDATE OR DELETE USER
        elseif ($action === 'update' || $action === 'delete') {

            $id = filter_var(
                $_POST['id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                $id === false ||
                $id === null ||
                $id < 1
            ) {
                throw new InvalidArgumentException(
                    'Invalid user ID.'
                );
            }


            // UPDATE
            if ($action === 'update') {

                $model->update(
                    $id,
                    $_POST,
                    (int) $_SESSION['user_id']
                );

            }

            // DELETE
            else {

                $model->delete(
                    $id,
                    (int) $_SESSION['user_id']
                );

            }

        }

        // INVALID ACTION
        else {

            throw new InvalidArgumentException(
                'Unknown action.'
            );

        }


        // Success notification
        $_SESSION['user_account_flash'] = [
            'type'    => 'success',
            'message' => 'User account ' .
                (
                    $action === 'create'
                        ? 'created'
                        : (
                            $action === 'update'
                                ? 'updated'
                                : 'deleted'
                        )
                ) .
                ' successfully.'
        ];

    }


    // ====================================
    // DATABASE ERROR
    // ====================================

    catch (PDOException $e) {

        error_log(
            'User account database error: ' .
            $e->getMessage()
        );

        $_SESSION['user_account_flash'] = [
            'type'    => 'danger',
            'message' => $e->getCode() === '23000'
                ? 'Username already exists or this account is referenced by other records.'
                : 'Database error. Check server logs.'
        ];

    }


    // ====================================
    // VALIDATION ERROR
    // ====================================

    catch (InvalidArgumentException | RuntimeException $e) {

        $_SESSION['user_account_flash'] = [
            'type'    => 'danger',
            'message' => $e->getMessage()
        ];

    }


    // ====================================
    // UNEXPECTED ERROR
    // ====================================

    catch (Throwable $e) {

        error_log(
            'User account error: ' .
            $e->getMessage()
        );

        $_SESSION['user_account_flash'] = [
            'type'    => 'danger',
            'message' => 'Unexpected error. Check server logs.'
        ];

    }


    // Redirect after processing
    header(
        'Location: UserAccountController.php',
        true,
        303
    );

    exit;
}


// ========================================
// VALIDATE REQUEST METHOD
// ========================================

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {

    http_response_code(405);

    header('Allow: GET, POST');

    exit;
}


// ========================================
// RETRIEVE USER ACCOUNTS
// ========================================

$users = $model->all();


// ========================================
// RETRIEVE ROLES
// ========================================

$roles = $model->roles();


// ========================================
// PREPARE CSRF TOKEN
// ========================================

$csrfToken = $_SESSION['user_account_csrf'];


// ========================================
// RETRIEVE FLASH MESSAGE
// ========================================

$flash = $_SESSION['user_account_flash'] ?? null;

unset($_SESSION['user_account_flash']);


// ========================================
// LOAD VIEW
// ========================================

require __DIR__ . '/../views/users/index.php';
