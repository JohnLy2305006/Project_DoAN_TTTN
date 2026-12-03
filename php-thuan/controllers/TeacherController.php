<?php

declare(strict_types=1);

class TeacherController
{
    public function index(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasAnyRole(['admin', 'staff']) || Auth::can('teachers.view'));

        $search = trim((string) ($_GET['search'] ?? ''));
        $status = (string) ($_GET['trang_thai'] ?? '');

        $where = ['gv.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $where[] = '(gv.ho_ten LIKE ? OR gv.ma_giang_vien LIKE ? OR gv.chuyen_mon LIKE ?)';
            $like = "%{$search}%";
            array_push($params, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = 'gv.trang_thai = ?';
            $params[] = $status;
        }

        $whereSql = implode(' AND ', $where);
        $countSql = "SELECT COUNT(*) FROM giang_vien gv WHERE {$whereSql}";
        $dataSql = "SELECT gv.*, COALESCE(pcc.cnt, 0) AS lop_hocs_count
                    FROM giang_vien gv
                    LEFT JOIN (
                        SELECT pc.giang_vien_id, COUNT(*) AS cnt
                        FROM phan_cong_giang_vien pc
                        INNER JOIN lop_hoc lh ON lh.id = pc.lop_hoc_id AND lh.deleted_at IS NULL
                        GROUP BY pc.giang_vien_id
                    ) pcc ON pcc.giang_vien_id = gv.id
                    WHERE {$whereSql}
                    ORDER BY gv.id DESC";

        $teachers = paginate_query($countSql, $dataSql, $params, 12);
        render('academic/teachers_index', compact('teachers', 'search', 'status'));
    }

    public function create(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('teachers.manage'));

        $countAll = (int) Database::fetchValue('SELECT COUNT(*) FROM giang_vien', [], 0);
        $nextCode = 'GV-' . str_pad((string) ($countAll + 1), 3, '0', STR_PAD_LEFT);

        $teacher = [
            'ma_giang_vien' => $nextCode,
            'ngay_vao_lam' => date('Y-m-d'),
            'trang_thai' => 'dang_cong_tac',
        ];

