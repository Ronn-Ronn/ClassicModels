<?php

require_once __DIR__ . '/../core/Database.php';

class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new Database())->connect();
    }

    public function login(string $username, string $password): array|false
    {
        $sql = "SELECT u.id, u.username, u.password, u.full_name,
                       u.role_id, r.role_name AS role, r.status AS role_status
                FROM users_account AS u
                INNER JOIN roles AS r ON r.role_id = u.role_id
                WHERE u.username = :username AND r.status = 'ACTIVE'
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return false;
        }

        $storedPassword = (string) $user['password'];
        $isHash = password_get_info($storedPassword)['algo'] !== null;

        // Temporary local-development compatibility only.
        $valid = $isHash
            ? password_verify($password, $storedPassword)
            : hash_equals($storedPassword, $password);

        if (!$valid) {
            return false;
        }

        unset($user['password']);
        return $user;
    }
}
