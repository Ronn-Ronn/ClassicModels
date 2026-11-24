<?php
function mh($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$grouped = [];
foreach ($menus as $m) {
    $grouped[$m['category_name']][] = $m;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Menu Management</title>
    <style>

        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font: 14px Arial, sans-serif;
            background: #f4f6f9;
            color: #17243b;
        }
        .main-content {
            margin-left: 250px;
            padding: 28px;
            min-width: 0;
        }
        .panel {
            background: white;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: 0 3px 12px #0001;
        }
        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .btn {
            border: 0;
            border-radius: 6px;
            padding: 9px 13px;
            background: #2563eb;
            color: white;
            cursor: pointer;
        }
        .btn.secondary {
            background: #475569;
        }
        .btn.danger {
            background: #dc2626;
        }
        .btn.small {
            padding: 6px 10px;
        }
        .tablewrap {
            overflow: auto;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            padding: 10px;
        }
        th {
            background: #f8fafc;
        }
        .fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
        }
        input, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }
        .check {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .check input {
            width: auto;
        }
        .message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 12px;
            background: #dbeafe;
        }
        .error {
            background: #fee2e2;
        }
        dialog {
            border: 0;
            border-radius: 12px;
            padding: 24px;
            max-width: 650px;
            width: calc(100% - 30px);
            box-shadow: 0 12px 40px #0004;
        }
        dialog::backdrop {
            background: #0008;
        }
        .actions {
            display: flex;
            gap: 6px;
        }
        .footer {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 20px;
        }

        /* Shared ClassicModels sidebar layout */
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #17243b;
            color: #fff;
            padding: 20px;
            overflow-y: auto;
            z-index: 100;
        }
        .sidebar h2 {
            color: #fff;
            margin: 0 0 30px;
            font-size: 22px;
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
        }
        .sidebar a:hover {
            background: #30466c;
        }
        .sidebar a.active {
            background: #2563eb;
            color: #fff;
            font-weight: bold;
        }
        .sidebar details {
            margin-bottom: 8px;
        }
        .sidebar summary {
            cursor: pointer;
            padding: 12px 8px;
            color: #94a3b8;
            font-size: 12px;
            font-weight: bold;
            list-style: none;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .sidebar summary::-webkit-details-marker {
            display: none;
        }
        .sidebar summary::after {
            content: '›';
            font-size: 18px;
            transition: transform .2s;
        }
        .sidebar details[open] > summary::after {
            transform: rotate(90deg);
        }
        .sidebar .menu-items {
            padding-left: 10px;
        }

        @media (max-width: 700px) {
            .main-content {
                margin-left: 0;
            }
            .fields {
                grid-template-columns: 1fr;
            }
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }
    
    </style>
</head>
<body>
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main-content">
        <div class="top">
            <div>
                <h1>Menu Management</h1>
                <p>Configure categories, parent menus, links and visibility.</p>
            </div>
            <button class="btn" type="button" onclick="openMenu()">+ Add Menu</button>
        </div>

        <?php if ($success): ?>
            <div class="message"><?= mh($success) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message error"><?= mh($error) ?></div>
        <?php endif; ?>

        <!-- Menu listing -->
        <section class="panel">
            <div class="tablewrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Menu</th>
                            <th>Category</th>
                            <th>Parent</th>
                            <th>URL</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $r): ?>
                            <tr>
                                <td><?= (int) $r['menu_id'] ?></td>
                                <td><?= mh($r['menu_name']) ?></td>
                                <td><?= mh($r['category_name']) ?></td>
                                <td><?= mh($r['parent_name'] ?? '—') ?></td>
                                <td><?= mh($r['menu_url']) ?></td>
                                <td><?= (int) $r['sort_order'] ?></td>
                                <td><?= (int) $r['is_active'] ? 'Active' : 'Inactive' ?></td>
                                <td>
                                    <div class="actions">
                                        <button
                                            type="button"
                                            class="btn small secondary edit-btn"
                                            data-menu="<?= mh(json_encode($r, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                                        >
                                            Edit
                                        </button>

                                        <?php if ((int) $r['is_active']): ?>
                                            <form method="post" onsubmit="return confirm('Deactivate this menu?');">
                                                <input type="hidden" name="csrf" value="<?= mh($_SESSION['menu_csrf']) ?>">
                                                <input type="hidden" name="action" value="deactivate">
                                                <input type="hidden" name="menu_id" value="<?= (int) $r['menu_id'] ?>">
                                                <button class="btn small danger">Deactivate</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Create / Edit menu dialog -->
        <dialog id="menuDialog">
            <h2 id="formTitle">Add Menu</h2>
            <form method="post" id="menuForm">
                <input type="hidden" name="csrf" value="<?= mh($_SESSION['menu_csrf']) ?>">
                <input type="hidden" name="action" id="action" value="create">
                <input type="hidden" name="menu_id" id="menu_id">

                <div class="fields">
                    <div>
                        <label for="menu_name">Menu Name *</label>
                        <input id="menu_name" name="menu_name" maxlength="100" required>
                    </div>
                    <div>
                        <label for="category_id">Category *</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select category</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['category_id'] ?>">
                                    <?= mh($c['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="parent_id">Parent Menu (optional)</label>
                        <select id="parent_id" name="parent_id">
                            <option value="">None — top-level menu</option>
                            <?php foreach ($parents as $p): ?>
                                <option
                                    value="<?= (int) $p['menu_id'] ?>"
                                    data-category="<?= (int) $p['category_id'] ?>"
                                >
                                    <?= mh($p['menu_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="menu_url">Menu URL *</label>
                        <input id="menu_url" name="menu_url" maxlength="255" value="#" required>
                    </div>
                    <div>
                        <label for="menu_icon">Icon (optional)</label>
                        <input id="menu_icon" name="menu_icon" maxlength="50">
                    </div>
                    <div>
                        <label for="sort_order">Sort Order</label>
                        <input id="sort_order" name="sort_order" type="number" min="0" max="99999" value="0" required>
                    </div>
                    <div class="check">
                        <input type="checkbox" id="is_active" name="is_active" checked>
                        <label for="is_active">Active</label>
                    </div>
                </div>

                <div class="footer">
                    <button
                        type="button"
                        class="btn secondary"
                        onclick="document.getElementById('menuDialog').close()"
                    >
                        Cancel
                    </button>
                    <button type="submit" class="btn">Save Menu</button>
                </div>
            </form>
        </dialog>
    </main>

    <script>
        const dlg = document.getElementById('menuDialog');
        const form = document.getElementById('menuForm');

        function filterParents() {
            const cat = document.getElementById('category_id').value;
            const id = document.getElementById('menu_id').value;
            const sel = document.getElementById('parent_id');

            for (const opt of sel.options) {
                if (!opt.value) continue;
                opt.hidden = opt.dataset.category !== cat || opt.value === id;
                opt.disabled = opt.hidden;
            }

            if (sel.selectedOptions[0]?.disabled) {
                sel.value = '';
            }
        }

        function openMenu(data = null) {
            form.reset();
            document.getElementById('formTitle').textContent = data ? 'Edit Menu' : 'Add Menu';
            document.getElementById('action').value = data ? 'update' : 'create';
            document.getElementById('menu_id').value = data?.menu_id ?? '';

            if (data) {
                for (const key of ['menu_name', 'category_id', 'menu_url', 'menu_icon', 'sort_order']) {
                    document.getElementById(key).value = data[key] ?? '';
                }
                document.getElementById('is_active').checked = Number(data.is_active) === 1;
            }

            filterParents();
            document.getElementById('parent_id').value = data?.parent_id ?? '';
            dlg.showModal();
        }

        document.querySelectorAll('.edit-btn').forEach(button => {
            button.addEventListener('click', () => {
                openMenu(JSON.parse(button.dataset.menu));
            });
        });

        document.getElementById('category_id').addEventListener('change', filterParents);
    </script>
</body>
</html>
