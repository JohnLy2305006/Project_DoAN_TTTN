<?php

declare(strict_types=1);

class CurriculumController
{
    public function index(): void
    {
        Auth::requireAuth();
        CurriculumSchema::ensure();

        $search = trim((string) ($_GET['search'] ?? ''));
        $courseId = (string) ($_GET['khoa_hoc_id'] ?? '');
        $fileType = trim((string) ($_GET['loai_file'] ?? ''));

        $where = [
            '(kh.id IS NULL OR kh.deleted_at IS NULL)',
            '(cth.id IS NULL OR cth.deleted_at IS NULL)',
            '(bh.id IS NULL OR bh.deleted_at IS NULL)',
        ];
        $params = [];

        if ($search !== '') {
            $where[] = "(tl.ten_tai_lieu LIKE ? OR COALESCE(bh.tieu_de, '') LIKE ? OR COALESCE(kh.ten_khoa_hoc, '') LIKE ?)";
            $like = "%{$search}%";
            array_push($params, $like, $like, $like);
        }
        if ($courseId === 'chung') {
            $where[] = 'tl.bai_hoc_id IS NULL';
        } elseif ($courseId !== '') {
            $where[] = 'kh.id = ?';
            $params[] = (int) $courseId;
        }
        if ($fileType !== '') {
            if ($fileType === 'image') {
                $where[] = "LOWER(COALESCE(tl.loai_file, '')) IN ('png', 'jpg', 'jpeg')";
            } else {
                $where[] = "LOWER(COALESCE(tl.loai_file, '')) = ?";
                $params[] = strtolower($fileType);
            }
        }

        $whereSql = implode(' AND ', $where);
        $countSql = "SELECT COUNT(*)
                     FROM tai_lieu tl
                     LEFT JOIN bai_hoc bh ON bh.id = tl.bai_hoc_id
                     LEFT JOIN chuong_trinh_hoc cth ON cth.id = bh.chuong_trinh_hoc_id
                     LEFT JOIN khoa_hoc kh ON kh.id = cth.khoa_hoc_id
                     WHERE {$whereSql}";
        $dataSql = "SELECT tl.*, bh.tieu_de AS ten_bai_hoc, cth.ten_chuong, kh.id AS khoa_hoc_id, kh.ma_khoa_hoc, kh.ten_khoa_hoc
                    FROM tai_lieu tl
                    LEFT JOIN bai_hoc bh ON bh.id = tl.bai_hoc_id
                    LEFT JOIN chuong_trinh_hoc cth ON cth.id = bh.chuong_trinh_hoc_id
                    LEFT JOIN khoa_hoc kh ON kh.id = cth.khoa_hoc_id
                    WHERE {$whereSql}
                    ORDER BY tl.id DESC";

        $materials = paginate_query($countSql, $dataSql, $params, 12);
        $courses = Database::fetchAll('SELECT id, ma_khoa_hoc, ten_khoa_hoc FROM khoa_hoc WHERE deleted_at IS NULL ORDER BY ten_khoa_hoc');
        $canManage = Auth::hasRole('admin') || Auth::can('curriculums.manage');
        $canDownload = Auth::hasAnyRole(['admin', 'staff', 'teacher']) || $canManage;

        render('academic/curriculum_index', compact('materials', 'courses', 'search', 'courseId', 'fileType', 'canManage', 'canDownload'));
    }

    public function globalUploadForm(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('curriculums.manage'));
        CurriculumSchema::ensure();

