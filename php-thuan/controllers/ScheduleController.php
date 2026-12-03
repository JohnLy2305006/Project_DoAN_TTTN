<?php

declare(strict_types=1);

class ScheduleController
{
    public function index(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('schedules.view');

        $viewMode = in_array($_GET['view'] ?? '', ['list', 'month'], true) ? (string) $_GET['view'] : 'month';
        $dateParam = trim((string) ($_GET['date'] ?? ''));
        try {
            $refDate = $dateParam !== '' ? new DateTimeImmutable($dateParam) : new DateTimeImmutable('today');
        } catch (Throwable) {
            $refDate = new DateTimeImmutable('today');
        }

        $firstDay = $refDate->modify('first day of this month');
        $lastDay = $refDate->modify('last day of this month');
        $rangeStart = $firstDay->modify('monday this week');
        $rangeEnd = $lastDay->modify('sunday this week');

        $where = ['1=1'];
        $params = [];

        if (Auth::hasRole('teacher') && ! Auth::hasAnyRole(['admin', 'staff'])) {
            $teacher = Auth::teacherProfile();
            $where[] = 'l.giang_vien_id = ?';
            $params[] = $teacher ? (int) $teacher['id'] : 0;
        } elseif (Auth::hasRole('student') && ! Auth::hasAnyRole(['admin', 'staff'])) {
            $student = Auth::studentProfile();
            $studentId = $student ? (int) $student['id'] : 0;
            $where[] = "l.lop_hoc_id IN (SELECT lop_hoc_id FROM lop_hoc_vien WHERE hoc_vien_id = ? AND trang_thai = 'dang_hoc')";
            $params[] = $studentId;
        }

        $classId = (string) ($_GET['lop_hoc_id'] ?? '');
        $roomId = (string) ($_GET['phong_hoc_id'] ?? '');
        $teacherId = (string) ($_GET['giang_vien_id'] ?? '');

        if ($classId !== '') {
            $where[] = 'l.lop_hoc_id = ?';
            $params[] = (int) $classId;
        }
        if ($roomId !== '') {
            $where[] = 'l.phong_hoc_id = ?';
            $params[] = (int) $roomId;
        }
        if ($teacherId !== '') {
            $where[] = 'l.giang_vien_id = ?';
            $params[] = (int) $teacherId;
        }
        if ($viewMode !== 'list') {
            $where[] = 'l.ngay_hoc BETWEEN ? AND ?';
            $params[] = $rangeStart->format('Y-m-d');
            $params[] = $rangeEnd->format('Y-m-d');
        }

        $whereSql = implode(' AND ', $where);
        $schedules = Database::fetchAll(
            "SELECT l.*, lh.ma_lop, lh.ten_lop, kh.ten_khoa_hoc, gv.ho_ten AS ten_giang_vien, ph.ten_phong
             FROM lich_hoc l
             LEFT JOIN lop_hoc lh ON lh.id = l.lop_hoc_id
             LEFT JOIN khoa_hoc kh ON kh.id = lh.khoa_hoc_id
             LEFT JOIN giang_vien gv ON gv.id = l.giang_vien_id
             LEFT JOIN phong_hoc ph ON ph.id = l.phong_hoc_id
             WHERE {$whereSql}
             ORDER BY l.ngay_hoc ASC, l.gio_bat_dau ASC",
            $params
        );

        $groupedByDate = [];
        foreach ($schedules as $item) {
            $groupedByDate[$item['ngay_hoc']][] = $item;
        }

        $classes = Database::fetchAll('SELECT * FROM lop_hoc WHERE deleted_at IS NULL ORDER BY ten_lop');
        $teachers = Database::fetchAll("SELECT * FROM giang_vien WHERE deleted_at IS NULL AND trang_thai = 'dang_cong_tac' ORDER BY ho_ten");
        $rooms = Database::fetchAll("SELECT * FROM phong_hoc WHERE deleted_at IS NULL AND trang_thai = 'san_sang' ORDER BY ten_phong");

        render('academic/schedules_index', compact(
            'schedules',
            'groupedByDate',
            'viewMode',
            'refDate',
            'rangeStart',
            'rangeEnd',
            'classes',
            'teachers',
            'rooms',
            'classId',
            'roomId',
            'teacherId'
        ));
    }

