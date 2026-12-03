<?php

declare(strict_types=1);

class AdminRoleController
{
    public function index(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('roles.manage');

        $roles = Database::fetchAll(
            "SELECT * FROM roles WHERE guard_name = 'web' AND name IN ('admin', 'staff', 'teacher', 'student') ORDER BY id"
        );

        $rolePermsRows = Database::fetchAll(
            'SELECT rhp.role_id, p.name FROM role_has_permissions rhp INNER JOIN permissions p ON p.id = rhp.permission_id'
        );
        $rolePermMap = [];
        foreach ($rolePermsRows as $row) {
            $rolePermMap[(int) $row['role_id']][] = $row['name'];
        }

        $allPermissions = Database::fetchAll("SELECT * FROM permissions WHERE guard_name = 'web' ORDER BY name");
        $permissions = [];
        foreach ($allPermissions as $perm) {
            $parts = explode('.', $perm['name']);
            $module = $parts[0] ?? 'other';
            $permissions[$module][] = $perm;
        }

        render('admin/roles_index', compact('roles', 'rolePermMap', 'permissions'));
    }

    public function update(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('roles.manage');

        $matrix = $_POST['permissions'] ?? [];
        if (! is_array($matrix)) {
            $matrix = [];
        }

        $allPerms = Database::fetchAll("SELECT id, name FROM permissions WHERE guard_name = 'web'");
        $permIdByName = [];
        foreach ($allPerms as $p) {
            $permIdByName[$p['name']] = (int) $p['id'];
        }

        Database::transaction(function () use ($matrix, $permIdByName): void {
            $roles = Database::fetchAll(
                "SELECT * FROM roles WHERE guard_name = 'web' AND name IN ('admin', 'staff', 'teacher', 'student')"
            );
            $oldCountRows = Database::fetchAll(
                'SELECT role_id, COUNT(*) AS cnt FROM role_has_permissions GROUP BY role_id'
            );
            $oldCountMap = [];
            foreach ($oldCountRows as $row) {
                $oldCountMap[(int) $row['role_id']] = (int) $row['cnt'];
            }

            foreach ($roles as $role) {
                $roleId = (int) $role['id'];
                $oldCount = $oldCountMap[$roleId] ?? 0;

                $selected = $matrix[$role['name']] ?? [];
                if (! is_array($selected)) {
                    $selected = [];
                }

                if ($role['name'] === 'admin') {
                    $selected = array_values(array_unique(array_merge($selected, [
                        'users.view', 'users.create', 'users.update', 'users.delete',
                        'roles.manage', 'audit_logs.view', 'settings.manage',
                    ])));
                }

                $validSelected = [];
                foreach ($selected as $permName) {
                    if (is_string($permName) && isset($permIdByName[$permName])) {
                        $validSelected[$permName] = $permIdByName[$permName];
                    }
                }

                Database::execute('DELETE FROM role_has_permissions WHERE role_id = ?', [$roleId]);
                $permIds = array_values($validSelected);
                foreach (array_chunk($permIds, 100) as $chunk) {
                    $placeholders = implode(', ', array_fill(0, count($chunk), '(?, ?)'));
                    $insertParams = [];
                    foreach ($chunk as $permId) {
                        $insertParams[] = $permId;
                        $insertParams[] = $roleId;
                    }
                    Database::execute(
                        "INSERT INTO role_has_permissions (permission_id, role_id) VALUES {$placeholders}",
                        $insertParams
                    );
                }

                AuditLog::log(
                    'cap_nhat_phan_quyen',
                    'roles',
                    $roleId,
                    ['role' => $role['name'], 'permissions_count' => $oldCount],
                    ['role' => $role['name'], 'permissions_count' => count($validSelected)]
                );
            }
        });

        redirect_back(['success' => 'Đã cập nhật ma trận phân quyền thành công.']);
    }
}

