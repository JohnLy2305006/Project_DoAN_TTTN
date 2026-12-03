<?php

declare(strict_types=1);

class AdminUserController
{
    public function index(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('users.view');

        $search = trim((string) ($_GET['search'] ?? ''));
        $role = (string) ($_GET['role'] ?? '');
        $status = (string) ($_GET['status'] ?? '');

        $where = ['u.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            $like = "%{$search}%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($role !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM model_has_roles mhr INNER JOIN roles r ON r.id = mhr.role_id WHERE mhr.model_id = u.id AND mhr.model_type = ? AND r.name = ?)';
            $params[] = Auth::MODEL_TYPE;
            $params[] = $role;
        }

        if ($status !== '') {
            $where[] = 'u.status = ?';
            $params[] = $status;
        }

        $whereSql = implode(' AND ', $where);
        $countSql = "SELECT COUNT(*) FROM users u WHERE {$whereSql}";
        $dataSql = "SELECT u.*
                    FROM users u
                    WHERE {$whereSql}
                    ORDER BY u.id DESC";

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 12;
        $total = (int) Database::fetchValue($countSql, $params, 0);
        $lastPage = max(1, (int) ceil($total / $perPage));
        if ($page > $lastPage) {
            $page = $lastPage;
        }
        $offset = ($page - 1) * $perPage;
        $items = Database::fetchAll($dataSql . " OFFSET {$offset} ROWS FETCH NEXT {$perPage} ROWS ONLY", $params);

        if (! empty($items)) {
            $userIds = array_map(fn ($row) => (int) $row['id'], $items);
            $placeholders = implode(',', array_fill(0, count($userIds), '?'));
            $roleRows = Database::fetchAll(
                "SELECT mhr.model_id, r.name
                 FROM model_has_roles mhr
                 INNER JOIN roles r ON r.id = mhr.role_id
                 WHERE mhr.model_type = ? AND mhr.model_id IN ({$placeholders})
                 ORDER BY r.id ASC",
                array_merge([Auth::MODEL_TYPE], $userIds)
            );
            $roleMap = [];
            foreach ($roleRows as $rr) {
                $roleMap[(int) $rr['model_id']][] = $rr['name'];
            }
            foreach ($items as &$item) {
                $item['role_names'] = implode(',', $roleMap[(int) $item['id']] ?? []);
            }
            unset($item);
        }

        $users = [
            'items' => $items,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => $lastPage,
        ];
        $roles = Database::fetchAll("SELECT * FROM roles WHERE guard_name = 'web' ORDER BY id");

        render('admin/users_index', compact('users', 'roles', 'search', 'role', 'status'));
    }

    public function create(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('users.create');

        $roles = Database::fetchAll("SELECT * FROM roles WHERE guard_name = 'web' ORDER BY id");
        render('admin/users_form', [
            'user' => null,
            'currentRole' => '',
            'roles' => $roles,
        ]);
    }

    public function store(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('users.create');

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $role = (string) ($_POST['role'] ?? '');
        $status = (string) ($_POST['status'] ?? 'active');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $errors = [];
        if ($name === '') {
            $errors[] = 'Họ tên không được để trống.';
        } elseif (mb_strlen($name) > 150) {
            $errors[] = 'Họ tên không được vượt quá 150 ký tự.';
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        } elseif (! Validator::validateUnique('users', 'email', $email, null, false)) {
            $errors[] = 'Email này đã tồn tại trên hệ thống.';
        }
        if (! in_array($role, ['admin', 'staff', 'teacher', 'student'], true)) {
            $errors[] = 'Vai trò được chọn không hợp lệ.';
        }
        if (! in_array($status, ['active', 'locked'], true)) {
            $errors[] = 'Trạng thái không hợp lệ.';
        }
        if ($password === '' || strlen($password) < 8) {
            $errors[] = 'Mật khẩu tối thiểu 8 ký tự.';
        } elseif ($password !== $confirm) {
            $errors[] = 'Xác nhận mật khẩu không khớp.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect('/admin/nguoi-dung/tao-moi');
        }

        Database::transaction(function () use ($name, $email, $phone, $role, $status, $password): void {
            $now = date('Y-m-d H:i:s');
            $userId = Database::insert(
                'INSERT INTO users (name, email, phone, status, password, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $name,
                    $email,
                    $phone !== '' ? $phone : null,
                    $status,
                    password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                    $now,
                    $now,
                ]
            );

            Auth::syncUserRole($userId, $role);

            AuditLog::log('tao_tai_khoan', 'users', $userId, null, [
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'status' => $status,
            ]);
        });

