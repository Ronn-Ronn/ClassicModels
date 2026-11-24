<?php declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';


final class RolePermissionModel
{
    private PDO $db;


    // ========================================
    // DATABASE CONNECTION
    // ========================================

    public function __construct()
    {
        $this->db = (new Database())->connect();

        $this->db->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }


    // ========================================
    // RETRIEVE ALL MENUS
    // ========================================

    public function menus(): array
    {
        $sql = "
            SELECT
                m.menu_id,
                m.menu_name,
                m.parent_id,
                m.is_active,
                c.category_name
            FROM menus m
            JOIN menu_categories c
                ON c.category_id = m.category_id
            ORDER BY
                c.sort_order,
                m.sort_order,
                m.menu_id
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }


    // ========================================
    // RETRIEVE ROLE MENU ASSIGNMENTS
    // ========================================

    public function assignments(): array
    {
        $sql = "
            SELECT
                role_id,
                menu_id
            FROM role_menu_permissions
        ";

        $rows = $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);

        $out = [];

        foreach ($rows as $row) {

            $out[(int) $row['role_id']][] =
                (int) $row['menu_id'];

        }

        return $out;
    }


    // ========================================
    // SAVE ROLE MENU PERMISSIONS
    // ========================================

    public function save(int $roleId, array $menuIds): void
    {
        $this->db->beginTransaction();

        try {

            // ====================================
            // VALIDATE ROLE
            // ====================================

            $s = $this->db->prepare("
                SELECT
                    role_name,
                    status
                FROM roles
                WHERE role_id = ?
                FOR UPDATE
            ");

            $s->execute([$roleId]);

            $role = $s->fetch(PDO::FETCH_ASSOC);

            if (!$role) {
                throw new RuntimeException(
                    'Role not found.'
                );
            }


            // ====================================
            // PROTECT ADMIN ROLE
            // ====================================

            if (strtolower($role['role_name']) === 'admin') {
                throw new RuntimeException(
                    'Admin menu permissions are protected.'
                );
            }


            // ====================================
            // NORMALIZE MENU IDs
            // ====================================

            $menuIds = array_values(
                array_unique(
                    array_map('intval', $menuIds)
                )
            );


            // ====================================
            // VALIDATE SELECTED MENUS
            // ====================================

            if ($menuIds) {

                $placeholders = implode(
                    ',',
                    array_fill(0, count($menuIds), '?')
                );

                $s = $this->db->prepare("
                    SELECT menu_id
                    FROM menus
                    WHERE menu_id IN ($placeholders)
                      AND is_active = 1
                ");

                $s->execute($menuIds);

                $valid = array_map(
                    'intval',
                    $s->fetchAll(PDO::FETCH_COLUMN)
                );

                if (count($valid) !== count($menuIds)) {
                    throw new RuntimeException(
                        'One or more selected menus are invalid or inactive.'
                    );
                }
            }


            // ====================================
            // DELETE EXISTING PERMISSIONS
            // ====================================

            $s = $this->db->prepare("
                DELETE FROM role_menu_permissions
                WHERE role_id = ?
            ");

            $s->execute([$roleId]);


            // ====================================
            // INSERT NEW PERMISSIONS
            // ====================================

            $s = $this->db->prepare("
                INSERT INTO role_menu_permissions
                    (role_id, menu_id)
                VALUES (?, ?)
            ");

            foreach ($menuIds as $menuId) {

                $s->execute([
                    $roleId,
                    $menuId
                ]);

            }


            // ====================================
            // COMMIT TRANSACTION
            // ====================================

            $this->db->commit();

        } catch (Throwable $e) {

            // Rollback if transaction fails
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
