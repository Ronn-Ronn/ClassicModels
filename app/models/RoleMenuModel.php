<?php declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';


final class RoleMenuModel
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
    // RETRIEVE ALL ROLES
    // ========================================

    public function roles(): array
    {
        $sql = "
            SELECT
                role_id,
                role_name,
                status
            FROM roles
            ORDER BY role_name
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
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
    // RETRIEVE ASSIGNED MENUS
    // ========================================

    public function assigned(int $roleId): array
    {
        $s = $this->db->prepare("
            SELECT menu_id
            FROM role_menu_permissions
            WHERE role_id = ?
        ");

        $s->execute([$roleId]);

        return array_map(
            'intval',
            $s->fetchAll(PDO::FETCH_COLUMN)
        );
    }


    // ========================================
    // SAVE ROLE MENU ASSIGNMENTS
    // ========================================

    public function save(int $roleId, array $menuIds): void
    {
        // Validate role ID
        if ($roleId < 1) {
            throw new InvalidArgumentException(
                'Invalid role.'
            );
        }


        // ====================================
        // VALIDATE AND NORMALIZE MENU IDs
        // ====================================

        $ids = [];

        foreach ($menuIds as $raw) {

            $id = filter_var(
                $raw,
                FILTER_VALIDATE_INT
            );

            if ($id === false || $id < 1) {
                throw new InvalidArgumentException(
                    'Invalid menu ID.'
                );
            }

            $ids[$id] = $id;
        }

        $ids = array_values($ids);


        // ====================================
        // BEGIN DATABASE TRANSACTION
        // ====================================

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
            // PROTECT ADMINISTRATOR ROLES
            // ====================================

            if (in_array(
                strtolower(trim($role['role_name'])),
                ['admin', 'super admin'],
                true
            )) {
                throw new RuntimeException(
                    'Administrator permissions are protected.'
                );
            }


            // ====================================
            // CHECK ROLE STATUS
            // ====================================

            if ($role['status'] !== 'ACTIVE') {
                throw new RuntimeException(
                    'Cannot assign menus to an inactive role.'
                );
            }


            // ====================================
            // VALIDATE SELECTED MENUS
            // ====================================

            if ($ids) {

                $q = implode(
                    ',',
                    array_fill(0, count($ids), '?')
                );

                $s = $this->db->prepare("
                    SELECT COUNT(*)
                    FROM menus
                    WHERE is_active = 1
                      AND menu_id IN ($q)
                ");

                $s->execute($ids);

                if ((int) $s->fetchColumn() !== count($ids)) {
                    throw new RuntimeException(
                        'Some selected menus are missing or inactive.'
                    );
                }
            }


            // ====================================
            // DELETE EXISTING ASSIGNMENTS
            // ====================================

            $s = $this->db->prepare("
                DELETE FROM role_menu_permissions
                WHERE role_id = ?
            ");

            $s->execute([$roleId]);


            // ====================================
            // INSERT NEW ASSIGNMENTS
            // ====================================

            $s = $this->db->prepare("
                INSERT INTO role_menu_permissions (
                    role_id,
                    menu_id
                )
                VALUES (?, ?)
            ");

            foreach ($ids as $id) {

                $s->execute([
                    $roleId,
                    $id
                ]);
            }


            // ====================================
            // COMMIT TRANSACTION
            // ====================================

            $this->db->commit();

        } catch (Throwable $e) {

            // Rollback transaction on error
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
