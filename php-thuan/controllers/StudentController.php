<?php

declare(strict_types=1);

class StudentController
{
    public function index(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasAnyRole(['admin', 'staff']) || Auth::can('students.view'));

        $search = trim((string) ($_GET['search'] ?? ''));
        $status = (string) ($_GET['trang_thai'] ?? '');

        $where = ['hv.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $where[] = '(hv.ho_ten LIKE ? OR hv.ma_hoc_vien LIKE ? OR hv.so_dien_thoai LIKE ? OR hv.email LIKE ?)';
            $like = "%{$search}%";
            array_push($params, $like, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = 'hv.trang_thai = ?';
            $params[] = $status;
        }

        $whereSql = implode(' AND ', $where);
        $countSql = "SELECT COUNT(*) FROM hoc_vien hv WHERE {$whereSql}";
        $dataSql = "SELECT hv.*, u.email AS user_email
                    FROM hoc_vien hv
                    LEFT JOIN users u ON u.id = hv.user_id AND u.deleted_at IS NULL
                    WHERE {$whereSql}
                    ORDER BY hv.id DESC";

        $students = paginate_query($countSql, $dataSql, $params, 12);
        render('academic/students_index', compact('students', 'search', 'status'));
    }

    public function create(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasAnyRole(['admin', 'staff']) || Auth::can('students.create'));

        $countAll = (int) Database::fetchValue('SELECT COUNT(*) FROM hoc_vien', [], 0);
        $nextCode = 'HV-' . str_pad((string) ($countAll + 1), 3, '0', STR_PAD_LEFT);

        $student = [
            'ma_hoc_vien' => $nextCode,
            'ngay_tao_ho_so' => date('Y-m-d'),
            'trang_thai' => 'hoat_dong',
        ];

