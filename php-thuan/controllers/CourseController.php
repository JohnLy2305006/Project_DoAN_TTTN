<?php

declare(strict_types=1);

class CourseController
{
    public function index(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasAnyRole(['admin', 'staff', 'teacher', 'student']) || Auth::can('courses.view'));

        $search = trim((string) ($_GET['search'] ?? ''));
        $categoryId = (string) ($_GET['loai_khoa_hoc_id'] ?? '');
        $status = (string) ($_GET['trang_thai'] ?? '');

        $where = ['kh.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $where[] = '(kh.ten_khoa_hoc LIKE ? OR kh.ma_khoa_hoc LIKE ?)';
            $like = "%{$search}%";
            $params[] = $like;
            $params[] = $like;
        }
        if ($categoryId !== '') {
            $where[] = 'kh.loai_khoa_hoc_id = ?';
            $params[] = (int) $categoryId;
        }
        if ($status !== '') {
            $where[] = 'kh.trang_thai = ?';
            $params[] = $status;
        }

        $whereSql = implode(' AND ', $where);
        $countSql = "SELECT COUNT(*) FROM khoa_hoc kh WHERE {$whereSql}";
        $dataSql = "SELECT kh.*, lkh.ten_loai, COALESCE(lhc.cnt, 0) AS lop_hocs_count
                    FROM khoa_hoc kh
                    LEFT JOIN loai_khoa_hoc lkh ON lkh.id = kh.loai_khoa_hoc_id
                    LEFT JOIN (
                        SELECT khoa_hoc_id, COUNT(*) AS cnt
                        FROM lop_hoc
                        WHERE deleted_at IS NULL
                        GROUP BY khoa_hoc_id
                    ) lhc ON lhc.khoa_hoc_id = kh.id
                    WHERE {$whereSql}
                    ORDER BY kh.id DESC";

        $courses = paginate_query($countSql, $dataSql, $params, 12);
        $categories = Database::fetchAll("SELECT * FROM loai_khoa_hoc WHERE trang_thai = 'hoat_dong' ORDER BY thu_tu ASC");

