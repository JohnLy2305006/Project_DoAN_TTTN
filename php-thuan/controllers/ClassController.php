<?php

declare(strict_types=1);

class ClassController
{
    public function index(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasAnyRole(['admin', 'staff', 'teacher', 'student']) || Auth::can('classes.view'));

        $search = trim((string) ($_GET['search'] ?? ''));
        $status = (string) ($_GET['trang_thai'] ?? '');

        $where = ['lh.deleted_at IS NULL'];
        $params = [];

        if (Auth::hasRole('teacher') && ! Auth::hasAnyRole(['admin', 'staff'])) {
            $teacher = Auth::teacherProfile();
            $teacherId = $teacher ? (int) $teacher['id'] : 0;
            $where[] = 'EXISTS (SELECT 1 FROM phan_cong_giang_vien pc WHERE pc.lop_hoc_id = lh.id AND pc.giang_vien_id = ?)';
            $params[] = $teacherId;
        } elseif (Auth::hasRole('student') && ! Auth::hasAnyRole(['admin', 'staff'])) {
            $student = Auth::studentProfile();
            $studentId = $student ? (int) $student['id'] : 0;
            $where[] = 'EXISTS (SELECT 1 FROM lop_hoc_vien lhv WHERE lhv.lop_hoc_id = lh.id AND lhv.hoc_vien_id = ?)';
            $params[] = $studentId;
        }

        if ($search !== '') {
            $where[] = '(lh.ten_lop LIKE ? OR lh.ma_lop LIKE ?)';
            $like = "%{$search}%";
            $params[] = $like;
            $params[] = $like;
        }
        if ($status !== '') {
            $where[] = 'lh.trang_thai = ?';
            $params[] = $status;
        }

        $whereSql = implode(' AND ', $where);
        $countSql = "SELECT COUNT(*) FROM lop_hoc lh WHERE {$whereSql}";
        $dataSql = "SELECT lh.*, kh.ten_khoa_hoc, ph.ten_phong,
                           COALESCE(lhvc.cnt, 0) AS official_students_count
                    FROM lop_hoc lh
                    LEFT JOIN khoa_hoc kh ON kh.id = lh.khoa_hoc_id
                    LEFT JOIN phong_hoc ph ON ph.id = lh.phong_hoc_id
                    LEFT JOIN (
                        SELECT lop_hoc_id, COUNT(*) AS cnt
                        FROM lop_hoc_vien
                        WHERE trang_thai IN ('dang_hoc', 'hoan_thanh')
                        GROUP BY lop_hoc_id
                    ) lhvc ON lhvc.lop_hoc_id = lh.id
                    WHERE {$whereSql}
                    ORDER BY lh.id DESC";