    public function create(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('schedules.manage');

        $classes = Database::fetchAll("SELECT * FROM lop_hoc WHERE deleted_at IS NULL AND trang_thai IN ('du_kien', 'dang_mo', 'dang_hoc') ORDER BY ten_lop");
        $teachers = Database::fetchAll("SELECT * FROM giang_vien WHERE deleted_at IS NULL AND trang_thai = 'dang_cong_tac' ORDER BY ho_ten");
        $rooms = Database::fetchAll("SELECT * FROM phong_hoc WHERE deleted_at IS NULL AND trang_thai = 'san_sang' ORDER BY ten_phong");

        $schedule = [
            'lop_hoc_id' => $_GET['lop_hoc_id'] ?? '',
            'ngay_hoc' => date('Y-m-d'),
            'gio_bat_dau' => '18:30',
            'gio_ket_thuc' => '20:30',
            'trang_thai' => 'du_kien',
        ];

        render('academic/schedules_form', ['schedule' => $schedule, 'classes' => $classes, 'teachers' => $teachers, 'rooms' => $rooms, 'isEdit' => false]);
    }

    public function store(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('schedules.manage');

        $data = $this->validateInput();
        if ($data === null) {
            redirect('/dao-tao/lich-hoc/create');
        }

        try {
            Database::transaction(function () use ($data): void {
                $this->validateConflicts($data);

                $now = date('Y-m-d H:i:s');
                $scheduleId = Database::insert(
                    'INSERT INTO lich_hoc (lop_hoc_id, giang_vien_id, phong_hoc_id, ngay_hoc, gio_bat_dau, gio_ket_thuc, trang_thai, ghi_chu, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $data['lop_hoc_id'],
                        $data['giang_vien_id'],
                        $data['phong_hoc_id'],
                        $data['ngay_hoc'],
                        $data['gio_bat_dau'],
                        $data['gio_ket_thuc'],
                        $data['trang_thai'],
                        $data['ghi_chu'],
                        $now,
                        $now,
                    ]
                );

                Database::insert(
                    'INSERT INTO buoi_hoc (lop_hoc_id, lich_hoc_id, giang_vien_id, phong_hoc_id, ngay_hoc, gio_bat_dau, gio_ket_thuc, chu_de, trang_thai, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $data['lop_hoc_id'],
                        $scheduleId,
                        $data['giang_vien_id'],
                        $data['phong_hoc_id'],
                        $data['ngay_hoc'],
                        $data['gio_bat_dau'],
                        $data['gio_ket_thuc'],
                        $data['ghi_chu'],
                        $data['trang_thai'] === 'huy' ? 'da_huy' : 'chua_mo',
                        $now,
                        $now,
                    ]
                );

                AuditLog::log('tao_lich_hoc', 'lich_hoc', $scheduleId, null, array_merge(['id' => $scheduleId], $data));
            });
        } catch (RuntimeException $e) {
            with_old_and_errors([$e->getMessage()]);
            redirect('/dao-tao/lich-hoc/create');
        }

        $recipientIds = [];
        $teacherUser = Database::fetchOne('SELECT user_id FROM giang_vien WHERE id = ?', [$data['giang_vien_id']]);
        if (! empty($teacherUser['user_id'])) {
            $recipientIds[] = (int) $teacherUser['user_id'];
        }
        $studentUsers = Database::fetchAll(
            "SELECT hv.user_id FROM lop_hoc_vien lhv INNER JOIN hoc_vien hv ON hv.id = lhv.hoc_vien_id WHERE lhv.lop_hoc_id = ? AND lhv.trang_thai = N'dang_hoc' AND hv.user_id IS NOT NULL",
            [$data['lop_hoc_id']]
        );
        foreach ($studentUsers as $su) {
            $recipientIds[] = (int) $su['user_id'];
        }
        if (! empty($recipientIds)) {
            $actor = Auth::user();
            NotificationService::sendToUsers(
                $recipientIds,
                'Lịch học mới ngày ' . format_date($data['ngay_hoc']),
                'Giờ học ' . substr($data['gio_bat_dau'], 0, 5) . '–' . substr($data['gio_ket_thuc'], 0, 5) . ' vừa được xếp lịch.',
                'lich_hoc',
                '/dao-tao/lich-hoc',
                $actor ? (int) $actor['id'] : null
            );
        }

        redirect('/dao-tao/lich-hoc', ['success' => 'Đã xếp lịch học thành công.']);
    }

    public function edit(string $id): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('schedules.manage');

        $schedule = Database::fetchOne('SELECT TOP (1) * FROM lich_hoc WHERE id = ?', [(int) $id]);
        if (! $schedule) {
            abort_page(404, 'Không tìm thấy lịch học.');
        }

        $classes = Database::fetchAll('SELECT * FROM lop_hoc WHERE deleted_at IS NULL ORDER BY ten_lop');
        $teachers = Database::fetchAll('SELECT * FROM giang_vien WHERE deleted_at IS NULL ORDER BY ho_ten');
        $rooms = Database::fetchAll('SELECT * FROM phong_hoc WHERE deleted_at IS NULL ORDER BY ten_phong');

        render('academic/schedules_form', ['schedule' => $schedule, 'classes' => $classes, 'teachers' => $teachers, 'rooms' => $rooms, 'isEdit' => true]);
    }

    public function update(string $id): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('schedules.manage');

        $schedule = Database::fetchOne('SELECT TOP (1) * FROM lich_hoc WHERE id = ?', [(int) $id]);
        if (! $schedule) {
            abort_page(404, 'Không tìm thấy lịch học.');
        }

        $data = $this->validateInput();
        if ($data === null) {
            redirect('/dao-tao/lich-hoc/' . $schedule['id'] . '/edit');
        }

        try {
            Database::transaction(function () use ($schedule, $data): void {
                $this->validateConflicts($data, (int) $schedule['id']);

                $now = date('Y-m-d H:i:s');
                Database::execute(
                    'UPDATE lich_hoc SET lop_hoc_id = ?, giang_vien_id = ?, phong_hoc_id = ?, ngay_hoc = ?, gio_bat_dau = ?, gio_ket_thuc = ?, trang_thai = ?, ghi_chu = ?, updated_at = ? WHERE id = ?',
                    [
                        $data['lop_hoc_id'],
                        $data['giang_vien_id'],
                        $data['phong_hoc_id'],
                        $data['ngay_hoc'],
                        $data['gio_bat_dau'],
                        $data['gio_ket_thuc'],
                        $data['trang_thai'],
                        $data['ghi_chu'],
                        $now,
                        (int) $schedule['id'],
                    ]
                );

                $buoi = Database::fetchOne('SELECT TOP (1) * FROM buoi_hoc WHERE lich_hoc_id = ?', [(int) $schedule['id']]);
                if ($buoi) {
                    Database::execute(
                        'UPDATE buoi_hoc SET giang_vien_id = ?, phong_hoc_id = ?, ngay_hoc = ?, gio_bat_dau = ?, gio_ket_thuc = ?, chu_de = ?, trang_thai = ?, updated_at = ? WHERE id = ?',
                        [
                            $data['giang_vien_id'],
                            $data['phong_hoc_id'],
                            $data['ngay_hoc'],
                            $data['gio_bat_dau'],
                            $data['gio_ket_thuc'],
                            $data['ghi_chu'],
                            $data['trang_thai'] === 'huy' ? 'da_huy' : $buoi['trang_thai'],
                            $now,
                            (int) $buoi['id'],
                        ]
                    );
                }

                $fresh = Database::fetchOne('SELECT * FROM lich_hoc WHERE id = ?', [(int) $schedule['id']]);
                AuditLog::log('cap_nhat_lich_hoc', 'lich_hoc', (int) $schedule['id'], $schedule, $fresh);
            });
        } catch (RuntimeException $e) {
            with_old_and_errors([$e->getMessage()]);
            redirect('/dao-tao/lich-hoc/' . $schedule['id'] . '/edit');
        }

        redirect('/dao-tao/lich-hoc', ['success' => 'Đã cập nhật lịch học.']);
    }

    public function destroy(string $id): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('schedules.manage');

        $schedule = Database::fetchOne('SELECT TOP (1) * FROM lich_hoc WHERE id = ?', [(int) $id]);
        if (! $schedule) {
            abort_page(404, 'Không tìm thấy lịch học.');
        }

        $buoi = Database::fetchOne('SELECT TOP (1) id FROM buoi_hoc WHERE lich_hoc_id = ?', [(int) $schedule['id']]);
        if ($buoi) {
            $hasAttendance = (int) Database::fetchValue('SELECT COUNT(*) FROM diem_danh WHERE buoi_hoc_id = ?', [(int) $buoi['id']], 0) > 0;
            if ($hasAttendance) {
                redirect('/dao-tao/lich-hoc', ['errors' => ['Không thể xóa lịch học đã có dữ liệu điểm danh. Hãy chuyển trạng thái sang Hủy.']]);
            }
        }

        Database::transaction(function () use ($schedule, $buoi): void {
            if ($buoi) {
                Database::execute('DELETE FROM buoi_hoc WHERE id = ?', [(int) $buoi['id']]);
            }
            Database::execute('DELETE FROM lich_hoc WHERE id = ?', [(int) $schedule['id']]);
            AuditLog::log('xoa_lich_hoc', 'lich_hoc', (int) $schedule['id'], $schedule);
        });

        redirect('/dao-tao/lich-hoc', ['success' => 'Đã xóa lịch học.']);
    }

    private function validateInput(): ?array
    {
        $classId = (int) ($_POST['lop_hoc_id'] ?? 0);
        $teacherId = (int) ($_POST['giang_vien_id'] ?? 0);
        $roomId = (int) ($_POST['phong_hoc_id'] ?? 0);
        $ngay = trim((string) ($_POST['ngay_hoc'] ?? ''));
        $batDau = substr(trim((string) ($_POST['gio_bat_dau'] ?? '')), 0, 5);
        $ketThuc = substr(trim((string) ($_POST['gio_ket_thuc'] ?? '')), 0, 5);
        $trangThai = (string) ($_POST['trang_thai'] ?? 'du_kien');
        $ghiChu = trim((string) ($_POST['ghi_chu'] ?? ''));

        $errors = [];
        if (! Validator::exists('lop_hoc', $classId, true)) {
            $errors[] = 'Lớp học không hợp lệ.';
        }
        if (! Validator::exists('giang_vien', $teacherId, true)) {
            $errors[] = 'Giảng viên không hợp lệ.';
        }
        if (! Validator::exists('phong_hoc', $roomId, true)) {
            $errors[] = 'Phòng học không hợp lệ.';
        }
        if (! Validator::isValidDate($ngay)) {
            $errors[] = 'Ngày học không hợp lệ.';
        }
        if (! Validator::isValidTime($batDau) || ! Validator::isValidTime($ketThuc)) {
            $errors[] = 'Giờ bắt đầu / kết thúc phải đúng định dạng HH:MM.';
        } elseif ($ketThuc <= $batDau) {
            $errors[] = 'Giờ kết thúc phải lớn hơn giờ bắt đầu.';
        }
        if (! in_array($trangThai, ['du_kien', 'da_dien_ra', 'doi_lich', 'huy'], true)) {
            $errors[] = 'Trạng thái lịch học không hợp lệ.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            return null;
        }

        return [
            'lop_hoc_id' => $classId,
            'giang_vien_id' => $teacherId,
            'phong_hoc_id' => $roomId,
            'ngay_hoc' => $ngay,
            'gio_bat_dau' => $batDau . ':00',
            'gio_ket_thuc' => $ketThuc . ':00',
            'trang_thai' => $trangThai,
            'ghi_chu' => $ghiChu !== '' ? $ghiChu : null,
        ];
    }

    private function validateConflicts(array $data, ?int $ignoreId = null): void
    {
        $class = Database::fetchOne('SELECT * FROM lop_hoc WHERE id = ? AND deleted_at IS NULL', [$data['lop_hoc_id']]);
        $room = Database::fetchOne('SELECT * FROM phong_hoc WHERE id = ? AND deleted_at IS NULL', [$data['phong_hoc_id']]);

        if (! $class || ! $room) {
            throw new RuntimeException('Lớp học hoặc phòng học không tồn tại.');
        }

        if ($room['trang_thai'] !== 'san_sang') {
            throw new RuntimeException("Phòng học {$room['ten_phong']} hiện không ở trạng thái sẵn sàng.");
        }

        if ((int) $class['si_so_toi_da'] > (int) $room['suc_chua']) {
            throw new RuntimeException("Sức chứa phòng {$room['ten_phong']} ({$room['suc_chua']}) nhỏ hơn sĩ số tối đa của lớp ({$class['si_so_toi_da']}).");
        }

        if ($data['trang_thai'] === 'huy') {
            return;
        }

        $ignoreSql = $ignoreId !== null ? ' AND l.id != ?' : '';
        $baseParams = [$room['id'], $data['ngay_hoc'], $data['gio_ket_thuc'], $data['gio_bat_dau']];
        if ($ignoreId !== null) {
            $baseParams[] = $ignoreId;
        }

        $roomConflict = Database::fetchOne(
            "SELECT TOP (1) l.*, lh.ten_lop
             FROM lich_hoc l WITH (UPDLOCK, ROWLOCK)
             LEFT JOIN lop_hoc lh ON lh.id = l.lop_hoc_id
             WHERE l.phong_hoc_id = ? AND l.ngay_hoc = ? AND l.trang_thai != 'huy'
               AND l.gio_bat_dau < ? AND l.gio_ket_thuc > ? {$ignoreSql}",
            $baseParams
        );

        if ($roomConflict) {
            $s = substr((string) $roomConflict['gio_bat_dau'], 0, 5);
            $e = substr((string) $roomConflict['gio_ket_thuc'], 0, 5);
            throw new RuntimeException("Trùng lịch phòng học {$room['ten_phong']} với lớp {$roomConflict['ten_lop']} ({$s} - {$e}).");
        }

        $teacherParams = [$data['giang_vien_id'], $data['ngay_hoc'], $data['gio_ket_thuc'], $data['gio_bat_dau']];
        if ($ignoreId !== null) {
            $teacherParams[] = $ignoreId;
        }

        $teacherConflict = Database::fetchOne(
            "SELECT TOP (1) l.*, lh.ten_lop, gv.ho_ten
             FROM lich_hoc l WITH (UPDLOCK, ROWLOCK)
             LEFT JOIN lop_hoc lh ON lh.id = l.lop_hoc_id
             LEFT JOIN giang_vien gv ON gv.id = l.giang_vien_id
             WHERE l.giang_vien_id = ? AND l.ngay_hoc = ? AND l.trang_thai != 'huy'
               AND l.gio_bat_dau < ? AND l.gio_ket_thuc > ? {$ignoreSql}",
            $teacherParams
        );

        if ($teacherConflict) {
            $s = substr((string) $teacherConflict['gio_bat_dau'], 0, 5);
            $e = substr((string) $teacherConflict['gio_ket_thuc'], 0, 5);
            throw new RuntimeException("Giảng viên {$teacherConflict['ho_ten']} bị trùng lịch với lớp {$teacherConflict['ten_lop']} ({$s} - {$e}).");
        }
    }
}

