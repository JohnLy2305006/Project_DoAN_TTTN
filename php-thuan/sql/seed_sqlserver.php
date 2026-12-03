<?php

declare(strict_types=1);

/**
 * Script khởi tạo dữ liệu mẫu vào SQL Server cho phiên bản PHP thuần.
 * Chạy bằng: php -d extension=odbc sql/seed_sqlserver.php
 */

$baseDir = dirname(__DIR__);
$APP_CONFIG = require $baseDir . '/config/config.php';
require_once $baseDir . '/core/Database.php';

Database::init($APP_CONFIG);

$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');
$defaultPass = 'Newlife@2026';
$hashedPass = password_hash($defaultPass, PASSWORD_BCRYPT, ['cost' => 12]);
$modelType = 'App\\Models\\User';

echo "Đang nạp dữ liệu mẫu vào SQL Server (" . $APP_CONFIG['db']['host'] . " / " . $APP_CONFIG['db']['database'] . ")...\n";

Database::transaction(function () use ($now, $today, $hashedPass, $modelType): void {
    // 1. Permissions & Roles
    $allPermissions = [
        'users.view', 'users.create', 'users.update', 'users.delete',
        'roles.manage', 'audit_logs.view', 'settings.manage',
        'course_categories.view', 'course_categories.manage',
        'courses.view', 'courses.manage',
        'curriculums.view', 'curriculums.manage',
        'students.view', 'students.create', 'students.update', 'students.delete',
        'teachers.view', 'teachers.manage',
        'rooms.view', 'rooms.manage',
        'classes.view', 'classes.manage', 'classes.assign_students',
        'schedules.view', 'schedules.manage',
        'enrollments.view', 'enrollments.create', 'enrollments.cancel',
        'waitlists.view', 'waitlists.manage',
        'invoices.view', 'invoices.create', 'invoices.cancel',
        'payments.confirm_manual', 'payments.initiate_online', 'payments.refund',
        'sessions.manage',
        'attendance.qr_generate', 'attendance.manual', 'attendance.scan', 'attendance.view',
        'assignments.view', 'assignments.manage', 'assignments.submit', 'assignments.grade',
        'question_bank.manage',
        'exams.view', 'exams.manage', 'exams.take', 'exams.grade_essay',
        'grades.view', 'grades.configure_weights', 'grades.input', 'grades.lock',
        'certificates.view', 'certificates.issue', 'certificates.revoke',
        'reports.view', 'reports.export',
    ];

    $permMap = [];
    foreach ($allPermissions as $permName) {
        $existing = Database::fetchOne('SELECT TOP (1) id FROM permissions WHERE name = ? AND guard_name = ?', [$permName, 'web']);
        if ($existing) {
            $permMap[$permName] = (int) $existing['id'];
        } else {
            $permMap[$permName] = Database::insert(
                'INSERT INTO permissions (name, guard_name, created_at, updated_at) VALUES (?, ?, ?, ?)',
                [$permName, 'web', $now, $now]
            );
        }
    }

    $roleDefs = [
        'admin' => $allPermissions,
        'staff' => [
            'course_categories.view', 'courses.view', 'curriculums.view',
            'students.view', 'students.create', 'students.update',
            'teachers.view', 'rooms.view',
            'classes.view', 'classes.assign_students', 'schedules.view',
            'enrollments.view', 'enrollments.create', 'enrollments.cancel',
            'waitlists.view', 'waitlists.manage',
            'invoices.view', 'invoices.create', 'invoices.cancel',
            'payments.confirm_manual', 'payments.initiate_online',
            'attendance.view', 'grades.view', 'certificates.view', 'reports.view', 'reports.export',
        ],
        'teacher' => [
            'courses.view', 'curriculums.view', 'curriculums.manage',
            'students.view', 'classes.view', 'schedules.view', 'sessions.manage',
            'attendance.qr_generate', 'attendance.manual', 'attendance.view',
            'assignments.view', 'assignments.manage', 'assignments.grade',
            'question_bank.manage', 'exams.view', 'exams.manage', 'exams.grade_essay',
            'grades.view', 'grades.input', 'certificates.view', 'reports.view',
        ],
        'student' => [
            'courses.view', 'curriculums.view', 'classes.view', 'schedules.view',
            'enrollments.view', 'invoices.view', 'payments.initiate_online',
            'attendance.scan', 'attendance.view',
            'assignments.view', 'assignments.submit', 'exams.view', 'exams.take',
            'grades.view', 'certificates.view',
        ],
    ];

    $roleIds = [];
    foreach ($roleDefs as $roleName => $perms) {
        $existingRole = Database::fetchOne('SELECT TOP (1) id FROM roles WHERE name = ? AND guard_name = ?', [$roleName, 'web']);
        $roleId = $existingRole
            ? (int) $existingRole['id']
            : Database::insert('INSERT INTO roles (name, guard_name, created_at, updated_at) VALUES (?, ?, ?, ?)', [$roleName, 'web', $now, $now]);
        $roleIds[$roleName] = $roleId;

        Database::execute('DELETE FROM role_has_permissions WHERE role_id = ?', [$roleId]);
        foreach ($perms as $pName) {
            Database::execute(
                'INSERT INTO role_has_permissions (permission_id, role_id) VALUES (?, ?)',
                [$permMap[$pName], $roleId]
            );
        }
    }

    // 2. Cấu hình hệ thống
    $configs = [
        ['ten_trung_tam', 'Trung tâm Đào tạo Tin học NewLife', 'string', 'chung', 'Tên hiển thị chính thức trên hệ thống và chứng chỉ'],
        ['dia_chi_trung_tam', 'Số 120 Đường Cầu Giấy, Hà Nội', 'string', 'chung', 'Địa chỉ trung tâm đào tạo'],
        ['qr_ttl_seconds', '180', 'integer', 'diem_danh', 'Thời gian hiệu lực mặc định của mã QR điểm danh (giây)'],
        ['diem_dat_mac_dinh', '5.0', 'string', 'hoc_vu', 'Điểm tổng kết tối thiểu mặc định để đạt khóa học (thang 10)'],
        ['tien_to_chung_chi', 'NEWLIFE-CERT', 'string', 'chung_chi', 'Tiền tố mã chứng chỉ khi cấp phát'],
        ['han_thanh_toan_mac_dinh_ngay', '7', 'integer', 'tai_chinh', 'Số ngày hạn thanh toán mặc định kể từ khi lập hóa đơn'],
        ['cho_phep_thanh_toan_sandbox_mock', '1', 'boolean', 'tai_chinh', 'Kích hoạt cổng thanh toán mô phỏng trong môi trường phát triển'],
    ];
    foreach ($configs as $c) {
        $ex = Database::fetchOne('SELECT TOP (1) id FROM cau_hinh_he_thong WHERE khoa = ?', [$c[0]]);
        if (! $ex) {
            Database::insert(
                'INSERT INTO cau_hinh_he_thong (khoa, gia_tri, kieu_du_lieu, nhom, mo_ta, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$c[0], $c[1], $c[2], $c[3], $c[4], $now, $now]
            );
        }
    }

    // 3. Helper tạo/lấy User
    $upsertUser = function (string $email, string $name, string $phone, string $roleName) use ($hashedPass, $now, $roleIds, $modelType): int {
        $u = Database::fetchOne('SELECT TOP (1) id FROM users WHERE email = ?', [$email]);
        if ($u) {
            $uid = (int) $u['id'];
        } else {
            $uid = Database::insert(
                'INSERT INTO users (name, email, phone, status, password, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$name, $email, $phone, 'active', $hashedPass, $now, $now]
            );
        }
        Database::execute('DELETE FROM model_has_roles WHERE model_id = ? AND model_type = ?', [$uid, $modelType]);
        Database::execute('INSERT INTO model_has_roles (role_id, model_type, model_id) VALUES (?, ?, ?)', [$roleIds[$roleName], $modelType, $uid]);

        return $uid;
    };

    $adminId = $upsertUser('admin@newlife.local', 'Quản trị viên NewLife', '0901000001', 'admin');
    $staffId = $upsertUser('staff@newlife.local', 'Nguyễn Minh Anh (Đào tạo)', '0901000002', 'staff');
    $tUser1 = $upsertUser('teacher@newlife.local', 'ThS. Trần Quốc Bảo', '0901000003', 'teacher');
    $tUser2 = $upsertUser('teacher2@newlife.local', 'Lê Thu Hà', '0901000004', 'teacher');

    // 4. Giảng viên
    $upsertTeacher = function (string $ma, int $uid, string $hoTen, string $dob, string $gender, string $phone, string $email, string $cm, string $td, string $ngayLam) use ($now): int {
        $ex = Database::fetchOne('SELECT TOP (1) id FROM giang_vien WHERE ma_giang_vien = ?', [$ma]);
        if ($ex) {
            return (int) $ex['id'];
        }
        return Database::insert(
            'INSERT INTO giang_vien (user_id, ma_giang_vien, ho_ten, ngay_sinh, gioi_tinh, so_dien_thoai, email, chuyen_mon, trinh_do, ngay_vao_lam, trang_thai, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$uid, $ma, $hoTen, $dob, $gender, $phone, $email, $cm, $td, $ngayLam, 'dang_cong_tac', $now, $now]
        );
    };
    $gv1 = $upsertTeacher('GV-001', $tUser1, 'ThS. Trần Quốc Bảo', '1989-05-14', 'nam', '0901000003', 'teacher@newlife.local', 'Word, Excel, PowerPoint nâng cao', 'Thạc sĩ CNTT', '2022-03-01');
    $gv2 = $upsertTeacher('GV-002', $tUser2, 'Lê Thu Hà', '1993-09-20', 'nu', '0901000004', 'teacher2@newlife.local', 'Tin học cơ bản: Windows, Word, Excel, PowerPoint', 'Cử nhân Tin học', '2023-06-15');

    // 5. Học viên
    $studentIds = [];
    $studentsData = [
        ['HV-001', 'Phạm Hoàng Nam', 'student@newlife.local', '0912000001', 'nam'],
        ['HV-002', 'Đỗ Ngọc Linh', 'student2@newlife.local', '0912000002', 'nu'],
        ['HV-003', 'Vũ Đức Thịnh', 'student3@newlife.local', '0912000003', 'nam'],
        ['HV-004', 'Bùi Thảo Vy', 'student4@newlife.local', '0912000004', 'nu'],
    ];
    foreach ($studentsData as $s) {
        $uid = $upsertUser($s[2], $s[1], $s[3], 'student');
        $ex = Database::fetchOne('SELECT TOP (1) id FROM hoc_vien WHERE ma_hoc_vien = ?', [$s[0]]);
        if ($ex) {
            $studentIds[] = (int) $ex['id'];
        } else {
            $studentIds[] = Database::insert(
                'INSERT INTO hoc_vien (user_id, ma_hoc_vien, ho_ten, ngay_sinh, gioi_tinh, so_dien_thoai, email, dia_chi, ngay_tao_ho_so, trang_thai, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$uid, $s[0], $s[1], '2001-08-15', $s[4], $s[3], $s[2], 'Hà Nội', $today, 'hoat_dong', $now, $now]
            );
        }
    }

    // 6. Loại khóa học & Khóa học
    $upsertCat = function (string $ma, string $ten, string $nhom, string $moTa, int $tt) use ($now): int {
        $ex = Database::fetchOne('SELECT TOP (1) id FROM loai_khoa_hoc WHERE ma_loai = ?', [$ma]);
        if ($ex) {
            return (int) $ex['id'];
        }
        return Database::insert(
            'INSERT INTO loai_khoa_hoc (ma_loai, ten_loai, nhom_chinh, mo_ta, thu_tu, trang_thai, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$ma, $ten, $nhom, $moTa, $tt, 'hoat_dong', $now, $now]
        );
    };
    $catCb = $upsertCat('CB', 'Tin học cơ bản', 'tin_hoc_co_ban', 'Bao gồm các nội dung: Windows, Word, Excel, PowerPoint.', 1);
    $catNc = $upsertCat('NC', 'Tin học nâng cao', 'tin_hoc_nang_cao', 'Bao gồm các nội dung: Word nâng cao, Excel nâng cao, PowerPoint nâng cao.', 2);

    $upsertCourse = function (string $ma, string $ten, int $catId, string $moTa, float $hocPhi, string $level, int $siSo, float $diemDat, array $chapters) use ($now): int {
        $ex = Database::fetchOne('SELECT TOP (1) id FROM khoa_hoc WHERE ma_khoa_hoc = ?', [$ma]);
        if ($ex) {
            return (int) $ex['id'];
        }
        $cid = Database::insert(
            'INSERT INTO khoa_hoc (ma_khoa_hoc, ten_khoa_hoc, loai_khoa_hoc_id, mo_ta, hoc_phi, thoi_luong_gio, so_buoi_hoc, trinh_do, si_so_toi_da_mac_dinh, diem_dat_toi_thieu, cho_phep_dang_ky, trang_thai, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$ma, $ten, $catId, $moTa, $hocPhi, 48, 24, $level, $siSo, $diemDat, 1, 'dang_mo', $now, $now]
        );
        $weights = [
            ['chuyen_can', 'Chuyên cần', 10.00, 0, 1, 1],
            ['bai_tap', 'Bài tập thực hành', 30.00, 1, 1, 2],
            ['kiem_tra_giua_ky', 'Kiểm tra giữa khóa', 10.00, 1, 1, 3],
            ['thi_cuoi_khoa', 'Thi cuối khóa', 50.00, 1, 1, 4],
        ];
        foreach ($weights as $w) {
            Database::insert(
                'INSERT INTO thanh_phan_diem (khoa_hoc_id, ma_thanh_phan, ten_thanh_phan, ty_trong, bat_buoc, ap_dung, thu_tu, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$cid, $w[0], $w[1], $w[2], $w[3], $w[4], $w[5], $now, $now]
            );
        }
        foreach ($chapters as $i => $ch) {
            $chId = Database::insert(
                'INSERT INTO chuong_trinh_hoc (khoa_hoc_id, ten_chuong, thu_tu, trang_thai_xuat_ban, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$cid, $ch['ten'], $i + 1, 'da_xuat_ban', $now, $now]
            );
            Database::insert(
                'INSERT INTO bai_hoc (chuong_trinh_hoc_id, tieu_de, noi_dung, thu_tu, thoi_luong_du_kien_phut, bat_buoc, trang_thai_xuat_ban, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$chId, $ch['bai'], 'Nội dung thực hành chuyên đề ' . $ch['ten'], 1, 120, 1, 'da_xuat_ban', $now, $now]
            );
        }
        return $cid;
    };

    $courseCb = $upsertCourse(
        'KH_CB_11',
        'Khóa Tin học cơ bản - Tháng 11',
        $catCb,
        'Trang bị trọn bộ kỹ năng tin học cơ bản gồm Windows, Word, Excel và PowerPoint.',
        2000000,
        'co_ban',
        20,
        5.00,
        [
            ['ten' => 'Phần 1: Windows', 'bai' => 'Làm chủ hệ điều hành Windows & Quản lý tệp tin'],
            ['ten' => 'Phần 2: Word', 'bai' => 'Soạn thảo và trình bày văn bản Word chuẩn thể thức'],
            ['ten' => 'Phần 3: Excel', 'bai' => 'Bảng tính Excel, công thức và các hàm cơ bản'],
            ['ten' => 'Phần 4: PowerPoint', 'bai' => 'Thiết kế bài thuyết trình PowerPoint trực quan'],
        ]
    );
    $courseNc = $upsertCourse(
        'KH_NC_11',
        'Khóa Tin học nâng cao - Tháng 11',
        $catNc,
        'Đào tạo chuyên sâu tin học văn phòng nâng cao gồm Word nâng cao, Excel nâng cao và PowerPoint nâng cao.',
        3500000,
        'nang_cao',
        15,
        6.00,
        [
            ['ten' => 'Phần 1: Word nâng cao', 'bai' => 'Styles, Mục lục tự động, Mail Merge & Biểu mẫu'],
            ['ten' => 'Phần 2: Excel nâng cao', 'bai' => 'XLOOKUP, Power Query, PivotTable & Dashboard'],
            ['ten' => 'Phần 3: PowerPoint nâng cao', 'bai' => 'Slide Master, Morph & Trực quan hóa dữ liệu'],
        ]
    );

    // 7. Phòng học
    $upsertRoom = function (string $ma, string $ten, string $viTri, int $sucChua, string $tb) use ($now): int {
        $ex = Database::fetchOne('SELECT TOP (1) id FROM phong_hoc WHERE ma_phong = ?', [$ma]);
        if ($ex) {
            return (int) $ex['id'];
        }
        return Database::insert(
            'INSERT INTO phong_hoc (ma_phong, ten_phong, vi_tri, suc_chua, trang_thiet_bi, trang_thai, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$ma, $ten, $viTri, $sucChua, $tb, 'san_sang', $now, $now]
        );
    };
    $room1 = $upsertRoom('P-LAB101', 'Phòng Lab 101', 'Tầng 1 - Nhà A', 25, '25 PC Core i5, Máy chiếu 4K, Bảng từ');
    $room2 = $upsertRoom('P-LAB202', 'Phòng Lab 202', 'Tầng 2 - Nhà A', 20, '20 PC Core i7, Màn hình kép');

    // 8. Lớp học, phân công & lịch học
    $upsertClass = function (string $ma, string $ten, string $slot, int $cid, int $rid, int $siSo, string $bd, string $kt, string $tt) use ($now): int {
        $ex = Database::fetchOne('SELECT TOP (1) id FROM lop_hoc WHERE ma_lop = ?', [$ma]);
        if ($ex) {
            return (int) $ex['id'];
        }
        return Database::insert(
            'INSERT INTO lop_hoc (ma_lop, ten_lop, khung_gio, khoa_hoc_id, phong_hoc_id, si_so_toi_da, ngay_bat_dau, ngay_ket_thuc, trang_thai, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$ma, $ten, $slot, $cid, $rid, $siSo, $bd, $kt, $tt, $now, $now]
        );
    };
    $lopCb1 = $upsertClass('LOP_CB_9-11h', 'Lớp Tin học cơ bản (9-11h)', '9-11h', $courseCb, $room1, 20, date('Y-m-d', strtotime('-7 days')), date('Y-m-d', strtotime('+5 weeks')), 'dang_hoc');
    $lopCb2 = $upsertClass('LOP_CB_17-19h', 'Lớp Tin học cơ bản (17-19h)', '17-19h', $courseCb, $room1, 20, $today, date('Y-m-d', strtotime('+6 weeks')), 'dang_mo');
    $lopNc = $upsertClass('LOP_NC_19-21h', 'Lớp Tin học nâng cao (19-21h)', '19-21h', $courseNc, $room2, 15, $today, date('Y-m-d', strtotime('+7 weeks')), 'dang_mo');

    $assignPairs = [
        [$lopCb1, $gv2],
        [$lopCb2, $gv2],
        [$lopNc, $gv1],
    ];
    foreach ($assignPairs as $pair) {
        $ex = Database::fetchOne('SELECT TOP (1) id FROM phan_cong_giang_vien WHERE lop_hoc_id = ? AND giang_vien_id = ?', [$pair[0], $pair[1]]);
        if (! $ex) {
            Database::insert(
                'INSERT INTO phan_cong_giang_vien (lop_hoc_id, giang_vien_id, vai_tro_giang_day, ngay_phan_cong, trang_thai, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$pair[0], $pair[1], 'giang_vien_chinh', $today, 'dang_phu_trach', $now, $now]
            );
        }
    }

    // Lịch học mẫu
    $exSch1 = Database::fetchOne('SELECT TOP (1) id FROM lich_hoc WHERE lop_hoc_id = ? AND ngay_hoc = ? AND gio_bat_dau = ?', [$lopCb1, $today, '09:00:00']);
    if (! $exSch1) {
        $s1 = Database::insert(
            'INSERT INTO lich_hoc (lop_hoc_id, giang_vien_id, phong_hoc_id, ngay_hoc, gio_bat_dau, gio_ket_thuc, trang_thai, ghi_chu, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$lopCb1, $gv2, $room1, $today, '09:00:00', '11:00:00', 'du_kien', 'Thực hành Windows & Word cơ bản', $now, $now]
        );
        Database::insert(
            'INSERT INTO buoi_hoc (lop_hoc_id, lich_hoc_id, giang_vien_id, phong_hoc_id, ngay_hoc, gio_bat_dau, gio_ket_thuc, chu_de, trang_thai, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$lopCb1, $s1, $gv2, $room1, $today, '09:00:00', '11:00:00', 'Thực hành Windows & Word cơ bản', 'chua_mo', $now, $now]
        );
    }

    $exSch2 = Database::fetchOne('SELECT TOP (1) id FROM lich_hoc WHERE lop_hoc_id = ? AND ngay_hoc = ? AND gio_bat_dau = ?', [$lopNc, $today, '19:00:00']);
    if (! $exSch2) {
        $s2 = Database::insert(
            'INSERT INTO lich_hoc (lop_hoc_id, giang_vien_id, phong_hoc_id, ngay_hoc, gio_bat_dau, gio_ket_thuc, trang_thai, ghi_chu, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$lopNc, $gv1, $room2, $today, '19:00:00', '21:00:00', 'du_kien', 'Thực hành Excel nâng cao: XLOOKUP & PivotTable', $now, $now]
        );
        Database::insert(
            'INSERT INTO buoi_hoc (lop_hoc_id, lich_hoc_id, giang_vien_id, phong_hoc_id, ngay_hoc, gio_bat_dau, gio_ket_thuc, chu_de, trang_thai, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$lopNc, $s2, $gv1, $room2, $today, '19:00:00', '21:00:00', 'Thực hành Excel nâng cao: XLOOKUP & PivotTable', 'chua_mo', $now, $now]
        );
    }

    // 9. Đăng ký + Hóa đơn + Thanh toán mẫu
    $exDk1 = Database::fetchOne('SELECT TOP (1) id FROM dang_ky_khoa_hoc WHERE ma_dang_ky = ?', ['DK-2026-0001']);
    if (! $exDk1) {
        $dk1 = Database::insert(
            'INSERT INTO dang_ky_khoa_hoc (ma_dang_ky, hoc_vien_id, khoa_hoc_id, lop_hoc_du_kien_id, nguoi_tao_id, ngay_dang_ky, trang_thai_dang_ky, trang_thai_thanh_toan, trang_thai_xep_lop, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            ['DK-2026-0001', $studentIds[0], $courseCb, $lopCb1, $staffId, $now, 'dang_hoat_dong', 'da_thanh_toan', 'da_xep_lop', $now, $now]
        );
        $hd1 = Database::insert(
            'INSERT INTO hoa_don (ma_hoa_don, hoc_vien_id, dang_ky_khoa_hoc_id, hoc_phi, giam_gia, tong_tien, ngay_lap, han_thanh_toan, trang_thai, nguoi_lap_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            ['HD-2026-0001', $studentIds[0], $dk1, 2000000, 0, 2000000, $now, $today, 'da_thanh_toan', $staffId, $now, $now]
        );
        Database::insert(
            'INSERT INTO thanh_toan (ma_giao_dich, hoa_don_id, phuong_thuc, so_tien, trang_thai, nguoi_xac_nhan_id, thoi_gian_thanh_toan, ghi_chu, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            ['TT-2026-0001', $hd1, 'chuyen_khoan', 2000000, 'thanh_cong', $staffId, $now, 'Thanh toán học phí qua chuyển khoản ngân hàng', $now, $now]
        );
        Database::insert(
            'INSERT INTO lop_hoc_vien (lop_hoc_id, hoc_vien_id, dang_ky_khoa_hoc_id, ngay_vao_lop, trang_thai, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$lopCb1, $studentIds[0], $dk1, $today, 'dang_hoc', $now, $now]
        );
    }

    $exDk2 = Database::fetchOne('SELECT TOP (1) id FROM dang_ky_khoa_hoc WHERE ma_dang_ky = ?', ['DK-2026-0002']);
    if (! $exDk2) {
        $dk2 = Database::insert(
            'INSERT INTO dang_ky_khoa_hoc (ma_dang_ky, hoc_vien_id, khoa_hoc_id, lop_hoc_du_kien_id, nguoi_tao_id, ngay_dang_ky, trang_thai_dang_ky, trang_thai_thanh_toan, trang_thai_xep_lop, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            ['DK-2026-0002', $studentIds[1], $courseNc, $lopNc, $staffId, $now, 'cho_xu_ly', 'chua_thanh_toan', 'chua_xep_lop', $now, $now]
        );
        Database::insert(
            'INSERT INTO hoa_don (ma_hoa_don, hoc_vien_id, dang_ky_khoa_hoc_id, hoc_phi, giam_gia, tong_tien, ngay_lap, han_thanh_toan, trang_thai, nguoi_lap_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            ['HD-2026-0002', $studentIds[1], $dk2, 3500000, 200000, 3300000, $now, date('Y-m-d', strtotime('+6 days')), 'chua_thanh_toan', $staffId, $now, $now]
        );
    }

    // Nhật ký khởi tạo
    $logCount = (int) Database::fetchValue('SELECT COUNT(*) FROM nhat_ky_he_thong', [], 0);
    if ($logCount === 0) {
        Database::insert(
            'INSERT INTO nhat_ky_he_thong (user_id, hanh_dong, doi_tuong, doi_tuong_id, du_lieu_moi, ip_address, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$adminId, 'khoi_tao_du_lieu_sqlserver', 'system', null, json_encode(['database' => 'edutech'], JSON_UNESCAPED_UNICODE), '127.0.0.1', $now]
        );
    }
});

echo "Hoàn tất nạp dữ liệu mẫu SQL Server!\n";

