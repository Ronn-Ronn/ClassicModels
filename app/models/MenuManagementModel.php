
<?php

require_once __DIR__ . '/../core/Database.php';


class MenuManagementModel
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
    // RETRIEVE ACTIVE MENU CATEGORIES
    // ========================================

    public function categories(): array
    {
        $sql = "
            SELECT
                category_id,
                category_name
            FROM menu_categories
            WHERE is_active = 1
            ORDER BY
                sort_order,
                category_id
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }


    // ========================================
    // RETRIEVE ALL MENUS
    // ========================================

    public function all(): array
    {
        $sql = "
            SELECT
                m.*,
                c.category_name,
                p.menu_name AS parent_name
            FROM menus m
            JOIN menu_categories c
                ON c.category_id = m.category_id
            LEFT JOIN menus p
                ON p.menu_id = m.parent_id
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
    // FIND MENU BY ID
    // ========================================

    public function find(int $id): array|false
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM menus
            WHERE menu_id = ?
        ");

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    // ========================================
    // CHECK IF CATEGORY EXISTS
    // ========================================

    public function categoryExists(int $id): bool
    {
        $stmt = $this->db->prepare("
            SELECT 1
            FROM menu_categories
            WHERE category_id = ?
              AND is_active = 1
        ");

        $stmt->execute([$id]);

        return (bool) $stmt->fetchColumn();
    }


    // ========================================
    // RETRIEVE PARENT MENU OPTIONS
    // ========================================

    public function parentOptions(): array
    {
        $sql = "
            SELECT
                menu_id,
                menu_name,
                category_id,
                parent_id
            FROM menus
            WHERE is_active = 1
            ORDER BY menu_name
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }


    // ========================================
    // VALIDATE PARENT MENU
    // ========================================

    public function validateParent(
        ?int $parentId,
        int $categoryId,
        ?int $selfId
    ): void {

        if ($parentId === null) {
            return;
        }

        $parent = $this->find($parentId);

        if (!$parent || !(int) $parent['is_active']) {
            throw new RuntimeException(
                'Parent menu not found or inactive.'
            );
        }

        if ((int) $parent['category_id'] !== $categoryId) {
            throw new RuntimeException(
                'Parent must belong to the same category.'
            );
        }

        $seen = [];

        $cursor = $parentId;

        while ($cursor !== null) {

            if (
                isset($seen[$cursor]) ||
                ($selfId !== null && $cursor === $selfId)
            ) {
                throw new RuntimeException(
                    'Circular menu hierarchy is not allowed.'
                );
            }

            $seen[$cursor] = true;

            $row = $this->find($cursor);

            $cursor = $row && $row['parent_id'] !== null
                ? (int) $row['parent_id']
                : null;
        }
    }


    // ========================================
    // CREATE OR UPDATE MENU
    // ========================================

    public function save(array $data, ?int $id = null): void
    {
        if ($id === null) {

            // INSERT NEW MENU
            $sql = "
                INSERT INTO menus (
                    category_id,
                    parent_id,
                    menu_name,
                    menu_url,
                    menu_icon,
                    sort_order,
                    is_active
                )
                VALUES (
                    :category_id,
                    :parent_id,
                    :menu_name,
                    :menu_url,
                    :menu_icon,
                    :sort_order,
                    :is_active
                )
            ";

        } else {

            // UPDATE EXISTING MENU
            $sql = "
                UPDATE menus
                SET
                    category_id = :category_id,
                    parent_id = :parent_id,
                    menu_name = :menu_name,
                    menu_url = :menu_url,
                    menu_icon = :menu_icon,
                    sort_order = :sort_order,
                    is_active = :is_active
                WHERE menu_id = :id
            ";

            $data['id'] = $id;
        }

        $this->db
            ->prepare($sql)
            ->execute($data);
    }


    // ========================================
    // DEACTIVATE MENU
    // ========================================

    public function deactivate(int $id): void
    {
        $this->db->beginTransaction();

        try {

            // Lock selected menu
            $stmt = $this->db->prepare("
                SELECT menu_id
                FROM menus
                WHERE menu_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$id]);

            if (!$stmt->fetchColumn()) {
                throw new RuntimeException(
                    'Menu not found.'
                );
            }


            // Check active child menus
            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM menus
                WHERE parent_id = ?
                  AND is_active = 1
            ");

            $stmt->execute([$id]);

            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException(
                    'Deactivate active child menus first.'
                );
            }


            // Deactivate selected menu
            $stmt = $this->db->prepare("
                UPDATE menus
                SET is_active = 0
                WHERE menu_id = ?
            ");

            $stmt->execute([$id]);


            // Commit transaction
            $this->db->commit();

        } catch (Throwable $e) {

            // Rollback on error
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
