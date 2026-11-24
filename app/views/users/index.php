
<?php
function userEsc($v): string
{
    return htmlspecialchars(
        (string) ($v ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Account Management | ClassicModels</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Font Awesome -->
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f3f6fb;
            color: #1e293b;
            font-family: Segoe UI, Arial;
        }

        .sidebar {
            width: 245px;
            position: fixed;
            inset: 0 auto 0 0;
            background: #17243b;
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

        .sidebar a:hover,
        .sidebar a.active {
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

        .table td,
        .table th {
            vertical-align: middle;
            padding: 13px;
        }

        .table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 13px;
            text-transform: uppercase;
        }

        .avatar {
            background: #eaf1ff;
            color: #2563eb;
            border-radius: 10px;
            padding: 10px;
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

    <!-- =========================================
         SIDEBAR NAVIGATION
    ========================================== -->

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

        <a href="RoleController.php">
            <i class="fa-solid fa-user-shield me-2"></i>
            Role Management
        </a>

        <a href="RoleMenuController.php">
            <i class="fa-solid fa-key me-2"></i>
            Role Menu Assignment
        </a>

        <a href="UserAccountController.php" class="active">
            <i class="fa-solid fa-users me-2"></i>
            User Accounts
        </a>

    </aside>


    <!-- =========================================
         MAIN CONTENT
    ========================================== -->

    <main class="main">

        <!-- PAGE HEADER -->

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

            <div>
                <h2 class="fw-bold mb-1">
                    User Account Management
                </h2>

                <div class="text-secondary">
                    Create, edit and manage user accounts.
                </div>
            </div>

            <button
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#createModal"
            >
                <i class="fa-solid fa-plus me-2"></i>
                Add User
            </button>

        </div>


        <!-- FLASH MESSAGE -->

        <?php if (is_array($flash)): ?>

            <div class="alert alert-<?= userEsc($flash['type']) ?> alert-dismissible fade show">

                <?= userEsc($flash['message']) ?>

                <button
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close"
                ></button>

            </div>

        <?php endif; ?>


        <!-- =========================================
             USERS TABLE
        ========================================== -->

        <section class="panel">

            <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">

                <h5>
                    System Users

                    <span class="badge text-bg-light border">
                        <?= count($users) ?>
                    </span>
                </h5>

                <input
                    class="form-control"
                    id="searchUsers"
                    type="search"
                    style="max-width: 260px"
                    placeholder="Search users..."
                >

            </div>


            <div class="table-responsive">

                <table class="table table-hover" id="usersTable">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($users as $u): ?>

                            <tr>

                                <td>
                                    <?= (int) $u['id'] ?>
                                </td>

                                <td>
                                    <span class="avatar me-2">
                                        <i class="fa-solid fa-user"></i>
                                    </span>

                                    <?= userEsc($u['username']) ?>
                                </td>

                                <td>
                                    <?= userEsc($u['full_name']) ?>
                                </td>

                                <td>
                                    <span class="badge <?= ($u['role_status'] ?? '') === 'ACTIVE'
                                        ? 'text-bg-success'
                                        : 'text-bg-secondary' ?>">

                                        <?= userEsc($u['role_name'] ?? 'Unassigned') ?>

                                    </span>
                                </td>

                                <td class="text-nowrap">

                                    <!-- EDIT BUTTON -->

                                    <button
                                        class="btn btn-sm btn-outline-primary edit-user"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editModal"
                                        data-id="<?= (int) $u['id'] ?>"
                                        data-username="<?= userEsc($u['username']) ?>"
                                        data-full-name="<?= userEsc($u['full_name']) ?>"
                                        data-role-id="<?= (int) $u['role_id'] ?>"
                                        title="Edit"
                                    >
                                        <i class="fa-solid fa-pen"></i>
                                    </button>


                                    <!-- DELETE BUTTON -->

                                    <button
                                        class="btn btn-sm btn-outline-danger delete-user"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal"
                                        data-id="<?= (int) $u['id'] ?>"
                                        data-username="<?= userEsc($u['username']) ?>"
                                        <?= (int) $u['id'] === (int) $_SESSION['user_id']
                                            ? 'disabled title="Cannot delete yourself"'
                                            : '' ?>
                                    >
                                        <i class="fa-solid fa-trash"></i>
                                    </button>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>


                <div
                    class="text-center text-secondary d-none py-3"
                    id="noResults"
                >
                    No matching users found.
                </div>

            </div>

        </section>

    </main>


    <!-- =========================================
         CREATE USER MODAL
    ========================================== -->

    <div class="modal fade" id="createModal" tabindex="-1">

        <div class="modal-dialog modal-dialog-centered">

            <form
                class="modal-content"
                method="post"
                action="UserAccountController.php"
            >

                <div class="modal-header">

                    <h5 class="modal-title">
                        Add User
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>

                </div>


                <div class="modal-body">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= userEsc($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="create"
                    >


                    <!-- USERNAME -->

                    <div class="mb-3">

                        <label class="form-label">
                            Username
                        </label>

                        <input
                            name="username"
                            class="form-control"
                            maxlength="50"
                            required
                        >

                    </div>


                    <!-- FULL NAME -->

                    <div class="mb-3">

                        <label class="form-label">
                            Full Name
                        </label>

                        <input
                            name="full_name"
                            class="form-control"
                            maxlength="100"
                            required
                        >

                    </div>


                    <!-- PASSWORD -->

                    <div class="mb-3">

                        <label class="form-label">
                            Password (minimum 12 characters)
                        </label>

                        <input
                            name="password"
                            type="password"
                            class="form-control"
                            minlength="12"
                            autocomplete="new-password"
                            required
                        >

                    </div>


                    <!-- ROLE -->

                    <div class="mb-3">

                        <label class="form-label">
                            Role
                        </label>

                        <select
                            name="role_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select role
                            </option>

                            <?php foreach ($roles as $r): ?>

                                <option value="<?= (int) $r['role_id'] ?>">
                                    <?= userEsc($r['role_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-light border"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Create User
                    </button>

                </div>

            </form>

        </div>

    </div>


    <!-- =========================================
         EDIT USER MODAL
    ========================================== -->

    <div class="modal fade" id="editModal" tabindex="-1">

        <div class="modal-dialog modal-dialog-centered">

            <form
                class="modal-content"
                method="post"
                action="UserAccountController.php"
            >

                <div class="modal-header">

                    <h5 class="modal-title">
                        Edit User
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>

                </div>


                <div class="modal-body">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= userEsc($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="update"
                    >

                    <input
                        type="hidden"
                        name="id"
                        id="editId"
                    >


                    <!-- USERNAME -->

                    <div class="mb-3">

                        <label class="form-label">
                            Username
                        </label>

                        <input
                            id="editUsername"
                            name="username"
                            class="form-control"
                            maxlength="50"
                            required
                        >

                    </div>


                    <!-- FULL NAME -->

                    <div class="mb-3">

                        <label class="form-label">
                            Full Name
                        </label>

                        <input
                            id="editFullName"
                            name="full_name"
                            class="form-control"
                            maxlength="100"
                            required
                        >

                    </div>


                    <!-- PASSWORD -->

                    <div class="mb-3">

                        <label class="form-label">
                            New Password (leave blank to keep current)
                        </label>

                        <input
                            name="password"
                            type="password"
                            class="form-control"
                            minlength="12"
                            autocomplete="new-password"
                        >

                    </div>


                    <!-- ROLE -->

                    <div class="mb-3">

                        <label class="form-label">
                            Role
                        </label>

                        <select
                            name="role_id"
                            id="editRoleId"
                            class="form-select"
                            required
                        >

                            <?php foreach ($roles as $r): ?>

                                <option value="<?= (int) $r['role_id'] ?>">
                                    <?= userEsc($r['role_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-light border"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Update User
                    </button>

                </div>

            </form>

        </div>

    </div>


    <!-- =========================================
         DELETE USER MODAL
    ========================================== -->

    <div class="modal fade" id="deleteModal" tabindex="-1">

        <div class="modal-dialog modal-dialog-centered">

            <form
                class="modal-content"
                method="post"
                action="UserAccountController.php"
            >

                <div class="modal-header">

                    <h5 class="modal-title">
                        Delete User
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>

                </div>


                <div class="modal-body">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= userEsc($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="delete"
                    >

                    <input
                        type="hidden"
                        name="id"
                        id="deleteId"
                    >

                    <p>
                        Delete account
                        <strong id="deleteUsername"></strong>?
                    </p>

                    <p class="text-danger small">
                        This cannot be undone.
                    </p>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-light border"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-danger">
                        Delete User
                    </button>

                </div>

            </form>

        </div>

    </div>


    <!-- =========================================
         JAVASCRIPT
    ========================================== -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>

        // ========================================
        // EDIT USER
        // ========================================

        document.querySelectorAll('.edit-user').forEach(button => {

            button.addEventListener('click', () => {

                document.getElementById('editId').value =
                    button.dataset.id;

                document.getElementById('editUsername').value =
                    button.dataset.username;

                document.getElementById('editFullName').value =
                    button.dataset.fullName;

                document.getElementById('editRoleId').value =
                    button.dataset.roleId;

            });

        });


        // ========================================
        // DELETE USER
        // ========================================

        document.querySelectorAll('.delete-user').forEach(button => {

            button.addEventListener('click', () => {

                document.getElementById('deleteId').value =
                    button.dataset.id;

                document.getElementById('deleteUsername').textContent =
                    button.dataset.username;

            });

        });


        // ========================================
        // SEARCH USERS
        // ========================================

        document.getElementById('searchUsers').addEventListener('input', event => {

            const query = event.target.value.toLowerCase();

            let visibleCount = 0;

            document.querySelectorAll('#usersTable tbody tr').forEach(row => {

                const isVisible = row.textContent
                    .toLowerCase()
                    .includes(query);

                row.classList.toggle('d-none', !isVisible);

                if (isVisible) {
                    visibleCount++;
                }

            });

            document.getElementById('noResults')
                .classList.toggle('d-none', visibleCount !== 0);

        });

    </script>

</body>
</html>