        $classes = paginate_query($countSql, $dataSql, $params, 12);
        render('academic/classes_index', compact('classes', 'search', 'status'));
    }

    public function create(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('classes.manage'));

        $courses = Database::fetchAll("SELECT * FROM khoa_hoc WHERE deleted_at IS NULL AND trang_thai IN ('dang_mo', 'tam_dung') ORDER BY ten_khoa_hoc");
        $rooms = Database::fetchAll("SELECT * FROM phong_hoc WHERE deleted_at IS NULL AND trang_thai = 'san_sang' ORDER BY ten_phong");

        $courseClass = [
            'si_so_toi_da' => 20,
            'trang_thai' => 'dang_mo',
            'khung_gio' => '',
        ];

        render('academic/classes_form', ['courseClass' => $courseClass, 'courses' => $courses, 'rooms' => $rooms, 'isEdit' => false]);
    }

    public function store(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('classes.manage'));

        $data = $this->validateInput();
        if ($data === null) {
            redirect('/dao-tao/lop-hoc/create');
        }

        $classId = Database::transaction(function () use ($data): int {
            $now = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO lop_hoc (ma_lop, ten_lop, khung_gio, khoa_hoc_id, phong_hoc_id, si_so_toi_da, ngay_bat_dau, ngay_ket_thuc, trang_thai, mo_ta, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $data['ma_lop'],
                    $data['ten_lop'],
                    $data['khung_gio'],
                    $data['khoa_hoc_id'],
                    $data['phong_hoc_id'],
                    $data['si_so_toi_da'],
                    $data['ngay_bat_dau'],
                    $data['ngay_ket_thuc'],
                    $data['trang_thai'],
                    $data['mo_ta'],
                    $now,
                    $now,
                ]
            );
            AuditLog::log('tao_lop_hoc', 'lop_hoc', $id, null, array_merge(['id' => $id], $data));

            return $id;
        });

        redirect('/dao-tao/lop-hoc/' . $classId, ['success' => 'Đã mở lớp học mới.']);
    }

    public function show(string $id): void
    {
        Auth::requireAuth();

        $courseClass = Database::fetchOne(
            'SELECT TOP (1) lh.*, kh.ten_khoa_hoc, ph.ten_phong
             FROM lop_hoc lh
             LEFT JOIN khoa_hoc kh ON kh.id = lh.khoa_hoc_id
             LEFT JOIN phong_hoc ph ON ph.id = lh.phong_hoc_id
             WHERE lh.id = ? AND lh.deleted_at IS NULL',
            [(int) $id]
        );
        if (! $courseClass) {
            abort_page(404, 'Không tìm thấy lớp học.');
        }

        $canView = Auth::hasAnyRole(['admin', 'staff']);
        if (! $canView && Auth::hasRole('teacher')) {
            $teacher = Auth::teacherProfile();
            if ($teacher) {
                $canView = (int) Database::fetchValue(
                    'SELECT COUNT(*) FROM phan_cong_giang_vien WHERE lop_hoc_id = ? AND giang_vien_id = ?',
                    [(int) $courseClass['id'], (int) $teacher['id']],
                    0
                ) > 0;
            }
        }
        if (! $canView && Auth::hasRole('student')) {
            $student = Auth::studentProfile();
            if ($student) {
                $canView = (int) Database::fetchValue(
                    'SELECT COUNT(*) FROM lop_hoc_vien WHERE lop_hoc_id = ? AND hoc_vien_id = ?',
                    [(int) $courseClass['id'], (int) $student['id']],
                    0
                ) > 0;
            }
        }
        Auth::authorize($canView);

        $officialCount = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM lop_hoc_vien WHERE lop_hoc_id = ? AND trang_thai IN ('dang_hoc', 'hoan_thanh')",
            [(int) $courseClass['id']],
            0
        );

        $assignments = Database::fetchAll(
            'SELECT pc.*, gv.ho_ten, gv.id AS teacher_id
             FROM phan_cong_giang_vien pc
             INNER JOIN giang_vien gv ON gv.id = pc.giang_vien_id
             WHERE pc.lop_hoc_id = ?',
            [(int) $courseClass['id']]
        );

        $students = Database::fetchAll(
            'SELECT lhv.*, hv.ma_hoc_vien, hv.ho_ten
             FROM lop_hoc_vien lhv
             INNER JOIN hoc_vien hv ON hv.id = lhv.hoc_vien_id
             WHERE lhv.lop_hoc_id = ?',
            [(int) $courseClass['id']]
        );

        $schedules = Database::fetchAll(
            'SELECT l.*, gv.ho_ten AS ten_giang_vien, ph.ten_phong
             FROM lich_hoc l
             LEFT JOIN giang_vien gv ON gv.id = l.giang_vien_id
             LEFT JOIN phong_hoc ph ON ph.id = l.phong_hoc_id
             WHERE l.lop_hoc_id = ?
             ORDER BY l.ngay_hoc ASC, l.gio_bat_dau ASC',
            [(int) $courseClass['id']]
        );

        $teachers = Database::fetchAll("SELECT * FROM giang_vien WHERE deleted_at IS NULL AND trang_thai = 'dang_cong_tac' ORDER BY ho_ten");

        render('academic/classes_show', compact('courseClass', 'officialCount', 'assignments', 'students', 'schedules', 'teachers'));
    }

    public function edit(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('classes.manage'));

        $courseClass = Database::fetchOne('SELECT TOP (1) * FROM lop_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $courseClass) {
            abort_page(404, 'Không tìm thấy lớp học.');
        }

        $courses = Database::fetchAll('SELECT * FROM khoa_hoc WHERE deleted_at IS NULL ORDER BY ten_khoa_hoc');
        $rooms = Database::fetchAll('SELECT * FROM phong_hoc WHERE deleted_at IS NULL ORDER BY ten_phong');

        render('academic/classes_form', ['courseClass' => $courseClass, 'courses' => $courses, 'rooms' => $rooms, 'isEdit' => true]);
    }

    public function update(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('classes.manage'));

        $courseClass = Database::fetchOne('SELECT TOP (1) * FROM lop_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $courseClass) {
            abort_page(404, 'Không tìm thấy lớp học.');
        }

        $data = $this->validateInput((int) $courseClass['id']);
        if ($data === null) {
            redirect('/dao-tao/lop-hoc/' . $courseClass['id'] . '/edit');
        }

        $currentStudents = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM lop_hoc_vien WHERE lop_hoc_id = ? AND trang_thai IN ('dang_hoc', 'hoan_thanh')",
            [(int) $courseClass['id']],
            0
        );
        if ($data['si_so_toi_da'] < $currentStudents) {
            with_old_and_errors(["Sĩ số tối đa không được nhỏ hơn số học viên chính thức hiện có ({$currentStudents})."]);
            redirect('/dao-tao/lop-hoc/' . $courseClass['id'] . '/edit');
        }

        Database::transaction(function () use ($courseClass, $data): void {
            $now = date('Y-m-d H:i:s');
            Database::execute(
                'UPDATE lop_hoc SET ma_lop = ?, ten_lop = ?, khung_gio = ?, khoa_hoc_id = ?, phong_hoc_id = ?, si_so_toi_da = ?, ngay_bat_dau = ?, ngay_ket_thuc = ?, trang_thai = ?, mo_ta = ?, updated_at = ? WHERE id = ?',
                [
                    $data['ma_lop'],
                    $data['ten_lop'],
                    $data['khung_gio'],
                    $data['khoa_hoc_id'],
                    $data['phong_hoc_id'],
                    $data['si_so_toi_da'],
                    $data['ngay_bat_dau'],
                    $data['ngay_ket_thuc'],
                    $data['trang_thai'],
                    $data['mo_ta'],
                    $now,
                    (int) $courseClass['id'],
                ]
            );
            $fresh = Database::fetchOne('SELECT * FROM lop_hoc WHERE id = ?', [(int) $courseClass['id']]);
            AuditLog::log('cap_nhat_lop_hoc', 'lop_hoc', (int) $courseClass['id'], $courseClass, $fresh);
        });

        redirect('/dao-tao/lop-hoc/' . $courseClass['id'], ['success' => 'Đã cập nhật thông tin lớp học.']);
    }

    public function assignTeacher(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('classes.manage'));

        $courseClass = Database::fetchOne('SELECT TOP (1) * FROM lop_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $courseClass) {
            abort_page(404, 'Không tìm thấy lớp học.');
        }

        $teacherId = (int) ($_POST['giang_vien_id'] ?? 0);
        $role = (string) ($_POST['vai_tro_giang_day'] ?? 'giang_vien_chinh');
        $ngay = trim((string) ($_POST['ngay_phan_cong'] ?? date('Y-m-d')));

        $errors = [];
        if (! Validator::exists('giang_vien', $teacherId, true)) {
            $errors[] = 'Giảng viên không hợp lệ.';
        }
        if (! in_array($role, ['giang_vien_chinh', 'tro_giang'], true)) {
            $errors[] = 'Vai trò giảng dạy không hợp lệ.';
        }
        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect_back();
        }

        Database::transaction(function () use ($courseClass, $teacherId, $role, $ngay): void {
            $now = date('Y-m-d H:i:s');
            $existing = Database::fetchOne(
                'SELECT TOP (1) id FROM phan_cong_giang_vien WHERE lop_hoc_id = ? AND giang_vien_id = ?',
                [(int) $courseClass['id'], $teacherId]
            );

            if ($existing) {
                Database::execute(
                    'UPDATE phan_cong_giang_vien SET vai_tro_giang_day = ?, ngay_phan_cong = ?, trang_thai = ?, updated_at = ? WHERE id = ?',
                    [$role, $ngay, 'dang_phu_trach', $now, (int) $existing['id']]
                );
                $assignId = (int) $existing['id'];
            } else {
                $assignId = Database::insert(
                    'INSERT INTO phan_cong_giang_vien (lop_hoc_id, giang_vien_id, vai_tro_giang_day, ngay_phan_cong, trang_thai, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [(int) $courseClass['id'], $teacherId, $role, $ngay, 'dang_phu_trach', $now, $now]
                );
            }

            AuditLog::log('phan_cong_giang_vien', 'phan_cong_giang_vien', $assignId, null, [
                'lop_hoc_id' => (int) $courseClass['id'],
                'giang_vien_id' => $teacherId,
                'vai_tro_giang_day' => $role,
            ]);
        });

        redirect_back(['success' => 'Đã phân công giảng viên cho lớp học.']);
    }

    public function removeTeacher(string $id, string $teacherId): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('classes.manage'));

        Database::transaction(function () use ($id, $teacherId): void {
            Database::execute(
                'DELETE FROM phan_cong_giang_vien WHERE lop_hoc_id = ? AND giang_vien_id = ?',
                [(int) $id, (int) $teacherId]
            );
            AuditLog::log('go_phan_cong_giang_vien', 'lop_hoc', (int) $id, ['giang_vien_id' => (int) $teacherId]);
        });

        redirect_back(['success' => 'Đã gỡ phân công giảng viên.']);
    }

    public function destroy(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('classes.manage'));

        $courseClass = Database::fetchOne('SELECT TOP (1) * FROM lop_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $courseClass) {
            abort_page(404, 'Không tìm thấy lớp học.');
        }

        $hasStudents = (int) Database::fetchValue('SELECT COUNT(*) FROM lop_hoc_vien WHERE lop_hoc_id = ?', [(int) $courseClass['id']], 0) > 0;
        if ($hasStudents) {
            redirect('/dao-tao/lop-hoc', ['errors' => ['Không thể xóa lớp học đã có học viên tham gia.']]);
        }

        Database::transaction(function () use ($courseClass): void {
            $now = date('Y-m-d H:i:s');
            Database::execute('UPDATE lop_hoc SET deleted_at = ?, updated_at = ? WHERE id = ?', [$now, $now, (int) $courseClass['id']]);
            AuditLog::log('xoa_lop_hoc', 'lop_hoc', (int) $courseClass['id'], $courseClass);
        });

        redirect('/dao-tao/lop-hoc', ['success' => 'Đã xóa lớp học.']);
    }

    private function validateInput(?int $ignoreId = null): ?array
    {
        $ma = trim((string) ($_POST['ma_lop'] ?? ''));
        $ten = trim((string) ($_POST['ten_lop'] ?? ''));
        $khungGio = trim((string) ($_POST['khung_gio'] ?? ''));
        $courseId = (int) ($_POST['khoa_hoc_id'] ?? 0);
        $roomId = (int) ($_POST['phong_hoc_id'] ?? 0);
        $siSo = (int) ($_POST['si_so_toi_da'] ?? 0);
        $batDau = trim((string) ($_POST['ngay_bat_dau'] ?? ''));
        $ketThuc = trim((string) ($_POST['ngay_ket_thuc'] ?? ''));
        $trangThai = (string) ($_POST['trang_thai'] ?? 'dang_mo');
        $moTa = trim((string) ($_POST['mo_ta'] ?? ''));

        $errors = [];
        if ($ma === '' || mb_strlen($ma) > 50) {
            $errors[] = 'Mã lớp không hợp lệ.';
        } elseif (! Validator::validateUnique('lop_hoc', 'ma_lop', $ma, $ignoreId, false)) {
            $errors[] = 'Mã lớp đã tồn tại.';
        }
        if ($ten === '' || mb_strlen($ten) > 200) {
            $errors[] = 'Tên lớp không hợp lệ.';
        }
        if (! Validator::exists('khoa_hoc', $courseId, true)) {
            $errors[] = 'Khóa học không hợp lệ.';
        }
        if ($roomId > 0) {
            $room = Database::fetchOne('SELECT TOP (1) * FROM phong_hoc WHERE id = ? AND deleted_at IS NULL', [$roomId]);
            if (! $room) {
                $errors[] = 'Phòng học không tồn tại.';
            } elseif ($siSo > (int) $room['suc_chua']) {
                $errors[] = "Sĩ số tối đa ({$siSo}) vượt quá sức chứa phòng học ({$room['suc_chua']}).";
            }
        }
        if ($siSo < 1 || $siSo > 500) {
            $errors[] = 'Sĩ số tối đa phải từ 1 đến 500.';
        }
        if (! Validator::isValidDate($batDau) || ! Validator::isValidDate($ketThuc) || $ketThuc < $batDau) {
            $errors[] = 'Ngày bắt đầu và ngày kết thúc không hợp lệ.';
        }
        if (! in_array($trangThai, ['du_kien', 'dang_mo', 'dang_hoc', 'da_ket_thuc', 'da_huy'], true)) {
            $errors[] = 'Trạng thái lớp học không hợp lệ.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            return null;
        }

        return [
            'ma_lop' => $ma,
            'ten_lop' => $ten,
            'khung_gio' => $khungGio !== '' ? $khungGio : null,
            'khoa_hoc_id' => $courseId,
            'phong_hoc_id' => $roomId > 0 ? $roomId : null,
            'si_so_toi_da' => $siSo,
            'ngay_bat_dau' => $batDau,
            'ngay_ket_thuc' => $ketThuc,
            'trang_thai' => $trangThai,
            'mo_ta' => $moTa !== '' ? $moTa : null,
        ];
    }
}