        render('academic/curriculum_global_upload_form');
    }

    public function globalUploadStore(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('curriculums.manage'));
        CurriculumSchema::ensure();

        $ten = trim((string) ($_POST['ten_tai_lieu'] ?? ''));
        $file = $_FILES['tep_tin'] ?? null;

        $errors = [];
        $ext = null;
        $size = null;
        $uploadErr = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (! $file || $uploadErr !== UPLOAD_ERR_OK) {
            if (in_array($uploadErr, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                $errors[] = 'Dung lượng tệp vượt quá giới hạn upload cho phép (' . ini_get('upload_max_filesize') . ').';
            } else {
                $errors[] = 'Vui lòng chọn tệp giáo trình tải lên.';
            }
        } else {
            $maxBytes = (int) app_config('upload.max_bytes', 10485760);
            $origName = (string) ($file['name'] ?? '');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $size = (int) $file['size'];
            if ($ten === '') {
                $ten = trim(pathinfo($origName, PATHINFO_FILENAME));
            }
            if ($ten === '' || mb_strlen($ten) > 200) {
                $errors[] = 'Tên giáo trình không hợp lệ.';
            }
            if ($size > $maxBytes) {
                $errors[] = 'Dung lượng tệp vượt quá giới hạn cho phép.';
            }
            if (! is_safe_upload_ext($ext)) {
                $errors[] = 'Định dạng tệp không hợp lệ hoặc bị hạn chế vì lý do bảo mật.';
            }
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect('/dao-tao/giao-trinh/upload');
        }

        $materialsBase = (string) app_config('upload.materials_dir');
        $chungDir = $materialsBase . DIRECTORY_SEPARATOR . 'chung';
        if (! is_dir($chungDir)) {
            mkdir($chungDir, 0775, true);
        }
        $safeFilename = bin2hex(random_bytes(12)) . ($ext ? '.' . $ext : '');
        $destPath = $chungDir . DIRECTORY_SEPARATOR . $safeFilename;
        if (! move_uploaded_file($file['tmp_name'], $destPath)) {
            with_old_and_errors(['Không thể lưu tệp giáo trình tải lên.']);
            redirect('/dao-tao/giao-trinh/upload');
        }
        $storedRelative = 'materials/chung/' . $safeFilename;

        Database::transaction(function () use ($ten, $storedRelative, $ext, $size): void {
            $now = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO tai_lieu (bai_hoc_id, ten_tai_lieu, loai_nguon, duong_dan_file, url_ngoai, loai_file, kich_thuoc_bytes, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [null, $ten, 'tep_tin', $storedRelative, null, $ext, $size, $now, $now]
            );
            AuditLog::log('day_giao_trinh_chung', 'tai_lieu', $id, null, [
                'ten_tai_lieu' => $ten,
                'loai_file' => $ext,
            ]);
        });

        $actor = Auth::user();
        NotificationService::sendToRoles(
            ['student', 'teacher', 'staff'],
            'Giáo trình mới: ' . $ten,
            'Giáo trình "' . $ten . '" vừa được tải lên thư viện học tập.',
            'giao_trinh',
            '/dao-tao/giao-trinh',
            $actor ? (int) $actor['id'] : null
        );

        redirect('/dao-tao/giao-trinh', ['success' => 'Đã upload giáo trình! Mọi người đều có thể vào xem trực tiếp (bảo mật chống tải & chụp màn hình).']);
    }

    public function storeChapter(string $courseId): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('curriculums.manage'));

        $course = Database::fetchOne('SELECT TOP (1) * FROM khoa_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $courseId]);
        if (! $course) {
            abort_page(404, 'Không tìm thấy khóa học.');
        }

        $ten = trim((string) ($_POST['ten_chuong'] ?? ''));
        $moTa = trim((string) ($_POST['mo_ta'] ?? ''));
        $thuTu = (int) ($_POST['thu_tu'] ?? 1);
        $trangThai = (string) ($_POST['trang_thai_xuat_ban'] ?? 'da_xuat_ban');

        $errors = [];
        if ($ten === '' || mb_strlen($ten) > 200) {
            $errors[] = 'Tên chương học không hợp lệ.';
        }
        if ($thuTu < 1) {
            $errors[] = 'Thứ tự chương phải >= 1.';
        }
        if (! in_array($trangThai, ['nhap', 'da_xuat_ban'], true)) {
            $errors[] = 'Trạng thái xuất bản không hợp lệ.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect_back();
        }

        Database::transaction(function () use ($course, $ten, $moTa, $thuTu, $trangThai): void {
            $now = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO chuong_trinh_hoc (khoa_hoc_id, ten_chuong, mo_ta, thu_tu, trang_thai_xuat_ban, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [(int) $course['id'], $ten, $moTa !== '' ? $moTa : null, $thuTu, $trangThai, $now, $now]
            );
            AuditLog::log('tao_chuong_hoc', 'chuong_trinh_hoc', $id, null, ['ten_chuong' => $ten, 'khoa_hoc_id' => (int) $course['id']]);
        });

        redirect_back(['success' => 'Đã thêm chương học mới.']);
    }

    public function destroyChapter(string $chapterId): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('curriculums.manage'));

        $chapter = Database::fetchOne('SELECT TOP (1) * FROM chuong_trinh_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $chapterId]);
        if (! $chapter) {
            abort_page(404, 'Không tìm thấy chương học.');
        }

        $now = date('Y-m-d H:i:s');
        Database::execute('UPDATE chuong_trinh_hoc SET deleted_at = ?, updated_at = ? WHERE id = ?', [$now, $now, (int) $chapter['id']]);
        AuditLog::log('xoa_chuong_hoc', 'chuong_trinh_hoc', (int) $chapter['id']);

        redirect_back(['success' => 'Đã xóa chương học.']);
    }

    public function storeLesson(string $chapterId): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('curriculums.manage'));

        $chapter = Database::fetchOne('SELECT TOP (1) * FROM chuong_trinh_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $chapterId]);
        if (! $chapter) {
            abort_page(404, 'Không tìm thấy chương học.');
        }

        $tieuDe = trim((string) ($_POST['tieu_de'] ?? ''));
        $noiDung = trim((string) ($_POST['noi_dung'] ?? ''));
        $thuTu = (int) ($_POST['thu_tu'] ?? 1);
        $thoiLuong = (int) ($_POST['thoi_luong_du_kien_phut'] ?? 45);
        $batBuoc = ! empty($_POST['bat_buoc']) ? 1 : 0;
        $trangThai = (string) ($_POST['trang_thai_xuat_ban'] ?? 'da_xuat_ban');

        $errors = [];
        if ($tieuDe === '' || mb_strlen($tieuDe) > 200) {
            $errors[] = 'Tiêu đề bài học không hợp lệ.';
        }
        if ($thuTu < 1) {
            $errors[] = 'Thứ tự bài học phải >= 1.';
        }
        if ($thoiLuong < 5 || $thoiLuong > 600) {
            $errors[] = 'Thời lượng dự kiến phải từ 5 đến 600 phút.';
        }
        if (! in_array($trangThai, ['nhap', 'da_xuat_ban'], true)) {
            $errors[] = 'Trạng thái xuất bản không hợp lệ.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect_back();
        }

        Database::transaction(function () use ($chapter, $tieuDe, $noiDung, $thuTu, $thoiLuong, $batBuoc, $trangThai): void {
            $now = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO bai_hoc (chuong_trinh_hoc_id, tieu_de, noi_dung, thu_tu, thoi_luong_du_kien_phut, bat_buoc, trang_thai_xuat_ban, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [(int) $chapter['id'], $tieuDe, $noiDung !== '' ? $noiDung : null, $thuTu, $thoiLuong, $batBuoc, $trangThai, $now, $now]
            );
            AuditLog::log('tao_bai_hoc', 'bai_hoc', $id, null, ['tieu_de' => $tieuDe]);
        });

        redirect_back(['success' => 'Đã thêm bài học mới.']);
    }

    public function destroyLesson(string $lessonId): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('curriculums.manage'));

        $lesson = Database::fetchOne('SELECT TOP (1) * FROM bai_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $lessonId]);
        if (! $lesson) {
            abort_page(404, 'Không tìm thấy bài học.');
        }

        $now = date('Y-m-d H:i:s');
        Database::execute('UPDATE bai_hoc SET deleted_at = ?, updated_at = ? WHERE id = ?', [$now, $now, (int) $lesson['id']]);
        AuditLog::log('xoa_bai_hoc', 'bai_hoc', (int) $lesson['id']);

        redirect_back(['success' => 'Đã xóa bài học.']);
    }

    public function storeMaterial(string $lessonId): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('curriculums.manage'));

        $lesson = Database::fetchOne('SELECT TOP (1) * FROM bai_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $lessonId]);
        if (! $lesson) {
            abort_page(404, 'Không tìm thấy bài học.');
        }

        $ten = trim((string) ($_POST['ten_tai_lieu'] ?? ''));
        $loaiNguon = (string) ($_POST['loai_nguon'] ?? 'tep_tin');
        $urlNgoai = trim((string) ($_POST['url_ngoai'] ?? ''));
        $file = $_FILES['tep_tin'] ?? null;

        $errors = [];
        if ($ten === '' || mb_strlen($ten) > 200) {
            $errors[] = 'Tên tài liệu không hợp lệ.';
        }
        if (! in_array($loaiNguon, ['tep_tin', 'lien_ket'], true)) {
            $errors[] = 'Loại nguồn tài liệu không hợp lệ.';
        }

        $storedRelative = null;
        $ext = null;
        $size = null;

        if ($loaiNguon === 'lien_ket') {
            if ($urlNgoai === '' || ! filter_var($urlNgoai, FILTER_VALIDATE_URL)) {
                $errors[] = 'Vui lòng nhập URL liên kết hợp lệ.';
            }
        } else {
            if (! $file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $errors[] = 'Vui lòng chọn tệp tin tải lên hợp lệ.';
            } else {
                $maxBytes = (int) app_config('upload.max_bytes', 10485760);
                $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
                $size = (int) $file['size'];
                if ($size > $maxBytes) {
                    $errors[] = 'Dung lượng tệp vượt quá giới hạn cho phép.';
                }
                if (! is_safe_upload_ext($ext)) {
                    $errors[] = 'Định dạng tệp không hợp lệ hoặc bị hạn chế vì lý do bảo mật.';
                }
            }
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect_back();
        }

        if ($loaiNguon === 'tep_tin' && $file) {
            $materialsBase = (string) app_config('upload.materials_dir');
            $lessonDir = $materialsBase . DIRECTORY_SEPARATOR . (int) $lesson['id'];
            if (! is_dir($lessonDir)) {
                mkdir($lessonDir, 0775, true);
            }
            $safeFilename = bin2hex(random_bytes(12)) . ($ext ? '.' . $ext : '');
            $destPath = $lessonDir . DIRECTORY_SEPARATOR . $safeFilename;
            if (! move_uploaded_file($file['tmp_name'], $destPath)) {
                with_old_and_errors(['Không thể lưu tệp tải lên.']);
                redirect_back();
            }
            $storedRelative = 'materials/' . (int) $lesson['id'] . '/' . $safeFilename;
        }

        Database::transaction(function () use ($lesson, $ten, $loaiNguon, $storedRelative, $urlNgoai, $ext, $size): void {
            $now = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO tai_lieu (bai_hoc_id, ten_tai_lieu, loai_nguon, duong_dan_file, url_ngoai, loai_file, kich_thuoc_bytes, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    (int) $lesson['id'],
                    $ten,
                    $loaiNguon,
                    $storedRelative,
                    $loaiNguon === 'lien_ket' ? $urlNgoai : null,
                    $ext,
                    $size,
                    $now,
                    $now,
                ]
            );
            AuditLog::log('them_tai_lieu', 'tai_lieu', $id, null, ['ten_tai_lieu' => $ten]);
        });

        redirect_back(['success' => 'Đã đính kèm tài liệu.']);
    }

    public function destroyMaterial(string $materialId): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('curriculums.manage'));

        $material = Database::fetchOne('SELECT TOP (1) * FROM tai_lieu WHERE id = ?', [(int) $materialId]);
        if (! $material) {
            abort_page(404, 'Không tìm thấy tài liệu.');
        }

        Database::transaction(function () use ($material): void {
            $fullPath = $this->resolveMaterialPath($material['duong_dan_file'] ?? null);
            if ($fullPath && is_file($fullPath)) {
                @unlink($fullPath);
            }
            Database::execute('DELETE FROM tai_lieu WHERE id = ?', [(int) $material['id']]);
            AuditLog::log('xoa_tai_lieu', 'tai_lieu', (int) $material['id']);
        });

        redirect_back(['success' => 'Đã xóa tài liệu.']);
    }

    public function uploadForm(string $courseId): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('curriculums.manage'));

        $course = Database::fetchOne('SELECT TOP (1) * FROM khoa_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $courseId]);
        if (! $course) {
            abort_page(404, 'Không tìm thấy khóa học.');
        }

        $lessons = Database::fetchAll(
            'SELECT bh.id, bh.tieu_de, bh.thu_tu, cth.ten_chuong, cth.thu_tu AS chuong_thu_tu
             FROM bai_hoc bh
             INNER JOIN chuong_trinh_hoc cth ON cth.id = bh.chuong_trinh_hoc_id
             WHERE cth.khoa_hoc_id = ? AND cth.deleted_at IS NULL AND bh.deleted_at IS NULL
             ORDER BY cth.thu_tu ASC, bh.thu_tu ASC, bh.id ASC',
            [(int) $course['id']]
        );

        render('academic/curriculum_upload_form', compact('course', 'lessons'));
    }

    public function uploadStore(string $courseId): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('curriculums.manage'));

        $course = Database::fetchOne('SELECT TOP (1) * FROM khoa_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $courseId]);
        if (! $course) {
            abort_page(404, 'Không tìm thấy khóa học.');
        }

        $this->handleUploadSubmission(
            $course,
            '/dao-tao/khoa-hoc/' . (int) $course['id'] . '/day-giao-trinh',
            '/dao-tao/khoa-hoc/' . (int) $course['id']
        );
    }

    private function handleUploadSubmission(array $course, string $errorRedirect, string $successRedirect): never
    {
        $lessonId = (int) ($_POST['bai_hoc_id'] ?? 0);
        $newLessonTitle = trim((string) ($_POST['ten_bai_hoc_moi'] ?? ''));
        $ten = trim((string) ($_POST['ten_tai_lieu'] ?? ''));
        $file = $_FILES['tep_tin'] ?? null;

        $errors = [];
        if ($ten === '' || mb_strlen($ten) > 200) {
            $errors[] = 'Tên giáo trình không hợp lệ.';
        }

        if ($lessonId > 0) {
            $lesson = Database::fetchOne(
                'SELECT TOP (1) bh.* FROM bai_hoc bh
                 INNER JOIN chuong_trinh_hoc cth ON cth.id = bh.chuong_trinh_hoc_id
                 WHERE bh.id = ? AND cth.khoa_hoc_id = ? AND bh.deleted_at IS NULL AND cth.deleted_at IS NULL',
                [$lessonId, (int) $course['id']]
            );
            if (! $lesson) {
                $errors[] = 'Bài học được chọn không thuộc khóa học này.';
            }
        } elseif ($newLessonTitle === '') {
            $errors[] = 'Vui lòng chọn bài học hoặc nhập tên bài học mới để gắn giáo trình.';
        }

        $ext = null;
        $size = null;
        $uploadErr = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (! $file || $uploadErr !== UPLOAD_ERR_OK) {
            if (in_array($uploadErr, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                $errors[] = 'Dung lượng tệp vượt quá giới hạn upload cho phép (' . ini_get('upload_max_filesize') . ').';
            } else {
                $errors[] = 'Vui lòng chọn tệp giáo trình tải lên.';
            }
        } else {
            $maxBytes = (int) app_config('upload.max_bytes', 10485760);
            $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            $size = (int) $file['size'];
            if ($size > $maxBytes) {
                $errors[] = 'Dung lượng tệp vượt quá giới hạn cho phép.';
            }
            if (! is_safe_upload_ext($ext)) {
                $errors[] = 'Định dạng tệp không hợp lệ hoặc bị hạn chế vì lý do bảo mật.';
            }
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect($errorRedirect);
        }

        $finalLessonId = $lessonId;
        if ($finalLessonId <= 0) {
            $finalLessonId = Database::transaction(function () use ($course, $newLessonTitle): int {
                $now = date('Y-m-d H:i:s');
                $firstChapter = Database::fetchOne(
                    'SELECT TOP (1) id FROM chuong_trinh_hoc WHERE khoa_hoc_id = ? AND deleted_at IS NULL ORDER BY thu_tu ASC, id ASC',
                    [(int) $course['id']]
                );
                $chapterId = $firstChapter
                    ? (int) $firstChapter['id']
                    : Database::insert(
                        'INSERT INTO chuong_trinh_hoc (khoa_hoc_id, ten_chuong, mo_ta, thu_tu, trang_thai_xuat_ban, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [(int) $course['id'], 'Giáo trình chính', 'Chương giáo trình bảo mật', 1, 'da_xuat_ban', $now, $now]
                    );

                $nextOrder = (int) Database::fetchValue(
                    'SELECT COUNT(*) FROM bai_hoc WHERE chuong_trinh_hoc_id = ? AND deleted_at IS NULL',
                    [$chapterId],
                    0
                ) + 1;

                return Database::insert(
                    'INSERT INTO bai_hoc (chuong_trinh_hoc_id, tieu_de, noi_dung, thu_tu, thoi_luong_du_kien_phut, bat_buoc, trang_thai_xuat_ban, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$chapterId, $newLessonTitle, 'Tài liệu giáo trình bảo mật', $nextOrder, 60, 1, 'da_xuat_ban', $now, $now]
                );
            });
        }

        $materialsBase = (string) app_config('upload.materials_dir');
        $lessonDir = $materialsBase . DIRECTORY_SEPARATOR . $finalLessonId;
        if (! is_dir($lessonDir)) {
            mkdir($lessonDir, 0775, true);
        }
        $safeFilename = bin2hex(random_bytes(12)) . ($ext ? '.' . $ext : '');
        $destPath = $lessonDir . DIRECTORY_SEPARATOR . $safeFilename;
        if (! move_uploaded_file($file['tmp_name'], $destPath)) {
            with_old_and_errors(['Không thể lưu tệp giáo trình tải lên.']);
            redirect($errorRedirect);
        }
        $storedRelative = 'materials/' . $finalLessonId . '/' . $safeFilename;

        Database::transaction(function () use ($finalLessonId, $ten, $storedRelative, $ext, $size, $course): void {
            $now = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO tai_lieu (bai_hoc_id, ten_tai_lieu, loai_nguon, duong_dan_file, url_ngoai, loai_file, kich_thuoc_bytes, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$finalLessonId, $ten, 'tep_tin', $storedRelative, null, $ext, $size, $now, $now]
            );
            AuditLog::log('day_giao_trinh', 'tai_lieu', $id, null, [
                'khoa_hoc_id' => (int) $course['id'],
                'bai_hoc_id' => $finalLessonId,
                'ten_tai_lieu' => $ten,
                'loai_file' => $ext,
            ]);
        });

        redirect($successRedirect, ['success' => 'Đã upload file giáo trình lên hệ thống (học viên chỉ xem bảo mật, không thể tải hay chụp màn hình).']);
    }

    public function viewMaterial(string $materialId): void
    {
        $actor = Auth::requireAuth();

        $material = Database::fetchOne(
            'SELECT TOP (1) tl.*, bh.tieu_de AS ten_bai_hoc, cth.ten_chuong, kh.id AS khoa_hoc_id, kh.ten_khoa_hoc
             FROM tai_lieu tl
             LEFT JOIN bai_hoc bh ON bh.id = tl.bai_hoc_id
             LEFT JOIN chuong_trinh_hoc cth ON cth.id = bh.chuong_trinh_hoc_id
             LEFT JOIN khoa_hoc kh ON kh.id = cth.khoa_hoc_id
             WHERE tl.id = ?',
            [(int) $materialId]
        );
        if (! $material) {
            abort_page(404, 'Không tìm thấy giáo trình.');
        }

        $isManager = Auth::hasAnyRole(['admin', 'staff', 'teacher']) || Auth::can('curriculums.manage');
        $isPrivilegedViewer = Auth::hasAnyRole(['admin', 'staff', 'teacher']);
        $ext = strtolower((string) ($material['loai_file'] ?? ''));
        $fullPath = $this->resolveMaterialPath($material['duong_dan_file'] ?? null);

        if ($material['loai_nguon'] === 'tep_tin' && (! $fullPath || ! is_file($fullPath))) {
            abort_page(404, 'Không tìm thấy tệp giáo trình trên máy chủ.');
        }

        $extractedLines = [];
        $pptxSlides = [];
        $streamUrl = null;

        if ($material['loai_nguon'] === 'tep_tin' && $fullPath) {
            if (in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
                $exp = time() + 900;
                $sig = $this->signStreamToken((int) $material['id'], (int) $actor['id'], $exp);
                $streamUrl = url('/dao-tao/tai-lieu/' . $material['id'] . '/stream', ['exp' => $exp, 'sig' => $sig]);
            } elseif ($ext === 'pptx') {
                $pptxSlides = DocumentExtractor::extractPptxSlides($fullPath);
            } elseif ($ext === 'xlsx') {
                $rows = DocumentExtractor::extractXlsxRows($fullPath);
                $extractedLines = array_map(fn ($r) => implode(' | ', $r), $rows);
            } elseif ($ext === 'ods') {
                $rows = DocumentExtractor::extractOdsRows($fullPath);
                $extractedLines = array_map(fn ($r) => implode(' | ', $r), $rows);
            } else {
                $extractedLines = DocumentExtractor::extractTextLines($fullPath, $ext);
            }
        }

        AuditLog::log('xem_giao_trinh_bao_mat', 'tai_lieu', (int) $material['id'], null, [
            'ten_tai_lieu' => $material['ten_tai_lieu'],
            'loai_file' => $ext,
        ]);

        render('academic/curriculum_viewer', compact(
            'material',
            'actor',
            'isManager',
            'isPrivilegedViewer',
            'ext',
            'streamUrl',
            'extractedLines',
            'pptxSlides'
        ));
    }

    public function streamMaterial(string $materialId): void
    {
        $actor = Auth::requireAuth();

        $exp = (int) ($_GET['exp'] ?? 0);
        $sig = (string) ($_GET['sig'] ?? '');
        $expected = $this->signStreamToken((int) $materialId, (int) $actor['id'], $exp);

        if ($exp < time() || $sig === '' || ! hash_equals($expected, $sig)) {
            abort_page(403, 'Phiên xem giáo trình đã hết hạn. Vui lòng tải lại trang.');
        }

        $material = Database::fetchOne('SELECT TOP (1) * FROM tai_lieu WHERE id = ?', [(int) $materialId]);
        if (! $material || $material['loai_nguon'] !== 'tep_tin') {
            abort_page(404, 'Không tìm thấy giáo trình.');
        }

        $ext = strtolower((string) ($material['loai_file'] ?? ''));
        if (! in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            abort_page(403, 'Định dạng này không hỗ trợ stream trực tiếp.');
        }

        $fullPath = $this->resolveMaterialPath($material['duong_dan_file'] ?? null);
        if (! $fullPath || ! is_file($fullPath)) {
            abort_page(404, 'Không tìm thấy tệp giáo trình.');
        }

        $mimeMap = [
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        ];
        $mime = $mimeMap[$ext] ?? (mime_content_type($fullPath) ?: 'application/octet-stream');

        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline');
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        readfile($fullPath);
        exit;
    }

    public function logSecurityAlert(string $materialId): void
    {
        Auth::requireAuth();

        $reason = trim((string) ($_POST['reason'] ?? 'screenshot_attempt'));
        AuditLog::log('canh_bao_chup_giao_trinh', 'tai_lieu', (int) $materialId, null, [
            'reason' => mb_substr($reason, 0, 120),
        ]);

        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => true]);
        exit;
    }

    public function downloadMaterial(string $materialId): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('curriculums.view');

        if (! (Auth::hasAnyRole(['admin', 'staff', 'teacher']) || Auth::can('curriculums.manage'))) {
            abort_page(403, 'Học viên không được phép tải về giáo trình. Vui lòng xem trực tiếp trong trình xem bảo mật.');
        }

        $material = Database::fetchOne('SELECT TOP (1) * FROM tai_lieu WHERE id = ?', [(int) $materialId]);
        if (! $material) {
            abort_page(404, 'Không tìm thấy tài liệu.');
        }

        if ($material['loai_nguon'] === 'lien_ket' && ! empty($material['url_ngoai'])) {
            header('Location: ' . $material['url_ngoai']);
            exit;
        }

        $fullPath = $this->resolveMaterialPath($material['duong_dan_file'] ?? null);
        if (! $fullPath || ! is_file($fullPath)) {
            abort_page(404, 'Không tìm thấy tệp tài liệu.');
        }

        $filename = $material['ten_tai_lieu'] . (! empty($material['loai_file']) ? '.' . $material['loai_file'] : '');
        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';

        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    private function resolveMaterialPath(?string $relative): ?string
    {
        if (! $relative) {
            return null;
        }

        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $relative), '/');
        $candidates = [
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean),
        ];
        foreach (app_config('upload.legacy_storage_dirs', []) as $legacyDir) {
            $candidates[] = $legacyDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
        }

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function signStreamToken(int $materialId, int $userId, int $exp): string
    {
        $secret = csrf_token() . '|' . session_id();

        return hash_hmac('sha256', "{$materialId}|{$userId}|{$exp}", $secret);
    }
}

