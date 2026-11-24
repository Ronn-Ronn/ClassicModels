<?php
// Shared sidebar. Always resolve permissions from the authenticated user's DB role.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../../models/MenuModel.php';

if (!function_exists('menuEscape')) {
    function menuEscape($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

$sidebarModel = new MenuModel();
$sidebarMenus = $sidebarModel->getMenusForUser((int) ($_SESSION['user_id'] ?? 0));
$groupedMenus = [];
foreach ($sidebarMenus as $menu) {
    $groupedMenus[(string) $menu['category_name']][] = $menu;
}

// Default Font Awesome icons for sidebar categories.
$categoryIcons = [
    'MAIN MENU' => 'fas fa-home',
    'RESERVATION' => 'fas fa-calendar-check',
    'PRODUCT MANAGEMENT' => 'fas fa-boxes',
    'ORGANIZATION' => 'fas fa-building',
    'SYSTEM ADMINISTRATION' => 'fas fa-cogs',
    'ACCOUNT' => 'fas fa-user-circle',
];

// The menu query must include menu_icon for stored icons to appear.
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Support nested menus without rendering unassigned children.
if (!function_exists('renderSidebarItems')) {
    function renderSidebarItems(array $items, ?int $parentId, string $currentPath, array $trail = []): void
    {
        foreach ($items as $item) {
            $id = (int) $item['menu_id'];
            $itemParent = $item['parent_id'] === null ? null : (int) $item['parent_id'];
            if ($itemParent !== $parentId || isset($trail[$id])) {
                continue;
            }

            $url = (string) ($item['menu_url'] ?? '#');
            // Only permit local relative links or absolute-path links; block javascript: URLs.
            $isSafeUrl = $url === '#' || (
                !preg_match('~^[a-z][a-z0-9+.-]*:~i', $url)
                && !str_starts_with($url, '//')
                && !str_contains($url, '\\')
            );
            if (!$isSafeUrl) {
                $url = '#';
            }
            $path = parse_url($url, PHP_URL_PATH);
            $active = $url !== '#' && $path !== null && $path !== false
                && ($path === $currentPath || basename($path) === basename($currentPath));
            $children = array_filter($items, static fn($candidate) =>
                $candidate['parent_id'] !== null && (int) $candidate['parent_id'] === $id
            );
            ?>
            <a href="<?= menuEscape($url) ?>" class="<?= $active ? 'active' : '' ?>">
                <?php $icon = trim((string) ($item['menu_icon'] ?? '')); ?>
                <?php if ($icon !== ''): ?>
                    <i class="<?= menuEscape($icon) ?> sidebar-menu-icon" aria-hidden="true"></i>
                <?php endif; ?>
                <span><?= menuEscape($item['menu_name']) ?></span>
            </a>
            <?php if ($children): ?>
                <div class="menu-items nested-items">
                    <?php renderSidebarItems($items, $id, $currentPath, $trail + [$id => true]); ?>
                </div>
            <?php endif;
        }
    }
}
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
.sidebar .menu-items > a { display: flex; align-items: center; gap: 10px; }
.sidebar .sidebar-menu-icon { width: 18px; flex: 0 0 18px; text-align: center; font-size: 14px; }
.sidebar details { margin-bottom: 8px; }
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
.sidebar .sidebar-category-label { display: inline-flex; align-items: center; gap: 10px; min-width: 0; }
.sidebar .sidebar-category-icon { width: 18px; flex: 0 0 18px; text-align: center; font-size: 14px; }
.sidebar summary::-webkit-details-marker { display: none; }
.sidebar summary::after { content: '›'; font-size: 18px; transition: transform .2s; }
.sidebar details[open] > summary::after { transform: rotate(90deg); }
.sidebar .menu-items { padding-left: 10px; }
.sidebar .nested-items { padding-left: 15px; }
.sidebar a.active { background: #2563eb; color: white; font-weight: bold; }
</style>
<aside class="sidebar">
    <h2>ClassicModels</h2>
    <?php foreach ($groupedMenus as $category => $items): ?>
        <details>
            <summary>
                <span class="sidebar-category-label">
                    <i class="<?= menuEscape($categoryIcons[strtoupper(trim($category))] ?? 'fas fa-folder') ?> sidebar-category-icon" aria-hidden="true"></i>
                    <span><?= menuEscape($category) ?></span>
                </span>
            </summary>
            <div class="menu-items">
                <?php renderSidebarItems($items, null, $currentPath); ?>
            </div>
        </details>
    <?php endforeach; ?>
    <?php if (!$groupedMenus): ?>
        <p class="text-secondary" style="padding: 12px;">No menus assigned to your role.</p>
    <?php endif; ?>
</aside>
