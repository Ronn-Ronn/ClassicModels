<?php declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';


final class UserAccountModel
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
    // RETRIEVE ALL USER ACCOUNTS
    // ========================================

    public function all(): array
    {
        $sql = "
            SELECT
                u.id,
                u.username,
                u.full_name,
                u.role_id,
                r.role_name,
                r.status AS role_status
            FROM users_account u
            LEFT JOIN roles r
                ON r.role_id = u.role_id
            ORDER BY u.id DESC
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }


    // ========================================
    // RETRIEVE ACTIVE ROLES
    // ========================================

    public function roles(): array
    {
        $sql = "
            SELECT
                role_id,
                role_name
            FROM roles
            WHERE status = 'ACTIVE'
            ORDER BY role_name
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }


    // ========================================
    // GET ROLE NAME
    // ========================================

    private function roleName(int $roleId): string
    {
        $s = $this->db->prepare("
            SELECT role_name
            FROM roles
            WHERE role_id = ?
              AND status = 'ACTIVE'
        ");

        $s->execute([$roleId]);

        $name = $s->fetchColumn();

        if ($name === false) {
            throw new InvalidArgumentException(
                'Select an active role.'
            );
        }

        return (string) $name;
    }


    // ========================================
    // VALIDATE USER ACCOUNT DATA
    // ========================================

    private function validate(
        array $data,
        bool $creating
    ): array {

        $username = trim(
            (string) ($data['username'] ?? '')
        );

        $full = trim(
            (string) ($data['full_name'] ?? '')
        );

        $roleId = filter_var(
            $data['role_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $password = (string) ($data['password'] ?? '');


        // Validate username
        if (!preg_match(
            '/^[A-Za-z0-9_.-]{3,50}$/D',
            $username
        )) {
            throw new InvalidArgumentException(
                'Username must be 3–50 characters (letters, digits, _, . or -).'
            );
        }


        // Validate full name
        if ($full === '' || mb_strlen($full) > 100) {
            throw new InvalidArgumentException(
                'Full name must be 1–100 characters.'
            );
        }


        // Validate role ID
        if (
            $roleId === false ||
            $roleId === null ||
            $roleId < 1
        ) {
            throw new InvalidArgumentException(
                'Select a valid role.'
            );
        }


        // Validate password length
        if (
            ($creating || $password !== '') &&
            strlen($password) < 12
        ) {
            throw new InvalidArgumentException(
                'Password must contain at least 12 characters.'
            );
        }


        // Validate maximum password length
        if (strlen($password) > 1024) {
            throw new InvalidArgumentException(
                'Password is too long.'
            );
        }


        return [
            $username,
            $full,
            (int) $roleId,
            $password
        ];
    }


    // ========================================
    // CREATE USER ACCOUNT
    // ========================================

    public function create(array $data): void
    {
        [
            $username,
            $full,
            $roleId,
            $password
        ] = $this->validate($data, true);


        // Get role name
        $roleName = $this->roleName($roleId);


        // Store a one-way password hash
        // Never save raw passwords
        $hash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );


        // Insert user account
        $s = $this->db->prepare("
            INSERT INTO users_account (
                username,
                password,
                full_name,
                role,
                role_id
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        $s->execute([
            $username,
            $hash,
            $full,
            $roleName,
            $roleId
        ]);
    }


    // ========================================
    // UPDATE USER ACCOUNT
    // ========================================

    public function update(
        int $id,
        array $data,
        int $currentUserId
    ): void {

        if ($id < 1) {
            throw new InvalidArgumentException(
                'Invalid user ID.'
            );
        }


        // Validate submitted data
        [
            $username,
            $full,
            $roleId,
            $password
        ] = $this->validate($data, false);


        // Get selected role name
        $roleName = $this->roleName($roleId);


        // Begin transaction
        $this->db->beginTransaction();

        try {

            // ====================================
            // RETRIEVE EXISTING USER
            // ====================================

            $s = $this->db->prepare("
                SELECT
                    u.id,
                    r.role_name
                FROM users_account u
                JOIN roles r
                    ON r.role_id = u.role_id
                WHERE u.id = ?
                FOR UPDATE
            ");

            $s->execute([$id]);

            $existing = $s->fetch(PDO::FETCH_ASSOC);

            if (!$existing) {
                throw new RuntimeException(
                    'User not found.'
                );
            }


            // ====================================
            // PROTECT CURRENT ADMIN ACCOUNT
            // ====================================

            if (
                $id === $currentUserId &&
                !in_array(
                    strtolower($roleName),
                    ['admin', 'super admin'],
                    true
                )
            ) {
                throw new RuntimeException(
                    'You cannot remove your own administrator role.'
                );
            }


            // ====================================
            // PROTECT LAST ADMINISTRATOR
            // ====================================

            if (
                in_array(
                    strtolower((string) $existing['role_name']),
                    ['admin', 'super admin'],
                    true
                ) &&
                !in_array(
                    strtolower($roleName),
                    ['admin', 'super admin'],
                    true
                )
            ) {

                $n = (int) $this->db->query("
                    SELECT COUNT(*)
                    FROM users_account u
                    JOIN roles r
                        ON r.role_id = u.role_id
                    WHERE LOWER(r.role_name)
                        IN ('admin', 'super admin')
                ")->fetchColumn();

                if ($n <= 1) {
                    throw new RuntimeException(
                        'Cannot remove the last administrator.'
                    );
                }
            }


            // ====================================
            // UPDATE WITH NEW PASSWORD
            // ====================================

            if ($password !== '') {

                $s = $this->db->prepare("
                    UPDATE users_account
                    SET
                        username = ?,
                        full_name = ?,
                        role = ?,
                        role_id = ?,
                        password = ?
                    WHERE id = ?
                ");

                $s->execute([
                    $username,
                    $full,
                    $roleName,
                    $roleId,
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    ),
                    $id
                ]);

            } else {

                // ====================================
                // UPDATE WITHOUT CHANGING PASSWORD
                // ====================================

                $s = $this->db->prepare("
                    UPDATE users_account
                    SET
                        username = ?,
                        full_name = ?,
                        role = ?,
                        role_id = ?
                    WHERE id = ?
                ");

                $s->execute([
                    $username,
                    $full,
                    $roleName,
                    $roleId,
                    $id
                ]);
            }


            // Commit transaction
            $this->db->commit();

        } catch (Throwable $e) {

            // Rollback transaction on error
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }


    // ========================================
    // DELETE USER ACCOUNT
    // ========================================

    public function delete(
        int $id,
        int $currentUserId
    ): void {

        // Validate user ID
        if ($id < 1) {
            throw new InvalidArgumentException(
                'Invalid user ID.'
            );
        }


        // Prevent deleting own account
        if ($id === $currentUserId) {
            throw new RuntimeException(
                'You cannot delete your own account.'
            );
        }


        // Begin transaction
        $this->db->beginTransaction();

        try {

            // ====================================
            // RETRIEVE USER ROLE
            // ====================================

            $s = $this->db->prepare("
                SELECT r.role_name
                FROM users_account u
                JOIN roles r
                    ON r.role_id = u.role_id
                WHERE u.id = ?
                FOR UPDATE
            ");

            $s->execute([$id]);

            $name = $s->fetchColumn();

            if ($name === false) {
                throw new RuntimeException(
                    'User not found.'
                );
            }


            // ====================================
            // PROTECT LAST ADMINISTRATOR
            // ====================================

            if (in_array(
                strtolower((string) $name),
                ['admin', 'super admin'],
                true
            )) {

                $n = (int) $this->db->query("
                    SELECT COUNT(*)
                    FROM users_account u
                    JOIN roles r
                        ON r.role_id = u.role_id
                    WHERE LOWER(r.role_name)
                        IN ('admin', 'super admin')
                ")->fetchColumn();

                if ($n <= 1) {
                    throw new RuntimeException(
                        'Cannot delete the last administrator.'
                    );
                }
            }


            // ====================================
            // DELETE USER
            // ====================================

            $s = $this->db->prepare("
                DELETE FROM users_account
                WHERE id = ?
            ");

            $s->execute([$id]);


            // Commit transaction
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
