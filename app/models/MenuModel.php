<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/Database.php';

class MenuModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new Database())->connect();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Retained for existing menu administration screens.
    public function getMenus(): array
    {
        return $this->fetchMenus(null);
    }

    public function getMenusByRole(int $roleId): array
    {
        if ($roleId <= 0) {
            return [];
        }
        return $this->fetchMenus($roleId);
    }

    public function getMenusForUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        // Never trust a role ID sent by the browser or a stale session.
        $stmt = $this->db->prepare(
            "SELECT u.role_id
             FROM users_account u
             JOIN roles r ON r.role_id = u.role_id
             WHERE u.id = :user_id AND r.status = 'ACTIVE'
             LIMIT 1"
        );
        $stmt->execute(['user_id' => $userId]);
        $roleId = $stmt->fetchColumn();

        return $roleId === false ? [] : $this->getMenusByRole((int) $roleId);
    }

    private function fetchMenus(?int $roleId): array
    {
        $sql = "SELECT c.category_id, c.category_name,
                       m.menu_id, m.parent_id, m.menu_name, m.menu_url, m.menu_icon
                FROM menu_categories c
                INNER JOIN menus m ON m.category_id = c.category_id";

        if ($roleId !== null) {
            $sql .= " INNER JOIN role_menu_permissions p
                      ON p.menu_id = m.menu_id AND p.role_id = :role_id";
        }

        $sql .= " WHERE c.is_active = 1 AND m.is_active = 1
                  ORDER BY c.sort_order, m.sort_order, m.menu_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($roleId === null ? [] : ['role_id' => $roleId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($roleId === null) {
            return $rows;
        }

        // Do not show a child when its parent is not assigned to this role.
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['menu_id']] = $row;
        }

        $visible = [];
        foreach ($rows as $row) {
            $parentId = $row['parent_id'] === null ? null : (int) $row['parent_id'];
            $seen = [(int) $row['menu_id'] => true];
            $allowed = true;
            while ($parentId !== null) {
                if (isset($seen[$parentId]) || !isset($byId[$parentId])) {
                    $allowed = false;
                    break;
                }
                $seen[$parentId] = true;
                $parent = $byId[$parentId];
                if ((int) $parent['category_id'] !== (int) $row['category_id']) {
                    $allowed = false;
                    break;
                }
                $parentId = $parent['parent_id'] === null ? null : (int) $parent['parent_id'];
            }
            if ($allowed) {
                $visible[] = $row;
            }
        }
        return $visible;
    }
}
