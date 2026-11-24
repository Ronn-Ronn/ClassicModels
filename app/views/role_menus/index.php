<?php
function rmEscape($s): string
{
    return htmlspecialchars(
        (string) ($s ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$grouped = [];

foreach ($menus as $m) {
    $grouped[$m['category_name']][] = $m;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Role Menu Assignment | ClassicModels</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            font-family: Segoe UI, Arial;
            background: #f3f6fb;
            color: #1e293b;
        }

        .sidebar {
            width: 245px;
            position: fixed;
            inset: 0 auto 0 0;
            background: #17243b;
            color: #fff;
            padding: 24px 16px;
        }

        .brand {
            font-size: 20px;
            font-weight: 700;
            padding: 8px 12px 24px;
        }

        .sidebar a {
            display: block;
            padding: 12px 14px;
            margin: 4px 0;
            color: #dbe4f0;
            text-decoration: none;
            border-radius: 9px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2d4363;
            color: #fff;
        }

        .main {
            margin-left: 245px;
            padding: 32px;
        }

        .panel {
            background: white;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 5px 22px #10233c0d;
        }

        .menu-row {
            padding: 10px 12px;
            border-bottom: 1px solid #e9edf3;
        }

        .menu-row:last-child {
            border-bottom: 0;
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

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-layer-group me-2"></i>
            ClassicModels
        </div>

        <div class="small text-secondary text-uppercase px-3">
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

        <a href="RoleMenuController.php" class="active">
            <i class="fa-solid fa-key me-2"></i>
            Role Menu Assignment
        </a>
    </aside>

    <!-- Main content -->
    <main class="main">
        <div class="mb-4">
            <h2 class="fw-bold mb-1">Role Menu Assignment</h2>
            <div class="text-secondary">
                Assign or remove accessible menus for each role.
            </div>
        </div>

        <!-- Flash message -->
        <?php if ($flash): ?>
            <div class="alert alert-<?= rmEscape(
                in_array($flash['type'], ['success', 'danger'], true)
                    ? $flash['type']
                    : 'danger'
            ) ?>">
                <?= rmEscape($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="panel">
            <!-- Role selector -->
            <form method="get" class="mb-4">
                <label for="role" class="form-label fw-semibold">
                    Select Role
                </label>

                <div class="d-flex gap-2">
                    <select
                        id="role"
                        name="role_id"
                        class="form-select"
                        onchange="this.form.submit()"
                    >
                        <option value="0">Choose role</option>

                        <?php foreach ($roles as $r): ?>
                            <option
                                value="<?= (int) $r['role_id'] ?>"
                                <?= $selectedRole === (int) $r['role_id'] ? 'selected' : '' ?>
                            >
                                <?= rmEscape($r['role_name']) ?>
                                (<?= rmEscape($r['status']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button class="btn btn-outline-primary" type="submit">
                        Load
                    </button>
                </div>
            </form>

            <?php if ($selectedRecord): ?>
                <!-- Role restrictions -->
                <?php if ($protected): ?>
                    <div class="alert alert-info">
                        Administrator assignments are protected and cannot be changed here.
                    </div>
                <?php elseif (!$canEdit): ?>
                    <div class="alert alert-warning">
                        Inactive roles cannot be modified.
                    </div>
                <?php endif; ?>

                <!-- Menu assignments -->
                <form method="post" action="RoleMenuController.php">
                    <input type="hidden" name="action" value="save">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= rmEscape($csrfToken) ?>"
                    >
                    <input
                        type="hidden"
                        name="role_id"
                        value="<?= $selectedRole ?>"
                    >

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Available Menus</h5>
                        <span class="badge text-bg-light border" id="assignedCount">
                            <?= count($assigned) ?> assigned
                        </span>
                    </div>

                    <?php foreach ($grouped as $category => $items): ?>
                        <section class="border rounded-3 mb-3 overflow-hidden">
                            <div class="bg-light p-3 fw-semibold">
                                <?= rmEscape($category) ?>
                            </div>

                            <?php foreach ($items as $m): ?>
                                <?php
                                $active = (int) $m['is_active'] === 1;
                                $checked = in_array((int) $m['menu_id'], $assigned, true);
                                ?>

                                <div class="menu-row">
                                    <label class="d-flex gap-3 align-items-center">
                                        <input
                                            class="form-check-input menu-checkbox mt-0"
                                            type="checkbox"
                                            name="menu_ids[]"
                                            value="<?= (int) $m['menu_id'] ?>"
                                            <?= $checked ? 'checked' : '' ?>
                                            <?= (!$canEdit || !$active) ? 'disabled' : '' ?>
                                        >

                                        <span>
                                            <strong><?= rmEscape($m['menu_name']) ?></strong>

                                            <span class="text-secondary small">
                                                #<?= (int) $m['menu_id'] ?>
                                                <?= $m['parent_id'] !== null ? ' · Child menu' : '' ?>
                                            </span>

                                            <?php if (!$active): ?>
                                                <span class="badge text-bg-secondary">
                                                    Inactive
                                                </span>
                                            <?php endif; ?>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </section>
                    <?php endforeach; ?>

                    <div class="d-flex justify-content-end">
                        <button
                            class="btn btn-primary"
                            type="submit"
                            <?= !$canEdit ? 'disabled' : '' ?>
                        >
                            <i class="fa-solid fa-floppy-disk me-2"></i>
                            Save Menu Assignments
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <p class="text-secondary mb-0">
                    Select a role to manage its menus.
                </p>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function updateCount() {
            const count = document.querySelectorAll('.menu-checkbox:checked').length;
            const target = document.getElementById('assignedCount');

            if (target) {
                target.textContent = count + ' assigned';
            }
        }

        document.querySelectorAll('.menu-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', updateCount);
        });
    </script>
</body>
</html>