        render('academic/students_form', ['student' => $student, 'isEdit' => false]);
    }

    public function store(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasAnyRole(['admin', 'staff']) || Auth::can('students.create'));

        $data = $this->validateInput(null, true);
        if ($data === null) {
            redirect('/dao-tao/hoc-vien/create');
        }

        $studentId = Database::transaction(function () use ($data): int {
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
                Auth::syncUserRole($userId, 'student');
            }

            $id = Database::insert(
                'INSERT INTO hoc_vien (user_id, ma_hoc_vien, ho_ten, ngay_sinh, gioi_tinh, so_dien_thoai, email, dia_chi, ngay_tao_ho_so, trang_thai, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $userId,
                    $data['ma_hoc_vien'],
                    $data['ho_ten'],
                    $data['ngay_sinh'],
                    $data['gioi_tinh'],
                    $data['so_dien_thoai'],
                    $data['email'],
                    $data['dia_chi'],
                    $data['ngay_tao_ho_so'],
                    $data['trang_thai'],
                    $now,
                    $now,
                ]
            );

            AuditLog::log('tao_hoc_vien', 'hoc_vien', $id, null, array_merge(['id' => $id], $data));

            return $id;
        });

        redirect('/dao-tao/hoc-vien/' . $studentId, ['success' => 'Đã tiếp nhận và tạo hồ sơ học viên.']);
    }

    public function show(string $id): void
    {
        $actor = Auth::requireAuth();
        $student = Database::fetchOne('SELECT TOP (1) * FROM hoc_vien WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $student) {
            abort_page(404, 'Không tìm thấy học viên.');
        }

        $canView = Auth::hasAnyRole(['admin', 'staff']) || ((int) ($student['user_id'] ?? 0) === (int) $actor['id']);
        if (! $canView && Auth::hasRole('teacher')) {
            $teacher = Auth::teacherProfile();
            if ($teacher) {
                $canView = (int) Database::fetchValue(
                    'SELECT COUNT(*) FROM lop_hoc_vien lhv
                     INNER JOIN phan_cong_giang_vien pc ON pc.lop_hoc_id = lhv.lop_hoc_id
                     WHERE lhv.hoc_vien_id = ? AND pc.giang_vien_id = ?',
                    [(int) $student['id'], (int) $teacher['id']],
                    0
                ) > 0;
            }
        }
        Auth::authorize($canView);

        $enrollments = Database::fetchAll(
            'SELECT dk.*, kh.ten_khoa_hoc
             FROM dang_ky_khoa_hoc dk
             LEFT JOIN khoa_hoc kh ON kh.id = dk.khoa_hoc_id
             WHERE dk.hoc_vien_id = ? AND dk.deleted_at IS NULL
             ORDER BY dk.ngay_dang_ky DESC',
            [(int) $student['id']]
        );

        render('academic/students_show', compact('student', 'enrollments'));
    }

    public function edit(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasAnyRole(['admin', 'staff']) || Auth::can('students.update'));

        $student = Database::fetchOne('SELECT TOP (1) * FROM hoc_vien WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $student) {
            abort_page(404, 'Không tìm thấy học viên.');
        }

        render('academic/students_form', ['student' => $student, 'isEdit' => true]);
    }

    public function update(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasAnyRole(['admin', 'staff']) || Auth::can('students.update'));

        $student = Database::fetchOne('SELECT TOP (1) * FROM hoc_vien WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $student) {
            abort_page(404, 'Không tìm thấy học viên.');
        }

        $data = $this->validateInput((int) $student['id'], false);
        if ($data === null) {
            redirect('/dao-tao/hoc-vien/' . $student['id'] . '/edit');
        }

        Database::transaction(function () use ($student, $data): void {
            $now = date('Y-m-d H:i:s');
            Database::execute(
                'UPDATE hoc_vien SET ma_hoc_vien = ?, ho_ten = ?, ngay_sinh = ?, gioi_tinh = ?, so_dien_thoai = ?, email = ?, dia_chi = ?, trang_thai = ?, updated_at = ? WHERE id = ?',
                [
                    $data['ma_hoc_vien'],
                    $data['ho_ten'],
                    $data['ngay_sinh'],
                    $data['gioi_tinh'],
                    $data['so_dien_thoai'],
                    $data['email'],
                    $data['dia_chi'],
                    $data['trang_thai'],
                    $now,
                    (int) $student['id'],
                ]
            );

            if (! empty($student['user_id'])) {
                Database::execute(
                    'UPDATE users SET name = ?, phone = ?, updated_at = ? WHERE id = ?',
                    [$data['ho_ten'], $data['so_dien_thoai'], $now, (int) $student['user_id']]
                );
            }

            $fresh = Database::fetchOne('SELECT * FROM hoc_vien WHERE id = ?', [(int) $student['id']]);
            AuditLog::log('cap_nhat_hoc_vien', 'hoc_vien', (int) $student['id'], $student, $fresh);
        });

        redirect('/dao-tao/hoc-vien/' . $student['id'], ['success' => 'Đã cập nhật hồ sơ học viên.']);
    }

    public function destroy(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('students.delete'));

        $student = Database::fetchOne('SELECT TOP (1) * FROM hoc_vien WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $student) {
            abort_page(404, 'Không tìm thấy học viên.');
        }

        $hasEnroll = (int) Database::fetchValue('SELECT COUNT(*) FROM dang_ky_khoa_hoc WHERE hoc_vien_id = ? AND deleted_at IS NULL', [(int) $student['id']], 0) > 0;
        $hasInv = (int) Database::fetchValue('SELECT COUNT(*) FROM hoa_don WHERE hoc_vien_id = ?', [(int) $student['id']], 0) > 0;

        if ($hasEnroll || $hasInv) {
            redirect('/dao-tao/hoc-vien', ['errors' => ['Không thể xóa học viên đã có lịch sử đăng ký hoặc hóa đơn.']]);
        }

        Database::transaction(function () use ($student): void {
            $now = date('Y-m-d H:i:s');
            Database::execute('UPDATE hoc_vien SET deleted_at = ?, updated_at = ? WHERE id = ?', [$now, $now, (int) $student['id']]);
            AuditLog::log('xoa_hoc_vien', 'hoc_vien', (int) $student['id'], $student);
        });

        redirect('/dao-tao/hoc-vien', ['success' => 'Đã xóa hồ sơ học viên.']);
    }

    private function validateInput(?int $ignoreId, bool $isCreate): ?array
    {
        $ma = trim((string) ($_POST['ma_hoc_vien'] ?? ''));
        $hoTen = trim((string) ($_POST['ho_ten'] ?? ''));
        $ngaySinh = trim((string) ($_POST['ngay_sinh'] ?? ''));
        $gioiTinh = (string) ($_POST['gioi_tinh'] ?? '');
        $sdt = trim((string) ($_POST['so_dien_thoai'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $diaChi = trim((string) ($_POST['dia_chi'] ?? ''));
        $ngayTao = trim((string) ($_POST['ngay_tao_ho_so'] ?? date('Y-m-d')));
        $trangThai = (string) ($_POST['trang_thai'] ?? 'hoat_dong');
        $taoTK = $isCreate && ! empty($_POST['tao_tai_khoan']);
        $matKhau = (string) ($_POST['mat_khau'] ?? '');

        $errors = [];
        if ($ma === '' || mb_strlen($ma) > 50) {
            $errors[] = 'Mã học viên không hợp lệ.';
        } elseif (! Validator::validateUnique('hoc_vien', 'ma_hoc_vien', $ma, $ignoreId, false)) {
            $errors[] = 'Mã học viên đã tồn tại.';
        }
        if ($hoTen === '' || mb_strlen($hoTen) > 150) {
            $errors[] = 'Họ tên học viên không hợp lệ.';
        }
        if ($ngaySinh !== '' && (! Validator::isValidDate($ngaySinh) || $ngaySinh >= date('Y-m-d'))) {
            $errors[] = 'Ngày sinh phải là ngày hợp lệ trong quá khứ.';
        }
        if ($gioiTinh !== '' && ! in_array($gioiTinh, ['nam', 'nu', 'khac'], true)) {
            $errors[] = 'Giới tính không hợp lệ.';
        }
        if ($sdt === '' || mb_strlen($sdt) > 20) {
            $errors[] = 'Số điện thoại không hợp lệ.';
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        } elseif (! Validator::validateUnique('hoc_vien', 'email', $email, $ignoreId, false)) {
            $errors[] = 'Email học viên đã tồn tại.';
        }
        if (! in_array($trangThai, ['hoat_dong', 'tam_ngung', 'da_tot_nghiep'], true)) {
            $errors[] = 'Trạng thái học viên không hợp lệ.';
        }
        if ($taoTK) {
            if (! Validator::validateUnique('users', 'email', $email, null, false)) {
                $errors[] = 'Email này đã có tài khoản người dùng trên hệ thống.';
            }
            if (strlen($matKhau) < 8) {
                $errors[] = 'Mật khẩu tài khoản học viên tối thiểu 8 ký tự.';
            }
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            return null;
        }

        return [
            'ma_hoc_vien' => $ma,
            'ho_ten' => $hoTen,
            'ngay_sinh' => $ngaySinh !== '' ? $ngaySinh : null,
            'gioi_tinh' => $gioiTinh !== '' ? $gioiTinh : null,
            'so_dien_thoai' => $sdt,
            'email' => $email,
            'dia_chi' => $diaChi !== '' ? $diaChi : null,
            'ngay_tao_ho_so' => $ngayTao !== '' ? $ngayTao : date('Y-m-d'),
            'trang_thai' => $trangThai,
            'tao_tai_khoan' => $taoTK,
            'mat_khau' => $matKhau,
        ];
    }
}

