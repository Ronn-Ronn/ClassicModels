<?php
declare(strict_types=1);

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ../views/auth/login.php');
    exit;
}

// Authorize against the current database role, not an unverified session flag.
require_once __DIR__ . '/../core/Database.php';

try {
    $authDb = (new Database())->connect();
    $authStmt = $authDb->prepare(
        "SELECT 1 FROM users_account u
         INNER JOIN roles r ON r.role_id = u.role_id
         WHERE u.id = :user_id
           AND LOWER(r.role_name) = 'admin'
           AND r.status = 'ACTIVE'
         LIMIT 1"
    );
    $authStmt->execute(['user_id' => (int) $_SESSION['user_id']]);
    $authorized = (bool) $authStmt->fetchColumn();
} catch (PDOException $e) {
    error_log('Role authorization failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to verify permissions.');
}

if (!$authorized) {
    http_response_code(403);
    exit('Administrator permission required.');
}

require_once __DIR__ . '/../models/RoleModel.php';
require_once __DIR__ . '/../models/RolePermissionModel.php';

$model = new RoleModel();
$permissionModel = new RolePermissionModel();

if (empty($_SESSION['role_csrf'])) {
    $_SESSION['role_csrf'] = bin2hex(random_bytes(32));
}

$redirect = static function (): never {
    header('Location: RoleController.php', true, 303);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $submittedToken = (string) ($_POST['csrf_token'] ?? '');
        if (!hash_equals((string) $_SESSION['role_csrf'], $submittedToken)) {
            throw new RuntimeException('Invalid or expired form token. Please try again.');
        }

        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save_permissions') {
            $id = filter_var($_POST['role_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) throw new InvalidArgumentException('Invalid role ID.');
            $menuIds = $_POST['menu_ids'] ?? [];
            if (!is_array($menuIds)) throw new InvalidArgumentException('Invalid menu selection.');
            foreach ($menuIds as $menuId) {
                if (!is_scalar($menuId) || !ctype_digit((string)$menuId) || (int)$menuId < 1) throw new InvalidArgumentException('Invalid menu ID.');
            }
            $permissionModel->save((int)$id, $menuIds);
            $_SESSION['role_flash'] = ['type'=>'success','message'=>'Menu permissions saved successfully.'];
        } elseif ($action === 'create') {
            $model->create([
                'role_name' => $_POST['role_name'] ?? '',
                'description' => $_POST['description'] ?? '',
                'status' => $_POST['status'] ?? 'ACTIVE',
            ]);
            $_SESSION['role_flash'] = ['type' => 'success', 'message' => 'Role created successfully.'];
        } elseif ($action === 'update') {
            $id = filter_var($_POST['role_id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id < 1) {
                throw new InvalidArgumentException('Invalid role ID.');
            }
            $model->update($id, [
                'role_name' => $_POST['role_name'] ?? '',
                'description' => $_POST['description'] ?? '',
                'status' => $_POST['status'] ?? 'ACTIVE',
            ]);
            $_SESSION['role_flash'] = ['type' => 'success', 'message' => 'Role updated successfully.'];
        } elseif ($action === 'delete') {
            $id = filter_var($_POST['role_id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id < 1) {
                throw new InvalidArgumentException('Invalid role ID.');
            }
            $model->delete($id);
            $_SESSION['role_flash'] = ['type' => 'success', 'message' => 'Role deleted successfully.'];
        } else {
            throw new InvalidArgumentException('Unknown action.');
        }
    } catch (PDOException $e) {
        error_log('Role CRUD database error: ' . $e->getMessage());
        $message = $e->getCode() === '23000'
            ? 'Role name already exists, or the role is referenced by another record.'
            : 'Unable to save changes due to a database error.';
        $_SESSION['role_flash'] = ['type' => 'danger', 'message' => $message];
    } catch (Throwable $e) {
        $_SESSION['role_flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
    }
    $redirect();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Method not allowed.');
}

$roles = $model->all();
$permissionMenus = $permissionModel->menus();
$rolePermissions = $permissionModel->assignments();
$csrfToken = $_SESSION['role_csrf'];
$flash = $_SESSION['role_flash'] ?? null;
unset($_SESSION['role_flash']);

$viewPath = __DIR__ . '/../views/roles/index.php';
if (!is_file($viewPath)) {
    http_response_code(500);
    exit('Role Management view is missing: app/views/roles/index.php');
}
require $viewPath;