        redirect('/admin/nguoi-dung', ['success' => 'Đã tạo tài khoản người dùng thành công.']);
    }

    public function edit(string $id): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('users.update');

        $user = Database::fetchOne('SELECT TOP (1) * FROM users WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $user) {
            abort_page(404, 'Không tìm thấy tài khoản.');
        }

        $roles = Database::fetchAll("SELECT * FROM roles WHERE guard_name = 'web' ORDER BY id");
        $currentRole = Auth::primaryRole((int) $user['id']);

        render('admin/users_form', compact('user', 'roles', 'currentRole'));
    }

    public function update(string $id): void
    {
        $actor = Auth::requireAuth();
        Auth::authorizePermission('users.update');

        $user = Database::fetchOne('SELECT TOP (1) * FROM users WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $user) {
            abort_page(404, 'Không tìm thấy tài khoản.');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $role = (string) ($_POST['role'] ?? '');
        $status = (string) ($_POST['status'] ?? 'active');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $errors = [];
        if ($name === '') {
            $errors[] = 'Họ tên không được để trống.';
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        } elseif (! Validator::validateUnique('users', 'email', $email, (int) $user['id'], false)) {
            $errors[] = 'Email này đã được sử dụng bởi tài khoản khác.';
        }
        if (! in_array($role, ['admin', 'staff', 'teacher', 'student'], true)) {
            $errors[] = 'Vai trò không hợp lệ.';
        }
        if (! in_array($status, ['active', 'locked'], true)) {
            $errors[] = 'Trạng thái không hợp lệ.';
        }
        if ((int) $actor['id'] === (int) $user['id'] && $status === 'locked') {
            $errors[] = 'Bạn không thể tự khóa tài khoản đang đăng nhập.';
        }
        if ($password !== '') {
            if (strlen($password) < 8) {
                $errors[] = 'Mật khẩu mới tối thiểu 8 ký tự.';
            } elseif ($password !== $confirm) {
                $errors[] = 'Xác nhận mật khẩu mới không khớp.';
            }
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect('/admin/nguoi-dung/' . $user['id'] . '/chinh-sua');
        }

        Database::transaction(function () use ($user, $name, $email, $phone, $role, $status, $password): void {
            $oldSnapshot = [
                'name' => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'status' => $user['status'],
                'roles' => Auth::roles((int) $user['id']),
            ];

            $now = date('Y-m-d H:i:s');
            if ($password !== '') {
                Database::execute(
                    'UPDATE users SET name = ?, email = ?, phone = ?, status = ?, password = ?, updated_at = ? WHERE id = ?',
                    [$name, $email, $phone !== '' ? $phone : null, $status, password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $now, (int) $user['id']]
                );
            } else {
                Database::execute(
                    'UPDATE users SET name = ?, email = ?, phone = ?, status = ?, updated_at = ? WHERE id = ?',
                    [$name, $email, $phone !== '' ? $phone : null, $status, $now, (int) $user['id']]
                );
            }

            Auth::syncUserRole((int) $user['id'], $role);

            AuditLog::log('cap_nhat_tai_khoan', 'users', (int) $user['id'], $oldSnapshot, [
                'name' => $name,
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null,
                'status' => $status,
                'roles' => [$role],
            ]);
        });

        redirect('/admin/nguoi-dung', ['success' => 'Đã cập nhật thông tin tài khoản.']);
    }

    public function toggleStatus(string $id): void
    {
        $actor = Auth::requireAuth();
        Auth::authorizePermission('users.update');

        $user = Database::fetchOne('SELECT TOP (1) * FROM users WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $user) {
            abort_page(404, 'Không tìm thấy tài khoản.');
        }

        if ((int) $actor['id'] === (int) $user['id']) {
            redirect_back(['errors' => ['Không thể tự khóa tài khoản đang sử dụng.']]);
        }

        $oldStatus = $user['status'];
        $newStatus = $oldStatus === 'active' ? 'locked' : 'active';

        Database::transaction(function () use ($user, $oldStatus, $newStatus): void {
            Database::execute('UPDATE users SET status = ?, updated_at = ? WHERE id = ?', [
                $newStatus,
                date('Y-m-d H:i:s'),
                (int) $user['id'],
            ]);

            AuditLog::log(
                $newStatus === 'locked' ? 'khoa_tai_khoan' : 'mo_khoa_tai_khoan',
                'users',
                (int) $user['id'],
                ['status' => $oldStatus],
                ['status' => $newStatus]
            );
        });

        redirect_back([
            'success' => $newStatus === 'locked' ? 'Đã khóa tài khoản thành công.' : 'Đã mở khóa tài khoản thành công.',
        ]);
    }
}

