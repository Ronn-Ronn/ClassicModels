<?php declare(strict_types=1);

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ../views/auth/login.php');
    exit;
}

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/RoleMenuModel.php';


// Database connection
$db = (new Database())->connect();


// Administrator verification
$s = $db->prepare("
    SELECT r.role_name
    FROM users_account u
    JOIN roles r
        ON r.role_id = u.role_id
    WHERE u.id = ?
      AND r.status = 'ACTIVE'
");

$s->execute([
    (int) $_SESSION['user_id']
]);

if (strtolower((string) $s->fetchColumn()) !== 'admin') {
    http_response_code(403);
    exit('Administrator permission required.');
}


// Initialize model
$model = new RoleMenuModel();


// Generate CSRF token
if (empty($_SESSION['role_menu_csrf'])) {
    $_SESSION['role_menu_csrf'] = bin2hex(random_bytes(32));
}


// Retrieve roles
$roles = $model->roles();

$selectedRole = (int) (
    $_GET['role_id'] ?? ($roles[0]['role_id'] ?? 0)
);


// ========================================
// HANDLE POST REQUEST
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // Validate CSRF token
        if (!hash_equals(
            $_SESSION['role_menu_csrf'],
            (string) ($_POST['csrf_token'] ?? '')
        )) {
            throw new RuntimeException('Invalid security token.');
        }

        // Validate action
        if (($_POST['action'] ?? '') !== 'save') {
            throw new RuntimeException('Invalid action.');
        }

        // Validate role ID
        $id = filter_var(
            $_POST['role_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id < 1) {
            throw new RuntimeException('Invalid role.');
        }

        $selectedRole = $id;

        // Retrieve selected menu IDs
        $ids = $_POST['menu_ids'] ?? [];

        if (!is_array($ids)) {
            throw new RuntimeException('Invalid menu selection.');
        }

        // Save menu assignments
        $model->save($id, $ids);

        $_SESSION['role_menu_flash'] = [
            'type'    => 'success',
            'message' => 'Menu assignments saved.'
        ];

    } catch (Throwable $e) {

        error_log('Role menu save: ' . $e->getMessage());

        $_SESSION['role_menu_flash'] = [
            'type'    => 'danger',
            'message' => $e instanceof PDOException
                ? 'Unable to save permissions. Check database setup.'
                : $e->getMessage()
        ];
    }

    header(
        'Location: RoleMenuController.php?role_id=' . $selectedRole,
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
// VALIDATE SELECTED ROLE
// ========================================

$validIds = array_map(
    static fn($r) => (int) $r['role_id'],
    $roles
);

if (
    $selectedRole &&
    !in_array($selectedRole, $validIds, true)
) {
    $selectedRole = 0;
}


// ========================================
// RETRIEVE MENU ASSIGNMENTS
// ========================================

$menus = $model->menus();

$assigned = $selectedRole
    ? $model->assigned($selectedRole)
    : [];


// ========================================
// GET SELECTED ROLE INFORMATION
// ========================================

$selectedRecord = null;

foreach ($roles as $r) {

    if ((int) $r['role_id'] === $selectedRole) {
        $selectedRecord = $r;
        break;
    }
}


// ========================================
// CHECK PROTECTED ROLES
// ========================================

$protected = $selectedRecord && in_array(
    strtolower($selectedRecord['role_name']),
    ['admin', 'super admin'],
    true
);


// ========================================
// DETERMINE EDIT PERMISSION
// ========================================

$canEdit = $selectedRecord
    && !$protected
    && $selectedRecord['status'] === 'ACTIVE';


// ========================================
// FLASH MESSAGE
// ========================================

$flash = $_SESSION['role_menu_flash'] ?? null;

unset($_SESSION['role_menu_flash']);


// ========================================
// CSRF TOKEN
// ========================================

$csrfToken = $_SESSION['role_menu_csrf'];


// ========================================
// LOAD VIEW
// ========================================

require __DIR__ . '/../views/role_menus/index.php';
