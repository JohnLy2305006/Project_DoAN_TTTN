<?php

declare(strict_types=1);

class CategoryController
{
    public function index(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('course_categories.view');

        $group = (string) ($_GET['nhom_chinh'] ?? '');
        $where = ['1=1'];
        $params = [];

        if ($group !== '') {
            $where[] = 'lkh.nhom_chinh = ?';
            $params[] = $group;
        }

        $whereSql = implode(' AND ', $where);
        $countSql = "SELECT COUNT(*) FROM loai_khoa_hoc lkh WHERE {$whereSql}";
        $dataSql = "SELECT lkh.*, COALESCE(khc.cnt, 0) AS khoa_hocs_count
                    FROM loai_khoa_hoc lkh
                    LEFT JOIN (
                        SELECT loai_khoa_hoc_id, COUNT(*) AS cnt
                        FROM khoa_hoc
                        WHERE deleted_at IS NULL
                        GROUP BY loai_khoa_hoc_id
                    ) khc ON khc.loai_khoa_hoc_id = lkh.id
                    WHERE {$whereSql}
                    ORDER BY lkh.nhom_chinh ASC, lkh.thu_tu ASC";

        $categories = paginate_query($countSql, $dataSql, $params, 15);

        render('academic/categories_index', compact('categories', 'group'));
    }

    public function create(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('course_categories.manage');

        $category = [
            'thu_tu' => 1,
            'trang_thai' => 'hoat_dong',
            'nhom_chinh' => 'tin_hoc_co_ban',
        ];
        render('academic/categories_form', ['category' => $category, 'isEdit' => false]);
    }

    public function store(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('course_categories.manage');

        $data = $this->validateInput();
        if ($data === null) {
            redirect('/dao-tao/loai-khoa-hoc/create');
        }

        Database::transaction(function () use ($data): void {
            $now = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO loai_khoa_hoc (ma_loai, ten_loai, nhom_chinh, mo_ta, thu_tu, trang_thai, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$data['ma_loai'], $data['ten_loai'], $data['nhom_chinh'], $data['mo_ta'], $data['thu_tu'], $data['trang_thai'], $now, $now]
            );
            AuditLog::log('tao_loai_khoa_hoc', 'loai_khoa_hoc', $id, null, array_merge(['id' => $id], $data));
        });

        redirect('/dao-tao/loai-khoa-hoc', ['success' => 'Đã thêm loại khóa học thành công.']);
    }

    public function edit(string $id): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('course_categories.manage');

        $category = Database::fetchOne('SELECT TOP (1) * FROM loai_khoa_hoc WHERE id = ?', [(int) $id]);
        if (! $category) {
            abort_page(404, 'Không tìm thấy loại khóa học.');
        }

        render('academic/categories_form', ['category' => $category, 'isEdit' => true]);
    }

    public function update(string $id): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('course_categories.manage');

        $category = Database::fetchOne('SELECT TOP (1) * FROM loai_khoa_hoc WHERE id = ?', [(int) $id]);
        if (! $category) {
            abort_page(404, 'Không tìm thấy loại khóa học.');
        }

        $data = $this->validateInput((int) $category['id']);
        if ($data === null) {
            redirect('/dao-tao/loai-khoa-hoc/' . $category['id'] . '/edit');
        }

        Database::transaction(function () use ($category, $data): void {
            $now = date('Y-m-d H:i:s');
            Database::execute(
                'UPDATE loai_khoa_hoc SET ma_loai = ?, ten_loai = ?, nhom_chinh = ?, mo_ta = ?, thu_tu = ?, trang_thai = ?, updated_at = ? WHERE id = ?',
                [$data['ma_loai'], $data['ten_loai'], $data['nhom_chinh'], $data['mo_ta'], $data['thu_tu'], $data['trang_thai'], $now, (int) $category['id']]
            );
            $fresh = Database::fetchOne('SELECT * FROM loai_khoa_hoc WHERE id = ?', [(int) $category['id']]);
            AuditLog::log('cap_nhat_loai_khoa_hoc', 'loai_khoa_hoc', (int) $category['id'], $category, $fresh);
        });

        redirect('/dao-tao/loai-khoa-hoc', ['success' => 'Đã cập nhật loại khóa học.']);
    }

    public function destroy(string $id): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('course_categories.manage');

        $category = Database::fetchOne('SELECT TOP (1) * FROM loai_khoa_hoc WHERE id = ?', [(int) $id]);
        if (! $category) {
            abort_page(404, 'Không tìm thấy loại khóa học.');
        }

        $hasCourses = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM khoa_hoc WHERE loai_khoa_hoc_id = ? AND deleted_at IS NULL',
            [(int) $category['id']],
            0
        ) > 0;

        if ($hasCourses) {
            redirect('/dao-tao/loai-khoa-hoc', ['errors' => ['Không thể xóa loại khóa học đang có khóa học trực thuộc.']]);
        }

        Database::transaction(function () use ($category): void {
            Database::execute('DELETE FROM loai_khoa_hoc WHERE id = ?', [(int) $category['id']]);
            AuditLog::log('xoa_loai_khoa_hoc', 'loai_khoa_hoc', (int) $category['id'], $category);
        });

        redirect('/dao-tao/loai-khoa-hoc', ['success' => 'Đã xóa loại khóa học.']);
    }

    private function validateInput(?int $ignoreId = null): ?array
    {
        $ma = trim((string) ($_POST['ma_loai'] ?? ''));
        $ten = trim((string) ($_POST['ten_loai'] ?? ''));
        $nhom = (string) ($_POST['nhom_chinh'] ?? '');
        $moTa = trim((string) ($_POST['mo_ta'] ?? ''));
        $thuTu = (int) ($_POST['thu_tu'] ?? 0);
        $trangThai = (string) ($_POST['trang_thai'] ?? 'hoat_dong');

        $errors = [];
        if ($ma === '' || mb_strlen($ma) > 50) {
            $errors[] = 'Mã loại khóa học không hợp lệ (tối đa 50 ký tự).';
        } elseif (! Validator::validateUnique('loai_khoa_hoc', 'ma_loai', $ma, $ignoreId, false)) {
            $errors[] = 'Mã loại khóa học đã tồn tại.';
        }
        if ($ten === '' || mb_strlen($ten) > 150) {
            $errors[] = 'Tên loại khóa học không hợp lệ.';
        }
        if (! in_array($nhom, ['tin_hoc_co_ban', 'tin_hoc_nang_cao', 'khac'], true)) {
            $errors[] = 'Nhóm chính không hợp lệ.';
        }
        if (! in_array($trangThai, ['hoat_dong', 'ngung_hoat_dong'], true)) {
            $errors[] = 'Trạng thái không hợp lệ.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            return null;
        }

        return [
            'ma_loai' => $ma,
            'ten_loai' => $ten,
            'nhom_chinh' => $nhom,
            'mo_ta' => $moTa !== '' ? $moTa : null,
            'thu_tu' => max(0, $thuTu),
            'trang_thai' => $trangThai,
        ];
    }
}

