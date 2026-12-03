<?php

declare(strict_types=1);

class AuthController
{
    public function showLoginForm(): void
    {
        Auth::requireGuest();
        render('auth/login', [], 'layouts/guest');
    }

    public function login(): void
    {
        Auth::requireGuest();

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $errors = [];
        if ($email === '') {
            $errors[] = 'Vui lòng nhập email đăng nhập.';
        } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Địa chỉ email không đúng định dạng.';
        }
        if ($password === '') {
            $errors[] = 'Vui lòng nhập mật khẩu.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors, ['email' => $email]);
            redirect('/dang-nhap');
        }

        $user = Database::fetchOne(
            'SELECT TOP (1) * FROM users WHERE email = ? AND deleted_at IS NULL',
            [$email]
        );

        if ($user && $user['status'] !== 'active') {
            with_old_and_errors(['Tài khoản này đang bị khóa. Vui lòng liên hệ quản trị viên.'], ['email' => $email]);
            redirect('/dang-nhap');
        }

        if (! $user || ! password_verify($password, $user['password'])) {
            with_old_and_errors(['Email hoặc mật khẩu không chính xác.'], ['email' => $email]);
            redirect('/dang-nhap');
        }

        Auth::loginById((int) $user['id']);
        Database::execute('UPDATE users SET last_login_at = ?, updated_at = ? WHERE id = ?', [
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s'),
            (int) $user['id'],
        ]);

        AuditLog::log('dang_nhap', 'users', (int) $user['id'], null, ['email' => $user['email']], (int) $user['id']);

        $intended = $_SESSION['_intended'] ?? null;
        unset($_SESSION['_intended']);
        if (is_string($intended) && $intended !== '' && ! str_contains($intended, '/dang-nhap')) {
            header('Location: ' . $intended);
            exit;
        }

        redirect('/dashboard');
    }

    public function logout(): void
    {
        $userId = Auth::id();
        if ($userId) {
            AuditLog::log('dang_xuat', 'users', $userId, null, null, $userId);
        }
        Auth::logout();
        redirect('/dang-nhap', ['success' => 'Bạn đã đăng xuất an toàn.']);
    }

    public function showProfile(): void
    {
        $user = Auth::requireAuth();
        $roles = Auth::roles((int) $user['id']);

        render('auth/profile', [
            'user' => $user,
            'roles' => $roles,
        ]);
    }

    public function updateProfile(): void
    {
        $user = Auth::requireAuth();
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));

        $errors = [];
        if ($name === '') {
            $errors[] = 'Vui lòng nhập họ và tên.';
        } elseif (mb_strlen($name) > 150) {
            $errors[] = 'Họ và tên không được vượt quá 150 ký tự.';
        }
        if (mb_strlen($phone) > 20) {
            $errors[] = 'Số điện thoại không được vượt quá 20 ký tự.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect_back();
        }

        $old = ['name' => $user['name'], 'phone' => $user['phone']];
        $new = ['name' => $name, 'phone' => $phone !== '' ? $phone : null];

        Database::execute(
            'UPDATE users SET name = ?, phone = ?, updated_at = ? WHERE id = ?',
            [$new['name'], $new['phone'], date('Y-m-d H:i:s'), (int) $user['id']]
        );

        AuditLog::log('cap_nhat_ho_so_ca_nhan', 'users', (int) $user['id'], $old, $new);

        redirect_back(['success' => 'Đã cập nhật thông tin cá nhân.']);
    }

    public function updatePassword(): void
    {
        $user = Auth::requireAuth();
        $current = (string) ($_POST['current_password'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $errors = [];
        if ($current === '') {
            $errors[] = 'Vui lòng nhập mật khẩu hiện tại.';
        } elseif (! password_verify($current, $user['password'])) {
            $errors[] = 'Mật khẩu hiện tại không chính xác.';
        }

        if ($password === '') {
            $errors[] = 'Vui lòng nhập mật khẩu mới.';
        } else {
            if (strlen($password) < 8 || ! preg_match('/[A-Za-z]/', $password) || ! preg_match('/[0-9]/', $password)) {
                $errors[] = 'Mật khẩu mới phải tối thiểu 8 ký tự, gồm cả chữ và số.';
            }
            if ($password !== $confirm) {
                $errors[] = 'Xác nhận mật khẩu mới không khớp.';
            }
        }

        if (! empty($errors)) {
            with_old_and_errors($errors, []);
            redirect_back();
        }

        Database::execute(
            'UPDATE users SET password = ?, updated_at = ? WHERE id = ?',
            [password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), date('Y-m-d H:i:s'), (int) $user['id']]
        );

        AuditLog::log('doi_mat_khau', 'users', (int) $user['id']);

        redirect_back(['success' => 'Đổi mật khẩu thành công.']);
    }
}