        render('academic/teachers_form', ['teacher' => $teacher, 'isEdit' => false]);
    }

    public function store(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('teachers.manage'));

        $data = $this->validateInput(null, true);
        if ($data === null) {
            redirect('/dao-tao/giang-vien/create');
        }

        $teacherId = Database::transaction(function () use ($data): int {
            $now = date('Y-m-d H:i:s');
            $userId = null;

            if ($data['tao_tai_khoan']) {
                $userId = Database::insert(
                    'INSERT INTO users (name, email, phone, status, password, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [
                        $data['ho_ten'],
                        $data['email'],
                        $data['so_dien_thoai'],
                        'active',
                        password_hash($data['mat_khau'], PASSWORD_BCRYPT, ['cost' => 12]),
                        $now,
                        $now,
                    ]
                );
                Auth::syncUserRole($userId, 'teacher');
            }

            $id = Database::insert(
                'INSERT INTO giang_vien (user_id, ma_giang_vien, ho_ten, ngay_sinh, gioi_tinh, so_dien_thoai, email, chuyen_mon, trinh_do, ngay_vao_lam, trang_thai, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $userId,
                    $data['ma_giang_vien'],
                    $data['ho_ten'],
                    $data['ngay_sinh'],
                    $data['gioi_tinh'],
                    $data['so_dien_thoai'],
                    $data['email'],
                    $data['chuyen_mon'],
                    $data['trinh_do'],
                    $data['ngay_vao_lam'],
                    $data['trang_thai'],
                    $now,
                    $now,
                ]
            );

            AuditLog::log('tao_giang_vien', 'giang_vien', $id, null, array_merge(['id' => $id], $data));

            return $id;
        });

        redirect('/dao-tao/giang-vien/' . $teacherId, ['success' => 'Đã thêm giảng viên mới.']);
    }

    public function show(string $id): void
    {
        $actor = Auth::requireAuth();
        $teacher = Database::fetchOne('SELECT TOP (1) * FROM giang_vien WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $teacher) {
            abort_page(404, 'Không tìm thấy giảng viên.');
        }

        $canView = Auth::hasAnyRole(['admin', 'staff']) || ((int) ($teacher['user_id'] ?? 0) === (int) $actor['id']);
        Auth::authorize($canView);

        $classes = Database::fetchAll(
            'SELECT lh.*, kh.ten_khoa_hoc
             FROM lop_hoc lh
             INNER JOIN phan_cong_giang_vien pc ON pc.lop_hoc_id = lh.id
             LEFT JOIN khoa_hoc kh ON kh.id = lh.khoa_hoc_id
             WHERE pc.giang_vien_id = ? AND lh.deleted_at IS NULL
             ORDER BY lh.id DESC',
            [(int) $teacher['id']]
        );

        $schedules = Database::fetchAll(
            'SELECT l.*, lh.ten_lop, ph.ten_phong
             FROM lich_hoc l
             LEFT JOIN lop_hoc lh ON lh.id = l.lop_hoc_id
             LEFT JOIN phong_hoc ph ON ph.id = l.phong_hoc_id
             WHERE l.giang_vien_id = ?
             ORDER BY l.ngay_hoc ASC, l.gio_bat_dau ASC',
            [(int) $teacher['id']]
        );

        render('academic/teachers_show', compact('teacher', 'classes', 'schedules'));
    }

    public function edit(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('teachers.manage'));

        $teacher = Database::fetchOne('SELECT TOP (1) * FROM giang_vien WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $teacher) {
            abort_page(404, 'Không tìm thấy giảng viên.');
        }

        render('academic/teachers_form', ['teacher' => $teacher, 'isEdit' => true]);
    }

    public function update(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('teachers.manage'));

        $teacher = Database::fetchOne('SELECT TOP (1) * FROM giang_vien WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $teacher) {
            abort_page(404, 'Không tìm thấy giảng viên.');
        }

        $data = $this->validateInput((int) $teacher['id'], false);
        if ($data === null) {
            redirect('/dao-tao/giang-vien/' . $teacher['id'] . '/edit');
        }

        Database::transaction(function () use ($teacher, $data): void {
            $now = date('Y-m-d H:i:s');
            Database::execute(
                'UPDATE giang_vien SET ma_giang_vien = ?, ho_ten = ?, ngay_sinh = ?, gioi_tinh = ?, so_dien_thoai = ?, email = ?, chuyen_mon = ?, trinh_do = ?, ngay_vao_lam = ?, trang_thai = ?, updated_at = ? WHERE id = ?',
                [
                    $data['ma_giang_vien'],
                    $data['ho_ten'],
                    $data['ngay_sinh'],
                    $data['gioi_tinh'],
                    $data['so_dien_thoai'],
                    $data['email'],
                    $data['chuyen_mon'],
                    $data['trinh_do'],
                    $data['ngay_vao_lam'],
                    $data['trang_thai'],
                    $now,
                    (int) $teacher['id'],
                ]
            );

            if (! empty($teacher['user_id'])) {
                Database::execute(
                    'UPDATE users SET name = ?, phone = ?, updated_at = ? WHERE id = ?',
                    [$data['ho_ten'], $data['so_dien_thoai'], $now, (int) $teacher['user_id']]
                );
            }

            $fresh = Database::fetchOne('SELECT * FROM giang_vien WHERE id = ?', [(int) $teacher['id']]);
            AuditLog::log('cap_nhat_giang_vien', 'giang_vien', (int) $teacher['id'], $teacher, $fresh);
        });

        redirect('/dao-tao/giang-vien/' . $teacher['id'], ['success' => 'Đã cập nhật thông tin giảng viên.']);
    }

    public function destroy(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('teachers.manage'));

        $teacher = Database::fetchOne('SELECT TOP (1) * FROM giang_vien WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $teacher) {
            abort_page(404, 'Không tìm thấy giảng viên.');
        }

        $hasAssign = (int) Database::fetchValue('SELECT COUNT(*) FROM phan_cong_giang_vien WHERE giang_vien_id = ?', [(int) $teacher['id']], 0) > 0;
        $hasSchedule = (int) Database::fetchValue('SELECT COUNT(*) FROM lich_hoc WHERE giang_vien_id = ?', [(int) $teacher['id']], 0) > 0;

        if ($hasAssign || $hasSchedule) {
            redirect('/dao-tao/giang-vien', ['errors' => ['Không thể xóa giảng viên đang có phân công lớp hoặc lịch giảng dạy.']]);
        }

        Database::transaction(function () use ($teacher): void {
            $now = date('Y-m-d H:i:s');
            Database::execute('UPDATE giang_vien SET deleted_at = ?, updated_at = ? WHERE id = ?', [$now, $now, (int) $teacher['id']]);
            AuditLog::log('xoa_giang_vien', 'giang_vien', (int) $teacher['id'], $teacher);
        });

        redirect('/dao-tao/giang-vien', ['success' => 'Đã xóa giảng viên.']);
    }

    private function validateInput(?int $ignoreId, bool $isCreate): ?array
    {
        $ma = trim((string) ($_POST['ma_giang_vien'] ?? ''));
        $hoTen = trim((string) ($_POST['ho_ten'] ?? ''));
        $ngaySinh = trim((string) ($_POST['ngay_sinh'] ?? ''));
        $gioiTinh = (string) ($_POST['gioi_tinh'] ?? '');
        $sdt = trim((string) ($_POST['so_dien_thoai'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $chuyenMon = trim((string) ($_POST['chuyen_mon'] ?? ''));
        $trinhDo = trim((string) ($_POST['trinh_do'] ?? ''));
        $ngayVaoLam = trim((string) ($_POST['ngay_vao_lam'] ?? date('Y-m-d')));
        $trangThai = (string) ($_POST['trang_thai'] ?? 'dang_cong_tac');
        $taoTK = $isCreate && ! empty($_POST['tao_tai_khoan']);
        $matKhau = (string) ($_POST['mat_khau'] ?? '');

        $errors = [];
        if ($ma === '' || mb_strlen($ma) > 50) {
            $errors[] = 'Mã giảng viên không hợp lệ.';
        } elseif (! Validator::validateUnique('giang_vien', 'ma_giang_vien', $ma, $ignoreId, false)) {
            $errors[] = 'Mã giảng viên đã tồn tại.';
        }
        if ($hoTen === '' || mb_strlen($hoTen) > 150) {
            $errors[] = 'Họ tên giảng viên không hợp lệ.';
        }
        if ($ngaySinh !== '' && (! Validator::isValidDate($ngaySinh) || $ngaySinh >= date('Y-m-d'))) {
            $errors[] = 'Ngày sinh phải hợp lệ và trong quá khứ.';
        }
        if ($sdt === '' || mb_strlen($sdt) > 20) {
            $errors[] = 'Số điện thoại không hợp lệ.';
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        } elseif (! Validator::validateUnique('giang_vien', 'email', $email, $ignoreId, false)) {
            $errors[] = 'Email giảng viên đã tồn tại.';
        }
        if ($chuyenMon === '' || $trinhDo === '') {
            $errors[] = 'Chuyên môn và trình độ không được để trống.';
        }
        if (! Validator::isValidDate($ngayVaoLam)) {
            $errors[] = 'Ngày vào làm không hợp lệ.';
        }
        if (! in_array($trangThai, ['dang_cong_tac', 'tam_nghi', 'nghi_viec'], true)) {
            $errors[] = 'Trạng thái giảng viên không hợp lệ.';
        }
        if ($taoTK) {
            if (! Validator::validateUnique('users', 'email', $email, null, false)) {
                $errors[] = 'Email này đã tồn tại tài khoản người dùng.';
            }
            if (strlen($matKhau) < 8) {
                $errors[] = 'Mật khẩu tài khoản giảng viên tối thiểu 8 ký tự.';
            }
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            return null;
        }

        return [
            'ma_giang_vien' => $ma,
            'ho_ten' => $hoTen,
            'ngay_sinh' => $ngaySinh !== '' ? $ngaySinh : null,
            'gioi_tinh' => $gioiTinh !== '' ? $gioiTinh : null,
            'so_dien_thoai' => $sdt,
            'email' => $email,
            'chuyen_mon' => $chuyenMon,
            'trinh_do' => $trinhDo,
            'ngay_vao_lam' => $ngayVaoLam,
            'trang_thai' => $trangThai,
            'tao_tai_khoan' => $taoTK,
            'mat_khau' => $matKhau,
        ];
    }
}

