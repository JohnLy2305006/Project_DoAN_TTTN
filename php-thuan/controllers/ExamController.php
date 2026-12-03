<?php

declare(strict_types=1);

class ExamController
{
    public function index(): void
    {
        $actor = Auth::requireAuth();
        Auth::authorize(Auth::can('exams.view') || Auth::can('exams.take') || Auth::can('exams.manage') || Auth::hasRole('admin'));
        ExamSchema::ensure();

        $search = trim((string) ($_GET['search'] ?? ''));
        $courseId = (string) ($_GET['khoa_hoc_id'] ?? '');
        $status = (string) ($_GET['trang_thai'] ?? '');

        $isManager = Auth::hasRole('admin') || Auth::can('exams.manage');
        $student = (! $isManager && Auth::hasRole('student')) ? Auth::studentProfile() : null;

        $where = ['d.deleted_at IS NULL'];
        $params = [];

        if (! $isManager) {
            if ($student) {
                $where[] = "((d.tao_cho_user_id IS NULL AND d.trang_thai = 'da_xuat_ban' AND (d.lop_hoc_id IS NULL OR EXISTS (SELECT 1 FROM lop_hoc_vien lhv WHERE lhv.lop_hoc_id = d.lop_hoc_id AND lhv.hoc_vien_id = ? AND lhv.trang_thai IN ('dang_hoc', 'hoan_thanh')))) OR d.tao_cho_user_id = ?)";
                $params[] = (int) $student['id'];
                $params[] = (int) $actor['id'];
            } else {
                $where[] = "((d.tao_cho_user_id IS NULL AND d.trang_thai = 'da_xuat_ban') OR d.tao_cho_user_id = ?)";
                $params[] = (int) $actor['id'];
            }
        } else {
            $where[] = '(d.tao_cho_user_id IS NULL OR d.tao_cho_user_id = ?)';
            $params[] = (int) $actor['id'];
        }

        if ($search !== '') {
            $where[] = '(d.tieu_de LIKE ? OR d.ma_de LIKE ?)';
            $like = "%{$search}%";
            $params[] = $like;
            $params[] = $like;
        }
        if ($courseId !== '') {
            $where[] = 'd.khoa_hoc_id = ?';
            $params[] = (int) $courseId;
        }
        if ($status !== '' && $isManager) {
            $where[] = 'd.trang_thai = ?';
            $params[] = $status;
        }

        $whereSql = implode(' AND ', $where);
        $countSql = "SELECT COUNT(*) FROM de_kiem_tra d WHERE {$whereSql}";
        $dataSql = "SELECT d.*, kh.ten_khoa_hoc, lh.ten_lop, u.name AS nguoi_tao_ten,
                           COALESCE(chc.cnt, 0) AS so_cau_hoi,
                           COALESCE(blc.cnt, 0) AS so_luot_lam
                    FROM de_kiem_tra d
                    LEFT JOIN khoa_hoc kh ON kh.id = d.khoa_hoc_id
                    LEFT JOIN lop_hoc lh ON lh.id = d.lop_hoc_id
                    LEFT JOIN users u ON u.id = d.nguoi_tao_id
                    LEFT JOIN (
                        SELECT de_kiem_tra_id, COUNT(*) AS cnt
                        FROM cau_hoi_kiem_tra
                        GROUP BY de_kiem_tra_id
                    ) chc ON chc.de_kiem_tra_id = d.id
                    LEFT JOIN (
                        SELECT de_kiem_tra_id, COUNT(*) AS cnt
                        FROM bai_lam_kiem_tra
                        GROUP BY de_kiem_tra_id
                    ) blc ON blc.de_kiem_tra_id = d.id
                    WHERE {$whereSql}
                    ORDER BY d.id DESC";

        $exams = paginate_query($countSql, $dataSql, $params, 12);
        $courses = [];
        $sourceFiles = Database::fetchAll(
            'SELECT f.id, f.ten_file, f.loai_file, f.so_cau_hoi, f.created_at, u.name AS nguoi_tao_ten
             FROM kho_file_de f
             LEFT JOIN users u ON u.id = f.nguoi_tao_id
             WHERE f.deleted_at IS NULL
             ORDER BY f.id DESC'
        );

        render('academic/exams_index', compact('exams', 'courses', 'search', 'courseId', 'status', 'isManager', 'sourceFiles'));
    }

    public function uploadFileForm(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('exams.manage'));
        ExamSchema::ensure();

