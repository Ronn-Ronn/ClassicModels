<?php

declare(strict_types=1);

session_start();

/*
|--------------------------------------------------------------------------
| 1. AUTHENTICATION
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['user_id'])) {
    header('Location: ../views/auth/login.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| 2. ADMINISTRATOR AUTHORIZATION
|--------------------------------------------------------------------------
| Role must be populated from the authenticated database user.
*/

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. Administrator permission required.');
}

/*
|--------------------------------------------------------------------------
| 3. LOAD MODELS
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../models/MenuManagementModel.php';
require_once __DIR__ . '/../models/MenuModel.php';

$model = new MenuManagementModel();

$menuModel = new MenuModel();
$menus = $menuModel->getMenus();

/*
|--------------------------------------------------------------------------
| 4. CSRF PROTECTION
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['menu_csrf'])) {
    $_SESSION['menu_csrf'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| 5. REDIRECT HELPER
|--------------------------------------------------------------------------
*/

$redirect = static function (): never {
    header('Location: MenuController.php', true, 303);
    exit;
};

/*
|--------------------------------------------------------------------------
| 6. HANDLE POST REQUESTS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
    |--------------------------------------------------------------------------
    | VERIFY CSRF TOKEN
    |--------------------------------------------------------------------------
    */

    $submittedToken = (string)($_POST['csrf'] ?? '');

    if (!hash_equals(
        $_SESSION['menu_csrf'],
        $submittedToken
    )) {
        http_response_code(403);
        exit('Invalid security token. Refresh the page and try again.');
    }

    try {

        /*
        |--------------------------------------------------------------------------
        | GET REQUEST ACTION
        |--------------------------------------------------------------------------
        */

        $action = (string)($_POST['action'] ?? '');

        $id = filter_var(
            $_POST['menu_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        /*
        |--------------------------------------------------------------------------
        | DEACTIVATE MENU
        |--------------------------------------------------------------------------
        */

        if ($action === 'deactivate') {

            if ($id === false || $id === null || $id <= 0) {
                throw new RuntimeException('Invalid menu ID.');
            }

            if (!$model->find($id)) {
                throw new RuntimeException('Menu not found.');
            }

            $model->deactivate($id);

            $_SESSION['menu_success'] =
                'Menu deactivated successfully.';

        /*
        |--------------------------------------------------------------------------
        | CREATE / UPDATE MENU
        |--------------------------------------------------------------------------
        */

        } elseif (
            $action === 'create' ||
            $action === 'update'
        ) {

            /*
            |--------------------------------------------------------------------------
            | VALIDATE MENU ID FOR UPDATE
            |--------------------------------------------------------------------------
            */

            if ($action === 'update') {

                if (
                    $id === false ||
                    $id === null ||
                    $id <= 0 ||
                    !$model->find($id)
                ) {
                    throw new RuntimeException('Menu not found.');
                }
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDATE CATEGORY
            |--------------------------------------------------------------------------
            */

            $category = filter_var(
                $_POST['category_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                $category === false ||
                $category === null ||
                $category <= 0 ||
                !$model->categoryExists($category)
            ) {
                throw new RuntimeException(
                    'Select a valid menu category.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDATE PARENT MENU
            |--------------------------------------------------------------------------
            */

            $parentRaw = trim(
                (string)($_POST['parent_id'] ?? '')
            );

            $parent = null;

            if ($parentRaw !== '') {

                $parent = filter_var(
                    $parentRaw,
                    FILTER_VALIDATE_INT
                );

                if (
                    $parent === false ||
                    $parent <= 0
                ) {
                    throw new RuntimeException(
                        'Invalid parent menu.'
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | GET MENU FIELDS
            |--------------------------------------------------------------------------
            */

            $name = trim(
                (string)($_POST['menu_name'] ?? '')
            );

            $url = trim(
                (string)($_POST['menu_url'] ?? '#')
            );

            $icon = trim(
                (string)($_POST['menu_icon'] ?? '')
            );

            $sort = filter_var(
                $_POST['sort_order'] ?? '0',
                FILTER_VALIDATE_INT
            );

            $isActive = isset($_POST['is_active']) ? 1 : 0;

            /*
            |--------------------------------------------------------------------------
            | VALIDATE MENU NAME
            |--------------------------------------------------------------------------
            */

            if (
                $name === '' ||
                mb_strlen($name, 'UTF-8') > 100
            ) {
                throw new RuntimeException(
                    'Menu name must contain 1 to 100 characters.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDATE MENU URL
            |--------------------------------------------------------------------------
            */

            if (
                $url === '' ||
                strlen($url) > 255 ||
                (
                    $url !== '#' &&
                    !str_starts_with($url, '/')
                )
            ) {
                throw new RuntimeException(
                    'URL must be # or a local path starting with /.'
                );
            }

            if (
                str_starts_with($url, '//') ||
                preg_match('/[\x00-\x1F\x7F]/', $url) ||
                str_contains($url, '\\')
            ) {
                throw new RuntimeException(
                    'Invalid menu URL.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDATE ICON NAME
            |--------------------------------------------------------------------------
            */

            if (
                strlen($icon) > 50 ||
                (
                    $icon !== '' &&
                    !preg_match(
                        '/^[a-zA-Z0-9 _-]+$/',
                        $icon
                    )
                )
            ) {
                throw new RuntimeException(
                    'Invalid menu icon name.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDATE SORT ORDER
            |--------------------------------------------------------------------------
            */

            if (
                $sort === false ||
                $sort < 0 ||
                $sort > 99999
            ) {
                throw new RuntimeException(
                    'Sort order must be between 0 and 99999.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDATE PARENT-CHILD RELATIONSHIP
            |--------------------------------------------------------------------------
            | Prevent self-parenting, invalid category relationships,
            | and circular hierarchy.
            */

            $model->validateParent(
                $parent,
                $category,
                $action === 'update' ? $id : null
            );

            /*
            |--------------------------------------------------------------------------
            | PREPARE DATA
            |--------------------------------------------------------------------------
            */

            $data = [
                'category_id' => $category,
                'parent_id'   => $parent,
                'menu_name'   => $name,
                'menu_url'    => $url,
                'menu_icon'   => $icon !== '' ? $icon : null,
                'sort_order'  => $sort,
                'is_active'   => $isActive
            ];

            /*
            |--------------------------------------------------------------------------
            | SAVE MENU
            |--------------------------------------------------------------------------
            */

            $model->save(
                $data,
                $action === 'update' ? $id : null
            );

            $_SESSION['menu_success'] =
                $action === 'create'
                    ? 'Menu created successfully.'
                    : 'Menu updated successfully.';

        } else {

            throw new RuntimeException(
                'Unknown menu action.'
            );
        }

    /*
    |--------------------------------------------------------------------------
    | ERROR HANDLING
    |--------------------------------------------------------------------------
    */

    } catch (RuntimeException $e) {

        $_SESSION['menu_error'] = $e->getMessage();

    } catch (Throwable $e) {

        error_log(
            'Menu Management Error: ' . $e->getMessage()
        );

        $_SESSION['menu_error'] =
            'Unable to process the request. Check server logs.';
    }

    /*
    |--------------------------------------------------------------------------
    | POST / REDIRECT / GET
    |--------------------------------------------------------------------------
    */

    $redirect();
}

/*
|--------------------------------------------------------------------------
| 7. LOAD MENU MANAGEMENT DATA
|--------------------------------------------------------------------------
*/

try {

    $records = $model->all();

    $categories = $model->categories();

    $parents = $model->parentOptions();

} catch (Throwable $e) {

    error_log(
        'Menu Management Loading Error: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('Unable to load Menu Management data.');
}

/*
|--------------------------------------------------------------------------
| 8. FLASH MESSAGES
|--------------------------------------------------------------------------
*/

$success = $_SESSION['menu_success'] ?? '';
$error = $_SESSION['menu_error'] ?? '';

unset(
    $_SESSION['menu_success'],
    $_SESSION['menu_error']
);

/*
|--------------------------------------------------------------------------
| 9. RENDER VIEW
|--------------------------------------------------------------------------
*/

require __DIR__ . '/../views/menus/index.php';
