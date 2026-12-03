<?php

declare(strict_types=1);

class Auth
{
    public const MODEL_TYPE = 'App\\Models\\User';

    private static ?array $cachedUser = null;
    private static ?array $cachedRoles = null;
    private static ?array $cachedPermissions = null;

    public static function user(): ?array
    {
        if (self::$cachedUser !== null) {
            return self::$cachedUser;
        }

        $userId = $_SESSION['auth_user_id'] ?? null;
        if (! $userId) {
            return null;
        }

        $user = Database::fetchOne(
            'SELECT TOP (1) * FROM users WHERE id = ? AND deleted_at IS NULL',
            [(int) $userId]
        );

        if (! $user) {
            unset($_SESSION['auth_user_id']);
            return null;
        }

        self::$cachedUser = $user;

        return $user;
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user ? (int) $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function loginById(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['auth_user_id'] = $userId;
        self::$cachedUser = null;
        self::$cachedRoles = null;
        self::$cachedPermissions = null;
    }

    public static function logout(): void
    {
        unset($_SESSION['auth_user_id'], $_SESSION['_intended']);
        self::$cachedUser = null;
        self::$cachedRoles = null;
        self::$cachedPermissions = null;
        session_regenerate_id(true);
    }

    public static function roles(?int $userId = null): array
    {
        $uid = $userId ?? self::id();
        if (! $uid) {
            return [];
        }

        if ($userId === null && self::$cachedRoles !== null) {
            return self::$cachedRoles;
        }

        $rows = Database::fetchAll(
            'SELECT r.name FROM roles r
             INNER JOIN model_has_roles mhr ON mhr.role_id = r.id
             WHERE mhr.model_id = ? AND mhr.model_type = ? AND r.guard_name = ?',
            [$uid, self::MODEL_TYPE, 'web']
        );
        $names = array_column($rows, 'name');

        if ($userId === null) {
            self::$cachedRoles = $names;
        }

        return $names;
    }

    public static function primaryRole(?int $userId = null): string
    {
        $roles = self::roles($userId);

        return $roles[0] ?? 'student';
    }

    public static function hasRole(string $role, ?int $userId = null): bool
    {
        return in_array($role, self::roles($userId), true);
    }

    public static function hasAnyRole(array $roles, ?int $userId = null): bool
    {
        $userRoles = self::roles($userId);
        foreach ($roles as $r) {
            if (in_array($r, $userRoles, true)) {
                return true;
            }
        }

        return false;
    }

    public static function permissions(?int $userId = null): array
    {
        $uid = $userId ?? self::id();
        if (! $uid) {
            return [];
        }

        if ($userId === null && self::$cachedPermissions !== null) {
            return self::$cachedPermissions;
        }

        $rows = Database::fetchAll(
            'SELECT p.name FROM permissions p
             INNER JOIN role_has_permissions rhp ON rhp.permission_id = p.id
             INNER JOIN model_has_roles mhr ON mhr.role_id = rhp.role_id
             WHERE mhr.model_id = ? AND mhr.model_type = ? AND p.guard_name = ?
             UNION
             SELECT p.name FROM permissions p
             INNER JOIN model_has_permissions mhp ON mhp.permission_id = p.id
             WHERE mhp.model_id = ? AND mhp.model_type = ? AND p.guard_name = ?',
            [$uid, self::MODEL_TYPE, 'web', $uid, self::MODEL_TYPE, 'web']
        );

        $names = array_column($rows, 'name');

        if ($userId === null) {
            self::$cachedPermissions = $names;
        }

        return $names;
    }

    public static function can(string $permission): bool
    {
        if (! self::check()) {
            return false;
        }

        if (self::hasRole('admin')) {
            return true;
        }

        return in_array($permission, self::permissions(), true);
    }

    public static function requireAuth(): array
    {
        $user = self::user();
        if (! $user) {
            $intended = $_SERVER['REQUEST_URI'] ?? url('/dashboard');
            $intended = preg_replace('/([?&])modal=1(&|$)/', '$1', $intended) ?? $intended;
            $intended = rtrim($intended, '?&');
            $_SESSION['_intended'] = $intended !== '' ? $intended : url('/dashboard');
            redirect('/dang-nhap');
        }

        if (($user['status'] ?? '') !== 'active') {
            self::logout();
            redirect('/dang-nhap', [
                'errors' => ['Tài khoản của bạn đã bị khóa hoặc tạm ngưng. Vui lòng liên hệ quản trị viên.'],
            ]);
        }

        return $user;
    }

    public static function requireGuest(): void
    {
        if (self::check()) {
            redirect('/dashboard');
        }
    }

    public static function authorize(bool $allowed, string $message = 'Bạn không có quyền thực hiện thao tác này.'): void
    {
        if (! $allowed) {
            abort_page(403, $message);
        }
    }

    public static function authorizePermission(string $permission): void
    {
        self::authorize(self::can($permission));
    }

    public static function authorizeRole(array|string $roles): void
    {
        $list = is_array($roles) ? $roles : [$roles];
        self::authorize(self::hasAnyRole($list));
    }

    public static function syncUserRole(int $userId, string $roleName): void
    {
        $role = Database::fetchOne(
            'SELECT TOP (1) id FROM roles WHERE name = ? AND guard_name = ?',
            [$roleName, 'web']
        );
        if (! $role) {
            throw new RuntimeException("Không tìm thấy vai trò: {$roleName}");
        }

        Database::execute(
            'DELETE FROM model_has_roles WHERE model_id = ? AND model_type = ?',
            [$userId, self::MODEL_TYPE]
        );
        Database::execute(
            'INSERT INTO model_has_roles (role_id, model_type, model_id) VALUES (?, ?, ?)',
            [(int) $role['id'], self::MODEL_TYPE, $userId]
        );
    }

    public static function studentProfile(?int $userId = null): ?array
    {
        $uid = $userId ?? self::id();
        if (! $uid) {
            return null;
        }

        return Database::fetchOne(
            'SELECT TOP (1) * FROM hoc_vien WHERE user_id = ? AND deleted_at IS NULL',
            [$uid]
        );
    }

    public static function teacherProfile(?int $userId = null): ?array
    {
        $uid = $userId ?? self::id();
        if (! $uid) {
            return null;
        }

        return Database::fetchOne(
            'SELECT TOP (1) * FROM giang_vien WHERE user_id = ? AND deleted_at IS NULL',
            [$uid]
        );
    }
}

