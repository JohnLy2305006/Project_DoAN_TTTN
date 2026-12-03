<?php

declare(strict_types=1);

class RoomController
{
    public function index(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('rooms.view');

        $search = trim((string) ($_GET['search'] ?? ''));
        $where = ['deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $where[] = '(ten_phong LIKE ? OR ma_phong LIKE ?)';
            $like = "%{$search}%";
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $rooms = paginate_query(
            "SELECT COUNT(*) FROM phong_hoc WHERE {$whereSql}",
            "SELECT * FROM phong_hoc WHERE {$whereSql} ORDER BY ma_phong ASC",
            $params,
            12
        );

        render('academic/rooms_index', compact('rooms', 'search'));
    }

    public function create(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('rooms.manage');

        $room = [
            'suc_chua' => 20,
            'trang_thai' => 'san_sang',
        ];
        render('academic/rooms_form', ['room' => $room, 'isEdit' => false]);
    }

    public function store(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('rooms.manage');

        $data = $this->validateInput();
        if ($data === null) {
            redirect('/dao-tao/phong-hoc/create');
        }

        Database::transaction(function () use ($data): void {
            $now = date('Y-m-d H:i:s');
            $id = Database::insert(
                'INSERT INTO phong_hoc (ma_phong, ten_phong, vi_tri, suc_chua, trang_thiet_bi, trang_thai, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$data['ma_phong'], $data['ten_phong'], $data['vi_tri'], $data['suc_chua'], $data['trang_thiet_bi'], $data['trang_thai'], $now, $now]
            );
            AuditLog::log('tao_phong_hoc', 'phong_hoc', $id, null, array_merge(['id' => $id], $data));
        });

        redirect('/dao-tao/phong-hoc', ['success' => 'Đã thêm phòng học mới.']);
    }

    public function edit(string $id): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('rooms.manage');

        $room = Database::fetchOne('SELECT TOP (1) * FROM phong_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $room) {
            abort_page(404, 'Không tìm thấy phòng học.');
        }

        render('academic/rooms_form', ['room' => $room, 'isEdit' => true]);
    }

    public function update(string $id): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('rooms.manage');

        $room = Database::fetchOne('SELECT TOP (1) * FROM phong_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $room) {
            abort_page(404, 'Không tìm thấy phòng học.');
        }

        $data = $this->validateInput((int) $room['id']);
        if ($data === null) {
            redirect('/dao-tao/phong-hoc/' . $room['id'] . '/edit');
        }

        Database::transaction(function () use ($room, $data): void {
            $now = date('Y-m-d H:i:s');
            Database::execute(
                'UPDATE phong_hoc SET ma_phong = ?, ten_phong = ?, vi_tri = ?, suc_chua = ?, trang_thiet_bi = ?, trang_thai = ?, updated_at = ? WHERE id = ?',
                [$data['ma_phong'], $data['ten_phong'], $data['vi_tri'], $data['suc_chua'], $data['trang_thiet_bi'], $data['trang_thai'], $now, (int) $room['id']]
            );
            $fresh = Database::fetchOne('SELECT * FROM phong_hoc WHERE id = ?', [(int) $room['id']]);
            AuditLog::log('cap_nhat_phong_hoc', 'phong_hoc', (int) $room['id'], $room, $fresh);
        });

        redirect('/dao-tao/phong-hoc', ['success' => 'Đã cập nhật phòng học.']);
    }

    public function destroy(string $id): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('rooms.manage');

        $room = Database::fetchOne('SELECT TOP (1) * FROM phong_hoc WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
        if (! $room) {
            abort_page(404, 'Không tìm thấy phòng học.');
        }

        $inUse = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM lich_hoc WHERE phong_hoc_id = ? AND trang_thai != 'huy'",
            [(int) $room['id']],
            0
        ) > 0;

        if ($inUse) {
            redirect('/dao-tao/phong-hoc', ['errors' => ['Không thể xóa phòng học đang có lịch sử dụng.']]);
        }

        Database::transaction(function () use ($room): void {
            $now = date('Y-m-d H:i:s');
            Database::execute('UPDATE phong_hoc SET deleted_at = ?, updated_at = ? WHERE id = ?', [$now, $now, (int) $room['id']]);
            AuditLog::log('xoa_phong_hoc', 'phong_hoc', (int) $room['id'], $room);
        });

        redirect('/dao-tao/phong-hoc', ['success' => 'Đã xóa phòng học.']);
    }

    private function validateInput(?int $ignoreId = null): ?array
    {
        $ma = trim((string) ($_POST['ma_phong'] ?? ''));
        $ten = trim((string) ($_POST['ten_phong'] ?? ''));
        $viTri = trim((string) ($_POST['vi_tri'] ?? ''));
        $sucChua = (int) ($_POST['suc_chua'] ?? 0);
        $thietBi = trim((string) ($_POST['trang_thiet_bi'] ?? ''));
        $trangThai = (string) ($_POST['trang_thai'] ?? 'san_sang');

        $errors = [];
        if ($ma === '' || mb_strlen($ma) > 50) {
            $errors[] = 'Mã phòng không hợp lệ.';
        } elseif (! Validator::validateUnique('phong_hoc', 'ma_phong', $ma, $ignoreId, false)) {
            $errors[] = 'Mã phòng đã tồn tại.';
        }
        if ($ten === '' || mb_strlen($ten) > 150) {
            $errors[] = 'Tên phòng không hợp lệ.';
        }
        if ($sucChua < 1 || $sucChua > 500) {
            $errors[] = 'Sức chứa phải từ 1 đến 500.';
        }
        if (! in_array($trangThai, ['san_sang', 'bao_tri', 'ngung_su_dung'], true)) {
            $errors[] = 'Trạng thái phòng học không hợp lệ.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            return null;
        }

        return [
            'ma_phong' => $ma,
            'ten_phong' => $ten,
            'vi_tri' => $viTri !== '' ? $viTri : null,
            'suc_chua' => $sucChua,
            'trang_thiet_bi' => $thietBi !== '' ? $thietBi : null,
            'trang_thai' => $trangThai,
        ];
    }
}

