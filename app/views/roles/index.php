<?php
/** @var array $roles */
/** @var string $csrfToken */
/** @var array|null $flash */

function roleEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$roles = $roles ?? [];
$permissionMenus = $permissionMenus ?? [];
$rolePermissions = $rolePermissions ?? [];
$csrfToken = $csrfToken ?? '';
$flash = $flash ?? null;
$rolePostUrl = 'RoleController.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Role Management | ClassicModels</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        :root {
            --nav: #17243b;
            --accent: #2563eb;
        }

        body {
            background: #f3f6fb;
            color: #1e293b;
            font-family: Segoe UI, Arial, sans-serif;
        }

        .sidebar {
            width: 245px;
            position: fixed;
            inset: 0 auto 0 0;
            background: var(--nav);
            padding: 24px 16px;
            color: white;
        }

        .sidebar .brand {
            font-size: 20px;
            font-weight: 700;
            padding: 8px 12px 24px;
        }

        .sidebar a {
            display: block;
            color: #dbe4f0;
            text-decoration: none;
            padding: 12px 14px;
            border-radius: 9px;
            margin: 4px 0;
        }

        .sidebar a.active,
        .sidebar a:hover {
            background: #2d4363;
            color: white;
        }

        .main {
            margin-left: 245px;
            padding: 32px;
        }

        .panel {
            background: white;
            border-radius: 14px;
            box-shadow: 0 5px 22px #10233c0d;
            padding: 24px;
        }

        .page-title {
            font-weight: 700;
        }

        .table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .table td,
        .table th {
            vertical-align: middle;
            padding: 13px;
        }

        .role-avatar {
            background: #eaf1ff;
            color: #2563eb;
            width: 37px;
            height: 37px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
        }

        .badge-active {
            background: #dcfce7;
            color: #166534;
        }

        .badge-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .action-btn {
            min-width: 36px;
        }

        .modal-header {
            background: #f8fafc;
        }

        @media (max-width: 900px) {
            .sidebar {
                position: relative;
                width: auto;
            }

            .main {
                margin-left: 0;
                padding: 18px;
            }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-layer-group me-2"></i>
            ClassicModels
        </div>

        <div class="text-uppercase text-secondary small px-3 mb-2">
            Administration
        </div>

        <a href="MenuController.php">
            <i class="fa-solid fa-bars me-2"></i>
            Menu Management
        </a>

        <a href="RoleController.php" class="active">
            <i class="fa-solid fa-user-shield me-2"></i>
            Role Management
        </a>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h2 class="page-title mb-1">Role Management</h2>
                <div class="text-secondary">Create, update, and manage user roles.</div>
            </div>

            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
                <i class="fa-solid fa-plus me-2"></i>
                Add Role
            </button>
        </div>

        <!-- FLASH MESSAGE -->
        <?php if (is_array($flash) && isset($flash['message'])): ?>
            <div
                class="alert alert-<?= in_array($flash['type'] ?? '', ['success', 'danger', 'warning', 'info'], true)
                    ? roleEscape($flash['type'])
                    : 'info' ?> alert-dismissible fade show"
                role="alert"
            >
                <?= roleEscape($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- ROLES TABLE -->
        <section class="panel">
            <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                <h5 class="mb-0">
                    System Roles
                    <span class="badge text-bg-light border ms-1"><?= count($roles) ?></span>
                </h5>

                <div>
                    <label class="visually-hidden" for="searchRoles">Search roles</label>
                    <input id="searchRoles" class="form-control" type="search" placeholder="Search roles...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle" id="rolesTable">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Description</th>
                            <th>Users</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($roles as $role): ?>
                            <?php
                            $id = (int) $role['role_id'];
                            $count = (int) $role['user_count'];
                            $protected = in_array(
                                strtolower((string) $role['role_name']),
                                ['admin', 'super admin'],
                                true
                            );
                            $canDelete = !$protected && $count === 0;
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="role-avatar">
                                            <i class="fa-solid fa-shield-halved"></i>
                                        </span>
                                        <div>
                                            <strong><?= roleEscape($role['role_name']) ?></strong>
                                            <div class="text-secondary small">ID: <?= $id ?></div>
                                        </div>
                                    </div>
                                </td>

                                <td><?= roleEscape($role['description'] ?: '—') ?></td>
                                <td><?= $count ?></td>

                                <td>
                                    <span class="badge rounded-pill <?= $role['status'] === 'ACTIVE' ? 'badge-active' : 'badge-inactive' ?>">
                                        <?= roleEscape($role['status']) ?>
                                    </span>
                                </td>

                                <td class="text-end text-nowrap">
                                    <!-- MENU PERMISSIONS -->
                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary btn-sm action-btn permissions-role"
                                        title="Manage menu permissions"
                                        data-bs-toggle="modal"
                                        data-bs-target="#permissionsModal"
                                        data-id="<?= $id ?>"
                                        data-name="<?= roleEscape($role['role_name']) ?>"
                                        <?= $protected ? 'disabled' : '' ?>
                                    >
                                        <i class="fa-solid fa-key"></i>
                                    </button>

                                    <!-- EDIT ROLE -->
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm action-btn edit-role"
                                        title="Edit role"
                                        aria-label="Edit <?= roleEscape($role['role_name']) ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editModal"
                                        data-id="<?= $id ?>"
                                        data-name="<?= roleEscape($role['role_name']) ?>"
                                        data-description="<?= roleEscape($role['description']) ?>"
                                        data-status="<?= roleEscape($role['status']) ?>"
                                    >
                                        <i class="fa-solid fa-pen"></i>
                                    </button>

                                    <!-- DELETE ROLE -->
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger btn-sm action-btn delete-role"
                                        title="<?= $canDelete ? 'Delete role' : 'Cannot delete protected or assigned role' ?>"
                                        aria-label="Delete <?= roleEscape($role['role_name']) ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal"
                                        data-id="<?= $id ?>"
                                        data-name="<?= roleEscape($role['role_name']) ?>"
                                        <?= $canDelete ? '' : 'disabled' ?>
                                    >
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div id="noResults" class="text-center text-secondary py-4 d-none">
                    No matching roles found.
                </div>

                <?php if (!$roles): ?>
                    <div class="text-center text-secondary py-4">
                        No roles found. Add your first role.
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- CREATE ROLE MODAL -->
    <div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= roleEscape($rolePostUrl) ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="createTitle">Add Role</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= roleEscape($csrfToken) ?>">
                    <input type="hidden" name="action" value="create">

                    <div class="mb-3">
                        <label for="createName" class="form-label">
                            Role Name <span class="text-danger">*</span>
                        </label>
                        <input id="createName" name="role_name" class="form-control" maxlength="100" required>
                    </div>

                    <div class="mb-3">
                        <label for="createDescription" class="form-label">Description</label>
                        <textarea id="createDescription" name="description" class="form-control" rows="3" maxlength="255"></textarea>
                    </div>

                    <div>
                        <label for="createStatus" class="form-label">Status</label>
                        <select id="createStatus" name="status" class="form-select">
                            <option value="ACTIVE">Active</option>
                            <option value="INACTIVE">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit">Save Role</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT ROLE MODAL -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= roleEscape($rolePostUrl) ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="editTitle">Edit Role</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= roleEscape($csrfToken) ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="role_id" id="editId">

                    <div class="mb-3">
                        <label for="editName" class="form-label">
                            Role Name <span class="text-danger">*</span>
                        </label>
                        <input id="editName" name="role_name" class="form-control" maxlength="100" required>
                    </div>

                    <div class="mb-3">
                        <label for="editDescription" class="form-label">Description</label>
                        <textarea id="editDescription" name="description" class="form-control" rows="3" maxlength="255"></textarea>
                    </div>

                    <div>
                        <label for="editStatus" class="form-label">Status</label>
                        <select id="editStatus" name="status" class="form-select">
                            <option value="ACTIVE">Active</option>
                            <option value="INACTIVE">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Role</button>
                </div>
            </form>
        </div>
    </div>

    <!-- DELETE ROLE MODAL -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= roleEscape($rolePostUrl) ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteTitle">Delete Role</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= roleEscape($csrfToken) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="role_id" id="deleteId">

                    <p>Are you sure you want to delete <strong id="deleteName"></strong>?</p>
                    <p class="text-danger small mb-0">This action cannot be undone.</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Role</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ROLE MENU PERMISSIONS MODAL -->
    <div class="modal fade" id="permissionsModal" tabindex="-1" aria-labelledby="permissionsTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content" method="post" action="<?= roleEscape($rolePostUrl) ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="permissionsTitle">
                        Menu Permissions: <span id="permissionsRoleName"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= roleEscape($csrfToken) ?>">
                    <input type="hidden" name="action" value="save_permissions">
                    <input type="hidden" name="role_id" id="permissionsRoleId">

                    <p class="text-secondary small">
                        Select the active menus accessible to this role.
                        Access to pages must also be enforced on the server.
                    </p>

                    <div class="row g-2">
                        <?php foreach ($permissionMenus as $menu): ?>
                            <?php if (!(int) $menu['is_active']) continue; ?>

                            <div class="col-md-6">
                                <label class="border rounded p-2 d-flex align-items-center gap-2 w-100">
                                    <input
                                        class="form-check-input permission-checkbox mt-0"
                                        type="checkbox"
                                        name="menu_ids[]"
                                        value="<?= (int) $menu['menu_id'] ?>"
                                    >
                                    <span>
                                        <?= roleEscape($menu['menu_name']) ?>
                                        <small class="text-secondary">
                                            (<?= roleEscape($menu['category_name']) ?>)
                                        </small>
                                    </span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Permissions</button>
                </div>
            </form>
        </div>
    </div>

    <!-- INITIAL ROLE PERMISSIONS DATA -->
    <script type="application/json" id="rolePermissionData"><?= json_encode(
        $rolePermissions,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const permissionData = JSON.parse(
            document.getElementById('rolePermissionData').textContent
        );

        // LOAD ROLE MENU PERMISSIONS
        document.querySelectorAll('.permissions-role').forEach(button => {
            button.addEventListener('click', () => {
                document.getElementById('permissionsRoleId').value = button.dataset.id;
                document.getElementById('permissionsRoleName').textContent = button.dataset.name;

                const selected = (permissionData[button.dataset.id] || []).map(Number);

                document.querySelectorAll('.permission-checkbox').forEach(box => {
                    box.checked = selected.includes(Number(box.value));
                });
            });
        });

        // POPULATE EDIT ROLE FORM
        document.querySelectorAll('.edit-role').forEach(button => {
            button.addEventListener('click', () => {
                document.getElementById('editId').value = button.dataset.id;
                document.getElementById('editName').value = button.dataset.name;
                document.getElementById('editDescription').value = button.dataset.description;
                document.getElementById('editStatus').value = button.dataset.status;
            });
        });

        // POPULATE DELETE ROLE FORM
        document.querySelectorAll('.delete-role').forEach(button => {
            button.addEventListener('click', () => {
                document.getElementById('deleteId').value = button.dataset.id;
                document.getElementById('deleteName').textContent = button.dataset.name;
            });
        });

        // FILTER ROLES TABLE
        document.getElementById('searchRoles').addEventListener('input', function () {
            const search = this.value.trim().toLowerCase();
            let shown = 0;

            document.querySelectorAll('#rolesTable tbody tr').forEach(row => {
                const match = row.textContent.toLowerCase().includes(search);
                row.classList.toggle('d-none', !match);

                if (match) {
                    shown++;
                }
            });

            document.getElementById('noResults').classList.toggle(
                'd-none',
                shown !== 0 || !document.querySelector('#rolesTable tbody tr')
            );
        });
    </script>
</body>
</html>
