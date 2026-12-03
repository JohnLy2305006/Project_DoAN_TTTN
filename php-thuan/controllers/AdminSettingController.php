<?php

declare(strict_types=1);

class AdminSettingController
{
    public function index(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('settings.manage');

        $rows = Database::fetchAll('SELECT * FROM cau_hinh_he_thong ORDER BY nhom ASC, id ASC');
        $configs = [];
        foreach ($rows as $row) {
            $configs[$row['nhom']][] = $row;
        }

        render('admin/settings_index', compact('configs'));
    }

    public function update(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('settings.manage');

        $values = $_POST['settings'] ?? [];
        if (! is_array($values)) {
            with_old_and_errors(['Dữ liệu cấu hình không hợp lệ.']);
            redirect_back();
        }

        $errors = [];
        $tenTrungTam = trim((string) ($values['ten_trung_tam'] ?? ''));
        $qrTtl = (int) ($values['qr_ttl_seconds'] ?? 0);
        $diemDat = $values['diem_dat_mac_dinh'] ?? '';
        $tienTo = trim((string) ($values['tien_to_chung_chi'] ?? ''));
        $hanTT = (int) ($values['han_thanh_toan_mac_dinh_ngay'] ?? 0);

        if ($tenTrungTam === '') {
            $errors[] = 'Tên trung tâm không được để trống.';
        }
        if ($qrTtl < 30 || $qrTtl > 3600) {
            $errors[] = 'Thời gian hiệu lực QR phải từ 30 đến 3600 giây.';
        }
        if (! is_numeric($diemDat) || (float) $diemDat < 0 || (float) $diemDat > 10) {
            $errors[] = 'Điểm đạt mặc định phải từ 0 đến 10.';
        }
        if ($tienTo === '') {
            $errors[] = 'Tiền tố chứng chỉ không được để trống.';
        }
        if ($hanTT < 1 || $hanTT > 90) {
            $errors[] = 'Hạn thanh toán mặc định phải từ 1 đến 90 ngày.';
        }

        if (! empty($errors)) {
            with_old_and_errors($errors);
            redirect_back();
        }

        Database::transaction(function () use ($values): void {
            $configs = Database::fetchAll('SELECT * FROM cau_hinh_he_thong');
            $now = date('Y-m-d H:i:s');

            foreach ($configs as $cfg) {
                $key = $cfg['khoa'];
                if (! array_key_exists($key, $values) && $cfg['kieu_du_lieu'] !== 'boolean') {
                    continue;
                }

                $oldValue = $cfg['gia_tri'];
                $newValue = $cfg['kieu_du_lieu'] === 'boolean'
                    ? (! empty($values[$key]) ? '1' : '0')
                    : (string) ($values[$key] ?? '');

                if ($oldValue !== $newValue) {
                    Database::execute(
                        'UPDATE cau_hinh_he_thong SET gia_tri = ?, updated_at = ? WHERE id = ?',
                        [$newValue, $now, (int) $cfg['id']]
                    );

                    AuditLog::log(
                        'cap_nhat_cau_hinh',
                        'cau_hinh_he_thong',
                        (int) $cfg['id'],
                        ['khoa' => $key, 'gia_tri' => $oldValue],
                        ['khoa' => $key, 'gia_tri' => $newValue]
                    );
                }
            }
        });

        redirect_back(['success' => 'Đã lưu cấu hình nghiệp vụ hệ thống.']);
    }
}

