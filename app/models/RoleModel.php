<?php
require_once __DIR__ . '/../core/Database.php';

class RoleModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new Database())->connect();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function all(): array
    {
        $sql = 'SELECT r.role_id, r.role_name, r.description, r.status,
                       r.created_at, r.updated_at,
                       COUNT(u.id) AS user_count
                FROM roles r
                LEFT JOIN users_account u ON u.role_id = r.role_id
                GROUP BY r.role_id, r.role_name, r.description,
                         r.status, r.created_at, r.updated_at
                ORDER BY r.role_name';
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM roles WHERE role_id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create(array $data): int
    {
        $data = $this->validate($data);
        $stmt = $this->db->prepare(
            'INSERT INTO roles (role_name, description, status)
             VALUES (:role_name, :description, :status)'
        );
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        if ($id < 1 || !$this->find($id)) {
            throw new RuntimeException('Role not found.');
        }
        $data = $this->validate($data);
        $data['role_id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE roles SET role_name = :role_name,
             description = :description, status = :status
             WHERE role_id = :role_id'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        if ($id < 1) {
            throw new InvalidArgumentException('Invalid role ID.');
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT role_name FROM roles WHERE role_id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $name = $stmt->fetchColumn();
            if ($name === false) {
                throw new RuntimeException('Role not found.');
            }
            if (strcasecmp((string) $name, 'admin') === 0 ||
                strcasecmp((string) $name, 'super admin') === 0) {
                throw new RuntimeException('Protected administrator roles cannot be deleted.');
            }
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM users_account WHERE role_id = ?');
            $stmt->execute([$id]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException('This role is assigned to users and cannot be deleted.');
            }
            $stmt = $this->db->prepare('DELETE FROM roles WHERE role_id = ?');
            $stmt->execute([$id]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function validate(array $data): array
    {
        $name = trim((string) ($data['role_name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $status = strtoupper(trim((string) ($data['status'] ?? 'ACTIVE')));

        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('Role name must be between 1 and 100 characters.');
        }
        if (mb_strlen($description) > 255) {
            throw new InvalidArgumentException('Description must not exceed 255 characters.');
        }
        if (!in_array($status, ['ACTIVE', 'INACTIVE'], true)) {
            throw new InvalidArgumentException('Invalid role status.');
        }
        return [
            'role_name' => $name,
            'description' => $description === '' ? null : $description,
            'status' => $status,
        ];
    }
}