        render('academic/courses_index', compact('courses', 'categories', 'search', 'categoryId', 'status'));
    }

    public function create(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('courses.manage'));

        $categories = Database::fetchAll("SELECT * FROM loai_khoa_hoc WHERE trang_thai = 'hoat_dong' ORDER BY thu_tu ASC");
        $course = [
            'trinh_do' => 'co_ban',
            'si_so_toi_da_mac_dinh' => 20,
            'diem_dat_toi_thieu' => '5.00',
            'cho_phep_dang_ky' => 1,
            'trang_thai' => 'dang_mo',
            'thoi_luong_gio' => 48,
            'so_buoi_hoc' => 24,
        ];

        render('academic/courses_form', ['course' => $course, 'categories' => $categories, 'isEdit' => false]);
    }

    public function store(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('courses.manage'));

        $data = $this->validateInput();
        if ($data === null) {
            redirect('/dao-tao/khoa-hoc/create');
        }

        $courseId = Database::transaction(function () use ($data): int {
            $now = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO khoa_hoc (ma_khoa_hoc, ten_khoa_hoc, loai_khoa_hoc_id, mo_ta, hoc_phi, thoi_luong_gio, so_buoi_hoc, trinh_do, si_so_toi_da_mac_dinh, diem_dat_toi_thieu, cho_phep_dang_ky, trang_thai, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $data['ma_khoa_hoc'],
                    $data['ten_khoa_hoc'],
                    $data['loai_khoa_hoc_id'],
                    $data['mo_ta'],
                    $data['hoc_phi'],
                    $data['thoi_luong_gio'],
                    $data['so_buoi_hoc'],
                    $data['trinh_do'],
                    $data['si_so_toi_da_mac_dinh'],
                    $data['diem_dat_toi_thieu'],
                    $data['cho_phep_dang_ky'],
                    $data['trang_thai'],
                    $now,
                    $now,
                ]
            );

            $defaults = [
                ['chuyen_can', 'Chuyên cần', 10, 0, 1, 1],
                ['bai_tap', 'Bài tập thực hành', 30, 1, 1, 2],
                ['thi_cuoi_khoa', 'Thi cuối khóa', 60, 1, 1, 3],
            ];
            $tpValuesSql = implode(', ', array_fill(0, count($defaults), '(?, ?, ?, ?, ?, ?, ?, ?, ?)'));
            $tpParams = [];
            foreach ($defaults as $tp) {
                array_push($tpParams, $id, $tp[0], $tp[1], $tp[2], $tp[3], $tp[4], $tp[5], $now, $now);
            }
            Database::execute(
                "INSERT INTO thanh_phan_diem (khoa_hoc_id, ma_thanh_phan, ten_thanh_phan, ty_trong, bat_buoc, ap_dung, thu_tu, created_at, updated_at)
                 VALUES {$tpValuesSql}",
                $tpParams
            );

            AuditLog::log('tao_khoa_hoc', 'khoa_hoc', $id, null, array_merge(['id' => $id], $data));

            return $id;
        });

        redirect('/dao-tao/khoa-hoc/' . $courseId, ['success' => 'Đã tạo khóa học mới.']);
    }

    public function show(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasAnyRole(['admin', 'staff', 'teacher', 'student']) || Auth::can('courses.view'));

        $course = Database::fetchOne(
            'SELECT TOP (1) kh.*, lkh.ten_loai FROM khoa_hoc kh LEFT JOIN loai_khoa_hoc lkh ON lkh.id = kh.loai_khoa_hoc_id WHERE kh.id = ? AND kh.deleted_at IS NULL',
            [(int) $id]
        );
        if (! $course) {
            abort_page(404, 'Không tìm thấy khóa học.');
        }

        $chapters = Database::fetchAll(
            'SELECT * FROM chuong_trinh_hoc WHERE khoa_hoc_id = ? AND deleted_at IS NULL ORDER BY thu_tu ASC, id ASC',
            [(int) $course['id']]
        );
        if (! empty($chapters)) {
            $chapterIds = array_map(fn ($ch) => (int) $ch['id'], $chapters);
            $chPlaceholders = implode(',', array_fill(0, count($chapterIds), '?'));
            $allLessons = Database::fetchAll(
                "SELECT * FROM bai_hoc WHERE chuong_trinh_hoc_id IN ({$chPlaceholders}) AND deleted_at IS NULL ORDER BY thu_tu ASC, id ASC",
                $chapterIds
            );

            $materialsByLesson = [];
            if (! empty($allLessons)) {
                $lessonIds = array_map(fn ($ls) => (int) $ls['id'], $allLessons);
                $lsPlaceholders = implode(',', array_fill(0, count($lessonIds), '?'));
                $allMaterials = Database::fetchAll(
                    "SELECT * FROM tai_lieu WHERE bai_hoc_id IN ({$lsPlaceholders}) ORDER BY id ASC",
                    $lessonIds
                );
                foreach ($allMaterials as $mat) {
                    $materialsByLesson[(int) $mat['bai_hoc_id']][] = $mat;
                }
            }

            $lessonsByChapter = [];
            foreach ($allLessons as $ls) {
                $ls['tai_lieus'] = $materialsByLesson[(int) $ls['id']] ?? [];
                $lessonsByChapter[(int) $ls['chuong_trinh_hoc_id']][] = $ls;
            }

            foreach ($chapters as &$chapter) {
                $chapter['bai_hocs'] = $lessonsByChapter[(int) $chapter['id']] ?? [];
            }
            unset($chapter);
        }

        $gradeComponents = Database::fetchAll(
            'SELECT * FROM thanh_phan_diem WHERE khoa_hoc_id = ? ORDER BY thu_tu ASC',
            [(int) $course['id']]
        );

        render('academic/courses_show', compact('course', 'chapters', 'gradeComponents'));
    }

    public function edit(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('courses.manage'));

        $course = Database::fetchOne('SELECT TOP (1) * FROM khoa_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $course) {
            abort_page(404, 'Không tìm thấy khóa học.');
        }

        $categories = Database::fetchAll("SELECT * FROM loai_khoa_hoc WHERE trang_thai = 'hoat_dong' ORDER BY thu_tu ASC");
        render('academic/courses_form', ['course' => $course, 'categories' => $categories, 'isEdit' => true]);
    }

    public function update(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('courses.manage'));

        $course = Database::fetchOne('SELECT TOP (1) * FROM khoa_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $course) {
            abort_page(404, 'Không tìm thấy khóa học.');
        }

        $data = $this->validateInput((int) $course['id']);
        if ($data === null) {
            redirect('/dao-tao/khoa-hoc/' . $course['id'] . '/edit');
        }

        Database::transaction(function () use ($course, $data): void {
            $now = date('Y-m-d H:i:s');
            Database::execute(
                'UPDATE khoa_hoc SET ma_khoa_hoc = ?, ten_khoa_hoc = ?, loai_khoa_hoc_id = ?, mo_ta = ?, hoc_phi = ?, thoi_luong_gio = ?, so_buoi_hoc = ?, trinh_do = ?, si_so_toi_da_mac_dinh = ?, diem_dat_toi_thieu = ?, cho_phep_dang_ky = ?, trang_thai = ?, updated_at = ? WHERE id = ?',
                [
                    $data['ma_khoa_hoc'],
                    $data['ten_khoa_hoc'],
                    $data['loai_khoa_hoc_id'],
                    $data['mo_ta'],
                    $data['hoc_phi'],
                    $data['thoi_luong_gio'],
                    $data['so_buoi_hoc'],
                    $data['trinh_do'],
                    $data['si_so_toi_da_mac_dinh'],
                    $data['diem_dat_toi_thieu'],
                    $data['cho_phep_dang_ky'],
                    $data['trang_thai'],
                    $now,
                    (int) $course['id'],
                ]
            );
            $fresh = Database::fetchOne('SELECT * FROM khoa_hoc WHERE id = ?', [(int) $course['id']]);
            AuditLog::log('cap_nhat_khoa_hoc', 'khoa_hoc', (int) $course['id'], $course, $fresh);
        });

        redirect('/dao-tao/khoa-hoc/' . $course['id'], ['success' => 'Đã cập nhật khóa học.']);
    }

    public function destroy(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('courses.manage'));

        $course = Database::fetchOne('SELECT TOP (1) * FROM khoa_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $course) {
            abort_page(404, 'Không tìm thấy khóa học.');
        }

        $hasClasses = (int) Database::fetchValue('SELECT COUNT(*) FROM lop_hoc WHERE khoa_hoc_id = ? AND deleted_at IS NULL', [(int) $course['id']], 0) > 0;
        $hasEnrollments = (int) Database::fetchValue('SELECT COUNT(*) FROM dang_ky_khoa_hoc WHERE khoa_hoc_id = ? AND deleted_at IS NULL', [(int) $course['id']], 0) > 0;

        if ($hasClasses || $hasEnrollments) {
            redirect('/dao-tao/khoa-hoc', ['errors' => ['Không thể xóa khóa học đã có lớp học hoặc đăng ký khóa học.']]);
        }

        Database::transaction(function () use ($course): void {
            Database::execute('UPDATE khoa_hoc SET deleted_at = ?, updated_at = ? WHERE id = ?', [
                date('Y-m-d H:i:s'),
                date('Y-m-d H:i:s'),
                (int) $course['id'],
            ]);
            AuditLog::log('xoa_khoa_hoc', 'khoa_hoc', (int) $course['id'], $course);
        });

        redirect('/dao-tao/khoa-hoc', ['success' => 'Đã xóa khóa học.']);
    }

    private function validateInput(?int $ignoreId = null): ?array
    {
        $ma = trim((string) ($_POST['ma_khoa_hoc'] ?? ''));
        $ten = trim((string) ($_POST['ten_khoa_hoc'] ?? ''));
        $catId = (int) ($_POST['loai_khoa_hoc_id'] ?? 0);
        $moTa = trim((string) ($_POST['mo_ta'] ?? ''));
        $hocPhi = $_POST['hoc_phi'] ?? '';
        $thoiLuong = (int) ($_POST['thoi_luong_gio'] ?? 0);
        $soBuoi = (int) ($_POST['so_buoi_hoc'] ?? 0);
        $trinhDo = (string) ($_POST['trinh_do'] ?? 'co_ban');
        $siSo = (int) ($_POST['si_so_toi_da_mac_dinh'] ?? 0);
        $diemDat = $_POST['diem_dat_toi_thieu'] ?? '';
        $choPhep = ! empty($_POST['cho_phep_dang_ky']) ? 1 : 0;
        $trangThai = (string) ($_POST['trang_thai'] ?? 'dang_mo');

        $errors = [];
        if ($ma === '' || mb_strlen($ma) > 50) {
            $errors[] = 'Mã khóa học không hợp lệ.';
        } elseif (! Validator::validateUnique('khoa_hoc', 'ma_khoa_hoc', $ma, $ignoreId, false)) {
            $errors[] = 'Mã khóa học đã tồn tại.';
        }
        if ($ten === '' || mb_strlen($ten) > 200) {
            $errors[] = 'Tên khóa học không hợp lệ.';
        }
        if (! Validator::exists('loai_khoa_hoc', $catId, false)) {
            $errors[] = 'Loại khóa học không hợp lệ.';
        }
        if (! is_numeric($hocPhi) || (float) $hocPhi < 0) {
            $errors[] = 'Học phí phải là số >= 0.';
        }
        if ($thoiLuong < 1 || $soBuoi < 1) {
            $errors[] = 'Thời lượng giờ và số buổi học phải >= 1.';
        }
        if (! in_array($trinhDo, ['co_ban', 'trung_cap', 'nang_cao'], true)) {
            $errors[] = 'Trình độ không hợp lệ.';
        }
        if ($siSo < 1 || $siSo > 500) {
            $errors[] = 'Sĩ số mặc định phải từ 1 đến 500.';
        }
        if (! is_numeric($diemDat) || (float) $diemDat < 0 || (float) $diemDat > 10) {
            $errors[] = 'Điểm đạt tối thiểu phải từ 0 đến 10.';
        }
        if (! in_array($trangThai, ['nhap', 'dang_mo', 'tam_dung', 'ngung_mo'], true)) {
            $errors[] = 'Trạng thái không hợp lệ.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            return null;
        }

        return [
            'ma_khoa_hoc' => $ma,
            'ten_khoa_hoc' => $ten,
            'loai_khoa_hoc_id' => $catId,
            'mo_ta' => $moTa !== '' ? $moTa : null,
            'hoc_phi' => (float) $hocPhi,
            'thoi_luong_gio' => $thoiLuong,
            'so_buoi_hoc' => $soBuoi,
            'trinh_do' => $trinhDo,
            'si_so_toi_da_mac_dinh' => $siSo,
            'diem_dat_toi_thieu' => (float) $diemDat,
            'cho_phep_dang_ky' => $choPhep,
            'trang_thai' => $trangThai,
        ];
    }
}