        render('academic/exams_upload_file_form');
    }

    public function uploadFileStore(): void
    {
        $actor = Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('exams.manage'));
        ExamSchema::ensure();

        $tenFile = trim((string) ($_POST['ten_file'] ?? ''));
        $file = $_FILES['file_de'] ?? null;

        $errors = [];
        $ext = '';
        $origName = '';
        $parsedQuestions = [];
        $uploadErr = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if (! $file || $uploadErr !== UPLOAD_ERR_OK) {
            if (in_array($uploadErr, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                $errors[] = 'Dung lượng tệp vượt quá giới hạn upload cho phép (' . ini_get('upload_max_filesize') . ').';
            } else {
                $errors[] = 'Vui lòng chọn tệp chứa câu hỏi để upload.';
            }
        } else {
            $origName = (string) ($file['name'] ?? '');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (! is_safe_upload_ext($ext)) {
                $errors[] = 'Định dạng tệp không hợp lệ hoặc bị hạn chế vì lý do bảo mật.';
            } elseif ((int) $file['size'] > (int) app_config('upload.max_bytes', 10485760)) {
                $errors[] = 'Dung lượng tệp vượt quá giới hạn cho phép.';
            } else {
                $parsedQuestions = ExamFileParser::parse((string) $file['tmp_name'], $ext);
                if (empty($parsedQuestions)) {
                    $errors[] = $ext === 'pdf'
                        ? 'Không trích xuất được câu hỏi từ file PDF này (lưu ý: PDF dạng ảnh scan chưa có chữ chọn được hoặc chưa đúng cấu trúc Câu 1: / A. B. C. D.).'
                        : 'Không trích xuất được câu hỏi nào từ file. Vui lòng kiểm tra lại cấu trúc câu hỏi hoặc tải file mẫu.';
                }
            }
        }

        if ($tenFile === '' && $origName !== '') {
            $tenFile = $origName;
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect('/dao-tao/de-kiem-tra/upload-file');
        }

        $examsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'exams';
        if (! is_dir($examsDir)) {
            mkdir($examsDir, 0775, true);
        }
        $safeFile = bin2hex(random_bytes(10)) . '.' . $ext;
        $destPath = $examsDir . DIRECTORY_SEPARATOR . $safeFile;
        if (! move_uploaded_file($file['tmp_name'], $destPath)) {
            with_old_and_errors(['Không thể lưu file câu hỏi tải lên.']);
            redirect('/dao-tao/de-kiem-tra/upload-file');
        }
        $storedRelative = 'exams/' . $safeFile;

        $countQ = count($parsedQuestions);
        Database::transaction(function () use ($tenFile, $storedRelative, $ext, $countQ, $parsedQuestions, $actor): void {
            $now = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO kho_file_de (ten_file, duong_dan_file, loai_file, so_cau_hoi, cau_hoi_json, nguoi_tao_id, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    mb_substr($tenFile, 0, 255),
                    $storedRelative,
                    $ext,
                    $countQ,
                    json_encode($parsedQuestions, JSON_UNESCAPED_UNICODE),
                    (int) $actor['id'],
                    $now,
                    $now,
                ]
            );
            AuditLog::log('upload_file_ngan_hang_de', 'kho_file_de', $id, null, [
                'ten_file' => $tenFile,
                'so_cau_hoi' => $countQ,
            ]);
        });

        redirect('/dao-tao/de-kiem-tra', [
            'success' => "Đã upload file '{$tenFile}' ({$countQ} câu hỏi). Bây giờ bạn có thể bấm Tạo đề ngẫu nhiên 40 câu (30 phút).",
        ]);
    }

    public function destroySourceFile(string $fileId): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('exams.manage'));
        ExamSchema::ensure();

        $file = Database::fetchOne('SELECT TOP (1) * FROM kho_file_de WHERE id = ? AND deleted_at IS NULL', [(int) $fileId]);
        if (! $file) {
            abort_page(404, 'Không tìm thấy file nguồn.');
        }

        $now = date('Y-m-d H:i:s');
        Database::execute('UPDATE kho_file_de SET deleted_at = ?, updated_at = ? WHERE id = ?', [$now, $now, (int) $file['id']]);
        AuditLog::log('xoa_file_ngan_hang_de', 'kho_file_de', (int) $file['id'], ['ten_file' => $file['ten_file']]);

        redirect('/dao-tao/de-kiem-tra', ['success' => 'Đã xóa file câu hỏi khỏi kho nguồn.']);
    }

    public function createFromFile(): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('exams.manage'));
        ExamSchema::ensure();

        $sourceFiles = Database::fetchAll(
            'SELECT id, ten_file, loai_file, so_cau_hoi, created_at
             FROM kho_file_de
             WHERE deleted_at IS NULL
             ORDER BY id DESC'
        );
        $selectedFileId = (int) ($_GET['file_id'] ?? ($sourceFiles[0]['id'] ?? 0));
        $courses = Database::fetchAll('SELECT id, ma_khoa_hoc, ten_khoa_hoc FROM khoa_hoc WHERE deleted_at IS NULL ORDER BY ten_khoa_hoc');
        $classes = Database::fetchAll('SELECT id, ma_lop, ten_lop, khoa_hoc_id FROM lop_hoc WHERE deleted_at IS NULL ORDER BY id DESC');
        $countAll = (int) Database::fetchValue('SELECT COUNT(*) FROM de_kiem_tra', [], 0);
        $nextCode = 'DE-' . str_pad((string) ($countAll + 1), 3, '0', STR_PAD_LEFT);

        render('academic/exams_import_form', compact('courses', 'classes', 'nextCode', 'sourceFiles', 'selectedFileId'));
    }

    public function storeFromFile(): void
    {
        $actor = Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('exams.manage'));
        ExamSchema::ensure();

        $fileId = (int) ($_POST['file_id'] ?? 0);
        $questionCount = (int) ($_POST['so_cau_ngau_nhien'] ?? 40);
        $maDe = trim((string) ($_POST['ma_de'] ?? ''));
        $tieuDe = trim((string) ($_POST['tieu_de'] ?? ''));
        $courseId = (int) ($_POST['khoa_hoc_id'] ?? 0);
        $classId = (int) ($_POST['lop_hoc_id'] ?? 0);
        $duration = (int) ($_POST['thoi_gian_lam_phut'] ?? 30);
        $status = (string) ($_POST['trang_thai'] ?? 'da_xuat_ban');
        $moTa = trim((string) ($_POST['mo_ta'] ?? ''));

        $errors = [];
        $sourceFile = $fileId > 0
            ? Database::fetchOne('SELECT TOP (1) * FROM kho_file_de WHERE id = ? AND deleted_at IS NULL', [$fileId])
            : null;

        if (! $sourceFile) {
            $errors[] = 'Vui lòng chọn file câu hỏi đã upload (nếu chưa có, hãy upload file lên trước).';
        }
        if ($maDe === '' || mb_strlen($maDe) > 50) {
            $errors[] = 'Mã đề kiểm tra không hợp lệ.';
        } elseif (! Validator::validateUnique('de_kiem_tra', 'ma_de', $maDe, null, false)) {
            $errors[] = 'Mã đề kiểm tra đã tồn tại.';
        }
        if ($tieuDe === '' || mb_strlen($tieuDe) > 255) {
            $errors[] = 'Tiêu đề đề kiểm tra không hợp lệ.';
        }
        if ($questionCount < 1 || $questionCount > 200) {
            $errors[] = 'Số câu hỏi ngẫu nhiên phải từ 1 đến 200.';
        }
        if ($courseId > 0 && ! Validator::exists('khoa_hoc', $courseId, true)) {
            $errors[] = 'Khóa học không hợp lệ.';
        }
        if ($classId > 0 && ! Validator::exists('lop_hoc', $classId, true)) {
            $errors[] = 'Lớp học không hợp lệ.';
        }
        if ($duration < 1 || $duration > 300) {
            $errors[] = 'Thời gian làm bài phải từ 1 đến 300 phút.';
        }
        if (! in_array($status, ['nhap', 'da_xuat_ban', 'da_dong'], true)) {
            $errors[] = 'Trạng thái không hợp lệ.';
        }

        $pool = [];
        if ($sourceFile) {
            $pool = json_decode((string) $sourceFile['cau_hoi_json'], true) ?: [];
            if (empty($pool)) {
                $errors[] = 'File nguồn được chọn không có câu hỏi hợp lệ.';
            }
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect('/dao-tao/de-kiem-tra/tao-tu-file' . ($fileId > 0 ? ('?file_id=' . $fileId) : ''));
        }

        $result = $this->createRandomExamFromSource(
            $sourceFile,
            $maDe,
            $tieuDe,
            $questionCount,
            $duration,
            $courseId > 0 ? $courseId : null,
            $classId > 0 ? $classId : null,
            $status,
            (int) $actor['id'],
            null,
            $moTa !== '' ? $moTa : null
        );
        $examId = $result['exam_id'];
        $pickedCount = $result['picked_count'];

        AuditLog::log('tao_de_ngau_nhien_tu_file', 'de_kiem_tra', $examId, null, [
            'ma_de' => $maDe,
            'tieu_de' => $tieuDe,
            'so_cau_hoi' => $pickedCount,
            'thoi_gian_lam_phut' => $duration,
            'file' => $sourceFile['ten_file'],
        ]);

        if ($status === 'da_xuat_ban') {
            NotificationService::sendToRoles(
                ['student'],
                "Đề kiểm tra mới: {$maDe}",
                "{$tieuDe} ({$pickedCount} câu · 10 điểm · {$duration} phút) đã được mở.",
                'kiem_tra',
                '/dao-tao/de-kiem-tra/' . $examId . '/lam-bai',
                (int) $actor['id']
            );
        }

        redirect('/dao-tao/de-kiem-tra/' . $examId, [
            'success' => "Đã tạo ngẫu nhiên {$pickedCount} câu từ file '{$sourceFile['ten_file']}' (thang điểm 10, thời gian: {$duration} phút).",
        ]);
    }

    public function studentGeneratePractice(): void
    {
        $actor = Auth::requireAuth();
        Auth::authorize(Auth::can('exams.take') || Auth::can('exams.view') || Auth::can('exams.manage') || Auth::hasRole('admin'));
        ExamSchema::ensure();

        $fileId = (int) ($_POST['file_id'] ?? 0);
        $sourceFile = $fileId > 0
            ? Database::fetchOne('SELECT TOP (1) * FROM kho_file_de WHERE id = ? AND deleted_at IS NULL', [$fileId])
            : null;

        if (! $sourceFile) {
            redirect('/dao-tao/de-kiem-tra', ['errors' => ['Không tìm thấy file câu hỏi nguồn để tạo đề ôn.']]);
        }

        $pool = json_decode((string) $sourceFile['cau_hoi_json'], true) ?: [];
        if (empty($pool)) {
            redirect('/dao-tao/de-kiem-tra', ['errors' => ['File nguồn này chưa có câu hỏi hợp lệ.']]);
        }

        $baseTitle = trim((string) pathinfo((string) $sourceFile['ten_file'], PATHINFO_FILENAME));
        $maDe = 'ON-' . date('His') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $tieuDe = 'Đề ôn tập: ' . ($baseTitle !== '' ? $baseTitle : $sourceFile['ten_file']);
        $duration = 30;

        $result = $this->createRandomExamFromSource(
            $sourceFile,
            $maDe,
            mb_substr($tieuDe, 0, 255),
            40,
            $duration,
            null,
            null,
            'da_xuat_ban',
            (int) $actor['id'],
            (int) $actor['id'],
            'Đề ôn tập tạo ngẫu nhiên tự động 40 câu (30 phút).'
        );

        AuditLog::log('hoc_vien_tu_tao_de_on', 'de_kiem_tra', $result['exam_id'], null, [
            'ma_de' => $maDe,
            'so_cau_hoi' => $result['picked_count'],
            'file' => $sourceFile['ten_file'],
        ]);

        redirect('/dao-tao/de-kiem-tra/' . $result['exam_id'] . '/lam-bai', [
            'success' => "Đã tự động tạo đề ôn ngẫu nhiên {$result['picked_count']} câu ({$duration} phút) từ file '{$sourceFile['ten_file']}'.",
        ]);
    }

    private function createRandomExamFromSource(
        array $sourceFile,
        string $maDe,
        string $tieuDe,
        int $questionCount,
        int $duration,
        ?int $courseId,
        ?int $classId,
        string $status,
        int $creatorId,
        ?int $ownerUserId,
        ?string $moTa
    ): array {
        $pool = json_decode((string) $sourceFile['cau_hoi_json'], true) ?: [];
        shuffle($pool);
        $selectedQuestions = array_slice($pool, 0, min($questionCount, count($pool)));

        // Quy đổi điểm từng câu để tổng điểm toàn đề luôn bằng 10.00 điểm (VD: 40 câu -> 0.25đ/câu)
        $pickedTotal = count($selectedQuestions);
        $totalScore = 10.0;
        if ($pickedTotal > 0) {
            $baseScore = round(10.0 / $pickedTotal, 2);
            foreach ($selectedQuestions as $idx => &$sq) {
                if ($idx < $pickedTotal - 1) {
                    $sq['diem'] = $baseScore;
                } else {
                    $sq['diem'] = max(0.01, round(10.0 - $baseScore * ($pickedTotal - 1), 2));
                }
            }
            unset($sq);
        }

        $origName = (string) $sourceFile['ten_file'];
        $storedRelative = (string) $sourceFile['duong_dan_file'];

        $examId = Database::transaction(function () use (
            $maDe,
            $tieuDe,
            $courseId,
            $classId,
            $duration,
            $totalScore,
            $origName,
            $storedRelative,
            $status,
            $creatorId,
            $ownerUserId,
            $moTa,
            $selectedQuestions
        ): int {
            $now = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO de_kiem_tra (ma_de, tieu_de, khoa_hoc_id, lop_hoc_id, thoi_gian_lam_phut, diem_toi_da, nguon_file_ten, nguon_file_duong_dan, trang_thai, nguoi_tao_id, tao_cho_user_id, mo_ta, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $maDe,
                    $tieuDe,
                    $courseId,
                    $classId,
                    $duration,
                    $totalScore > 0 ? $totalScore : 10.0,
                    $origName,
                    $storedRelative,
                    $status,
                    $creatorId,
                    $ownerUserId,
                    $moTa,
                    $now,
                    $now,
                ]
            );

            $order = 1;
            foreach (array_chunk($selectedQuestions, 50) as $chunk) {
                $placeholders = implode(', ', array_fill(0, count($chunk), '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'));
                $qParams = [];
                foreach ($chunk as $q) {
                    $optsJson = ! empty($q['phuong_an']) ? json_encode($q['phuong_an'], JSON_UNESCAPED_UNICODE) : null;
                    array_push(
                        $qParams,
                        $id,
                        $order++,
                        $q['loai_cau_hoi'] ?? 'trac_nghiem',
                        $q['noi_dung'],
                        $optsJson,
                        $q['dap_an_dung'] ?? null,
                        $q['giai_thich'] ?? null,
                        (float) ($q['diem'] ?? 1.0),
                        $now,
                        $now
                    );
                }
                Database::execute(
                    "INSERT INTO cau_hoi_kiem_tra (de_kiem_tra_id, thu_tu, loai_cau_hoi, noi_dung, phuong_an_json, dap_an_dung, giai_thich, diem, created_at, updated_at)
                     VALUES {$placeholders}",
                    $qParams
                );
            }

            return $id;
        });

        return [
            'exam_id' => $examId,
            'picked_count' => count($selectedQuestions),
        ];
    }

    public function show(string $id): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('exams.view');
        ExamSchema::ensure();

        $isManager = Auth::hasRole('admin') || Auth::can('exams.manage');
        if (! $isManager) {
            redirect('/dao-tao/de-kiem-tra/' . (int) $id . '/lam-bai');
        }

        $exam = Database::fetchOne(
            'SELECT TOP (1) d.*, kh.ten_khoa_hoc, lh.ten_lop, u.name AS nguoi_tao_ten
             FROM de_kiem_tra d
             LEFT JOIN khoa_hoc kh ON kh.id = d.khoa_hoc_id
             LEFT JOIN lop_hoc lh ON lh.id = d.lop_hoc_id
             LEFT JOIN users u ON u.id = d.nguoi_tao_id
             WHERE d.id = ? AND d.deleted_at IS NULL',
            [(int) $id]
        );
        if (! $exam) {
            abort_page(404, 'Không tìm thấy đề kiểm tra.');
        }

        $questions = Database::fetchAll(
            'SELECT * FROM cau_hoi_kiem_tra WHERE de_kiem_tra_id = ? ORDER BY thu_tu ASC, id ASC',
            [(int) $exam['id']]
        );
        foreach ($questions as &$q) {
            $q['phuong_an'] = ! empty($q['phuong_an_json']) ? (json_decode((string) $q['phuong_an_json'], true) ?: []) : [];
        }
        unset($q);

        $submissions = Database::fetchAll(
            'SELECT bl.*, hv.ma_hoc_vien, hv.ho_ten
             FROM bai_lam_kiem_tra bl
             INNER JOIN hoc_vien hv ON hv.id = bl.hoc_vien_id
             WHERE bl.de_kiem_tra_id = ?
             ORDER BY bl.nop_luc DESC, bl.id DESC',
            [(int) $exam['id']]
        );

        render('academic/exams_show', compact('exam', 'questions', 'submissions'));
    }

    public function edit(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('exams.manage'));
        ExamSchema::ensure();

        $exam = Database::fetchOne('SELECT TOP (1) * FROM de_kiem_tra WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $exam) {
            abort_page(404, 'Không tìm thấy đề kiểm tra.');
        }

        $courses = Database::fetchAll('SELECT id, ma_khoa_hoc, ten_khoa_hoc FROM khoa_hoc WHERE deleted_at IS NULL ORDER BY ten_khoa_hoc');
        $classes = Database::fetchAll('SELECT id, ma_lop, ten_lop FROM lop_hoc WHERE deleted_at IS NULL ORDER BY id DESC');

        render('academic/exams_form', compact('exam', 'courses', 'classes'));
    }

    public function update(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('exams.manage'));
        ExamSchema::ensure();

        $exam = Database::fetchOne('SELECT TOP (1) * FROM de_kiem_tra WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $exam) {
            abort_page(404, 'Không tìm thấy đề kiểm tra.');
        }

        $maDe = trim((string) ($_POST['ma_de'] ?? ''));
        $tieuDe = trim((string) ($_POST['tieu_de'] ?? ''));
        $courseId = (int) ($_POST['khoa_hoc_id'] ?? 0);
        $classId = (int) ($_POST['lop_hoc_id'] ?? 0);
        $duration = (int) ($_POST['thoi_gian_lam_phut'] ?? 30);
        $status = (string) ($_POST['trang_thai'] ?? 'nhap');
        $moTa = trim((string) ($_POST['mo_ta'] ?? ''));

        $errors = [];
        if ($maDe === '' || mb_strlen($maDe) > 50) {
            $errors[] = 'Mã đề không hợp lệ.';
        } elseif (! Validator::validateUnique('de_kiem_tra', 'ma_de', $maDe, (int) $exam['id'], false)) {
            $errors[] = 'Mã đề đã tồn tại.';
        }
        if ($tieuDe === '' || mb_strlen($tieuDe) > 255) {
            $errors[] = 'Tiêu đề đề kiểm tra không hợp lệ.';
        }
        if ($duration < 1 || $duration > 300) {
            $errors[] = 'Thời gian làm bài phải từ 1 đến 300 phút.';
        }
        if (! in_array($status, ['nhap', 'da_xuat_ban', 'da_dong'], true)) {
            $errors[] = 'Trạng thái không hợp lệ.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect('/dao-tao/de-kiem-tra/' . $exam['id'] . '/edit');
        }

        Database::execute(
            'UPDATE de_kiem_tra SET ma_de = ?, tieu_de = ?, khoa_hoc_id = ?, lop_hoc_id = ?, thoi_gian_lam_phut = ?, trang_thai = ?, mo_ta = ?, updated_at = ? WHERE id = ?',
            [
                $maDe,
                $tieuDe,
                $courseId > 0 ? $courseId : null,
                $classId > 0 ? $classId : null,
                $duration,
                $status,
                $moTa !== '' ? $moTa : null,
                date('Y-m-d H:i:s'),
                (int) $exam['id'],
            ]
        );
        AuditLog::log('cap_nhat_de_kiem_tra', 'de_kiem_tra', (int) $exam['id'], $exam, ['tieu_de' => $tieuDe, 'trang_thai' => $status]);

        redirect('/dao-tao/de-kiem-tra/' . $exam['id'], ['success' => 'Đã cập nhật thông tin đề kiểm tra.']);
    }

    public function destroy(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('exams.manage'));
        ExamSchema::ensure();

        $exam = Database::fetchOne('SELECT TOP (1) * FROM de_kiem_tra WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $exam) {
            abort_page(404, 'Không tìm thấy đề kiểm tra.');
        }

        $now = date('Y-m-d H:i:s');
        Database::execute('UPDATE de_kiem_tra SET deleted_at = ?, updated_at = ? WHERE id = ?', [$now, $now, (int) $exam['id']]);
        AuditLog::log('xoa_de_kiem_tra', 'de_kiem_tra', (int) $exam['id'], $exam);

        redirect('/dao-tao/de-kiem-tra', ['success' => 'Đã xóa đề kiểm tra.']);
    }

    public function storeQuestion(string $id): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('exams.manage'));
        ExamSchema::ensure();

        $exam = Database::fetchOne('SELECT TOP (1) * FROM de_kiem_tra WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $exam) {
            abort_page(404, 'Không tìm thấy đề kiểm tra.');
        }

        $noiDung = trim((string) ($_POST['noi_dung'] ?? ''));
        $optA = trim((string) ($_POST['opt_a'] ?? ''));
        $optB = trim((string) ($_POST['opt_b'] ?? ''));
        $optC = trim((string) ($_POST['opt_c'] ?? ''));
        $optD = trim((string) ($_POST['opt_d'] ?? ''));
        $dapAn = strtoupper(trim((string) ($_POST['dap_an_dung'] ?? 'A')));
        $giaiThich = trim((string) ($_POST['giai_thich'] ?? ''));
        $diem = max(0.25, (float) ($_POST['diem'] ?? 1));

        $options = array_filter(['A' => $optA, 'B' => $optB, 'C' => $optC, 'D' => $optD], fn ($v) => $v !== '');
        if ($noiDung === '' || count($options) < 2) {
            with_old_and_errors(['Vui lòng nhập nội dung câu hỏi và ít nhất 2 phương án trả lời.']);
            redirect_back();
        }
        if (! array_key_exists($dapAn, $options)) {
            $dapAn = (string) array_key_first($options);
        }

        Database::transaction(function () use ($exam, $noiDung, $options, $dapAn, $giaiThich, $diem): void {
            $now = date('Y-m-d H:i:s');
            $nextOrder = (int) Database::fetchValue('SELECT COUNT(*) FROM cau_hoi_kiem_tra WHERE de_kiem_tra_id = ?', [(int) $exam['id']], 0) + 1;
            Database::insert(
                'INSERT INTO cau_hoi_kiem_tra (de_kiem_tra_id, thu_tu, loai_cau_hoi, noi_dung, phuong_an_json, dap_an_dung, giai_thich, diem, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    (int) $exam['id'],
                    $nextOrder,
                    'trac_nghiem',
                    $noiDung,
                    json_encode($options, JSON_UNESCAPED_UNICODE),
                    $dapAn,
                    $giaiThich !== '' ? $giaiThich : null,
                    $diem,
                    $now,
                    $now,
                ]
            );
            $this->recalculateTotalScore((int) $exam['id']);
        });

        redirect_back(['success' => 'Đã thêm câu hỏi vào đề kiểm tra.']);
    }

    public function destroyQuestion(string $id, string $questionId): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('exams.manage'));
        ExamSchema::ensure();

        Database::transaction(function () use ($id, $questionId): void {
            Database::execute('DELETE FROM cau_hoi_kiem_tra WHERE id = ? AND de_kiem_tra_id = ?', [(int) $questionId, (int) $id]);
            $this->recalculateTotalScore((int) $id);
        });

        redirect_back(['success' => 'Đã xóa câu hỏi.']);
    }

    public function take(string $id): void
    {
        $actor = Auth::requireAuth();
        Auth::authorize(Auth::can('exams.take') || Auth::can('exams.view') || Auth::can('exams.manage') || Auth::hasRole('admin'));
        ExamSchema::ensure();

        $exam = Database::fetchOne(
            'SELECT TOP (1) d.*, kh.ten_khoa_hoc, lh.ten_lop
             FROM de_kiem_tra d
             LEFT JOIN khoa_hoc kh ON kh.id = d.khoa_hoc_id
             LEFT JOIN lop_hoc lh ON lh.id = d.lop_hoc_id
             WHERE d.id = ? AND d.deleted_at IS NULL',
            [(int) $id]
        );
        if (! $exam) {
            abort_page(404, 'Không tìm thấy đề kiểm tra.');
        }

        $isManager = Auth::hasRole('admin') || Auth::can('exams.manage');
        if (! $isManager) {
            if (! empty($exam['tao_cho_user_id']) && (int) $exam['tao_cho_user_id'] !== (int) $actor['id']) {
                abort_page(403, 'Bạn không có quyền truy cập đề ôn tập này.');
            }
            if ($exam['trang_thai'] !== 'da_xuat_ban') {
                abort_page(403, 'Đề kiểm tra này chưa được mở hoặc đã đóng.');
            }
        }

        $questions = Database::fetchAll(
            'SELECT * FROM cau_hoi_kiem_tra WHERE de_kiem_tra_id = ? ORDER BY thu_tu ASC, id ASC',
            [(int) $exam['id']]
        );
        foreach ($questions as &$q) {
            $q['phuong_an'] = ! empty($q['phuong_an_json']) ? (json_decode((string) $q['phuong_an_json'], true) ?: []) : [];
        }
        unset($q);

        $latestSubmission = null;
        $student = Auth::studentProfile();
        if ($student) {
            $latestSubmission = Database::fetchOne(
                'SELECT TOP (1) * FROM bai_lam_kiem_tra WHERE de_kiem_tra_id = ? AND hoc_vien_id = ? ORDER BY id DESC',
                [(int) $exam['id'], (int) $student['id']]
            );
        }

        render('academic/exams_take', compact('exam', 'questions', 'latestSubmission', 'isManager'));
    }

    public function submit(string $id): void
    {
        $actor = Auth::requireAuth();
        Auth::authorize(Auth::can('exams.take') || Auth::can('exams.view') || Auth::can('exams.manage') || Auth::hasRole('admin'));
        ExamSchema::ensure();

        $exam = Database::fetchOne('SELECT TOP (1) * FROM de_kiem_tra WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $exam) {
            abort_page(404, 'Không tìm thấy đề kiểm tra.');
        }
        $isManager = Auth::hasRole('admin') || Auth::can('exams.manage');
        if (! $isManager && ! empty($exam['tao_cho_user_id']) && (int) $exam['tao_cho_user_id'] !== (int) $actor['id']) {
            abort_page(403, 'Bạn không có quyền nộp bài cho đề ôn tập này.');
        }

        $questions = Database::fetchAll(
            'SELECT * FROM cau_hoi_kiem_tra WHERE de_kiem_tra_id = ? ORDER BY thu_tu ASC, id ASC',
            [(int) $exam['id']]
        );

        $answers = $_POST['answers'] ?? [];
        if (! is_array($answers)) {
            $answers = [];
        }

        $nowTs = time();
        $startedTs = (int) ($_POST['started_at'] ?? $nowTs);
        if ($startedTs <= 0 || $startedTs > $nowTs || ($nowTs - $startedTs) > 86400) {
            $startedTs = $nowTs;
        }
        $elapsedSeconds = max(0, $nowTs - $startedTs);
        $elapsedMins = intdiv($elapsedSeconds, 60);
        $elapsedSecs = $elapsedSeconds % 60;
        $elapsedLabel = $elapsedMins . ' phút' . ($elapsedSecs > 0 ? ' ' . $elapsedSecs . ' giây' : '');

        $earned = 0.0;
        $correctCount = 0;
        $details = [];

        foreach ($questions as $q) {
            $qid = (string) $q['id'];
            $chosen = strtoupper(trim((string) ($answers[$qid] ?? '')));
            $expected = strtoupper(trim((string) ($q['dap_an_dung'] ?? '')));
            $isCorrect = $expected !== '' && $chosen === $expected;
            if ($isCorrect) {
                $earned += (float) $q['diem'];
                $correctCount++;
            }
            $details[$qid] = [
                'chosen' => $chosen,
                'correct' => $expected,
                'is_correct' => $isCorrect,
            ];
        }
        $earned = round($earned, 2);

        $student = Auth::studentProfile();
        if ($student) {
            $now = date('Y-m-d H:i:s', $nowTs);
            $startedAtSql = date('Y-m-d H:i:s', $startedTs);
            Database::insert(
                'INSERT INTO bai_lam_kiem_tra (de_kiem_tra_id, hoc_vien_id, tong_diem, so_cau_dung, tong_so_cau, bat_dau_luc, nop_luc, trang_thai, chi_tiet_tra_loi_json, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    (int) $exam['id'],
                    (int) $student['id'],
                    $earned,
                    $correctCount,
                    count($questions),
                    $startedAtSql,
                    $now,
                    'da_cham',
                    json_encode($details, JSON_UNESCAPED_UNICODE),
                    $now,
                    $now,
                ]
            );
            AuditLog::log('nop_bai_kiem_tra', 'de_kiem_tra', (int) $exam['id'], null, [
                'hoc_vien_id' => (int) $student['id'],
                'tong_diem' => $earned,
                'so_cau_dung' => $correctCount,
                'elapsed_seconds' => $elapsedSeconds,
            ]);
            NotificationService::sendToRoles(
                ['admin', 'staff', 'teacher'],
                'Học viên vừa nộp bài: ' . $exam['ma_de'],
                ($student['ho_ten'] ?? $actor['name']) . " đạt {$earned}/{$exam['diem_toi_da']} điểm ({$correctCount}/" . count($questions) . " câu · {$elapsedLabel}).",
                'kiem_tra',
                '/dao-tao/de-kiem-tra/' . (int) $exam['id'],
                (int) $actor['id']
            );
        }

        $_SESSION['_flash']['exam_submission_result'] = [
            'tong_diem' => $earned,
            'so_cau_dung' => $correctCount,
            'tong_so_cau' => count($questions),
            'elapsed_seconds' => $elapsedSeconds,
            'elapsed_label' => $elapsedLabel,
            'details' => $details,
        ];

        redirect('/dao-tao/de-kiem-tra/' . (int) $exam['id'] . '/lam-bai', [
            'success' => "Đã nộp bài! Kết quả: {$correctCount}/" . count($questions) . " câu đúng ({$earned} điểm · Thời gian làm: {$elapsedLabel}).",
        ]);
    }

    public function downloadTemplate(string $format): void
    {
        Auth::requireAuth();
        Auth::authorize(Auth::hasRole('admin') || Auth::can('exams.manage'));

        if ($format === 'csv') {
            $csv = "\xEF\xBB\xBF"
                . "Nội dung câu hỏi,Đáp án A,Đáp án B,Đáp án C,Đáp án D,Đáp án đúng,Giải thích,Điểm\n"
                . "\"Phím tắt nào dùng để sao chép văn bản trên Windows?\",Ctrl + X,Ctrl + C,Ctrl + V,Ctrl + Z,B,\"Ctrl + C là lệnh Copy\",1\n"
                . "\"Trong Excel, hàm nào dùng để tính tổng các ô?\",AVERAGE,COUNT,SUM,MAX,C,\"Hàm SUM dùng để tính tổng\",1\n";

            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="mau_de_kiem_tra.csv"');
            echo $csv;
            exit;
        }

        $txt = "Câu 1: Phím tắt nào dùng để sao chép văn bản trên Windows? (1 điểm)\n"
            . "A. Ctrl + X\n"
            . "*B. Ctrl + C\n"
            . "C. Ctrl + V\n"
            . "D. Ctrl + Z\n"
            . "Giải thích: Ctrl + C là lệnh Copy.\n\n"
            . "Câu 2: Trong Excel, hàm nào dùng để tính tổng một vùng dữ liệu?\n"
            . "A. AVERAGE\n"
            . "B. COUNT\n"
            . "C. SUM\n"
            . "D. MAX\n"
            . "Đáp án: C\n"
            . "Giải thích: Hàm SUM cộng toàn bộ giá trị số trong vùng.\n";

        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="mau_de_kiem_tra.txt"');
        echo $txt;
        exit;
    }

    private function recalculateTotalScore(int $examId): void
    {
        $total = (float) Database::fetchValue(
            'SELECT COALESCE(SUM(diem), 0) FROM cau_hoi_kiem_tra WHERE de_kiem_tra_id = ?',
            [$examId],
            0
        );
        Database::execute(
            'UPDATE de_kiem_tra SET diem_toi_da = ?, updated_at = ? WHERE id = ?',
            [$total > 0 ? $total : 10.0, date('Y-m-d H:i:s'), $examId]
        );
    }
}

