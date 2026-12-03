<?php

declare(strict_types=1);

class DashboardController
{
    public function index(): void
    {
        Auth::requireAuth();

        if (Auth::hasRole('admin')) {
            redirect('/admin/dashboard');
        }
        if (Auth::hasRole('staff')) {
            redirect('/nhan-vien/dashboard');
        }
        if (Auth::hasRole('teacher')) {
            redirect('/giang-vien/dashboard');
        }
        if (Auth::hasRole('student')) {
            redirect('/hoc-vien/dashboard');
        }

        abort_page(403, 'Tài khoản chưa được phân vai trò hợp lệ.');
    }

    public function admin(): void
    {
        Auth::requireAuth();
        Auth::authorizeRole('admin');

        $startOfMonth = date('Y-m-01 00:00:00');
        $sixMonthsAgo = date('Y-m-01 00:00:00', strtotime('-5 months'));
        $today = date('Y-m-d');

        $stats = Database::fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM hoc_vien WHERE deleted_at IS NULL) AS total_students,
                (SELECT COUNT(*) FROM hoc_vien WHERE deleted_at IS NULL AND created_at >= ?) AS new_students_month,
                (SELECT COUNT(*) FROM giang_vien WHERE deleted_at IS NULL) AS total_teachers,
                (SELECT COUNT(*) FROM khoa_hoc WHERE deleted_at IS NULL) AS total_courses,
                (SELECT COUNT(*) FROM lop_hoc WHERE deleted_at IS NULL) AS total_classes,
                (SELECT COUNT(*) FROM lop_hoc WHERE deleted_at IS NULL AND trang_thai IN ('dang_mo', 'dang_hoc')) AS active_classes,
                (SELECT COALESCE(SUM(so_tien), 0) FROM thanh_toan WHERE trang_thai = 'thanh_cong') AS total_revenue,
                (SELECT COUNT(*) FROM hoa_don WHERE trang_thai IN ('chua_thanh_toan', 'dang_xu_ly')) AS unpaid_invoices",
            [$startOfMonth]
        ) ?: [];

        $totalStudents = (int) ($stats['total_students'] ?? 0);
        $newStudentsMonth = (int) ($stats['new_students_month'] ?? 0);
        $totalTeachers = (int) ($stats['total_teachers'] ?? 0);
        $totalCourses = (int) ($stats['total_courses'] ?? 0);
        $totalClasses = (int) ($stats['total_classes'] ?? 0);
        $activeClasses = (int) ($stats['active_classes'] ?? 0);
        $totalRevenue = (float) ($stats['total_revenue'] ?? 0);
        $unpaidInvoices = (int) ($stats['unpaid_invoices'] ?? 0);

        $monthlyRows = Database::fetchAll(
            "SELECT CONVERT(VARCHAR(7), COALESCE(thoi_gian_thanh_toan, created_at), 120) AS ym, SUM(so_tien) AS total
             FROM thanh_toan
             WHERE trang_thai = 'thanh_cong' AND created_at >= ?
             GROUP BY CONVERT(VARCHAR(7), COALESCE(thoi_gian_thanh_toan, created_at), 120)
             ORDER BY ym",
            [$sixMonthsAgo]
        );
        $monthlyMap = [];
        foreach ($monthlyRows as $row) {
            $monthlyMap[$row['ym']] = (float) $row['total'];
        }

        $revenueLabels = [];
        $revenueValues = [];
        for ($i = 5; $i >= 0; $i--) {
            $ts = strtotime(date('Y-m-01') . " -{$i} months");
            $ym = date('Y-m', $ts);
            $revenueLabels[] = 'Tháng ' . date('m/Y', $ts);
            $revenueValues[] = (float) ($monthlyMap[$ym] ?? 0);
        }

        $studentsByCourse = Database::fetchAll(
            "SELECT TOP (6) k.ten_khoa_hoc, COUNT(dk.id) AS total
             FROM khoa_hoc k
             LEFT JOIN dang_ky_khoa_hoc dk
                ON k.id = dk.khoa_hoc_id
                AND dk.deleted_at IS NULL
                AND dk.trang_thai_dang_ky IN ('cho_xu_ly', 'dang_hoat_dong', 'hoan_thanh')
             WHERE k.deleted_at IS NULL
             GROUP BY k.id, k.ten_khoa_hoc
             ORDER BY total DESC"
        );

        $upcomingSchedules = Database::fetchAll(
            "SELECT TOP (6) l.*, lh.ten_lop, gv.ho_ten AS ten_giang_vien, ph.ten_phong
             FROM lich_hoc l
             LEFT JOIN lop_hoc lh ON lh.id = l.lop_hoc_id
             LEFT JOIN giang_vien gv ON gv.id = l.giang_vien_id
             LEFT JOIN phong_hoc ph ON ph.id = l.phong_hoc_id
             WHERE l.ngay_hoc >= ? AND l.trang_thai != 'huy'
             ORDER BY l.ngay_hoc ASC, l.gio_bat_dau ASC",
            [$today]
        );

        $recentLogs = Database::fetchAll(
            'SELECT TOP (8) nk.*, u.name AS user_name
             FROM nhat_ky_he_thong nk
             LEFT JOIN users u ON u.id = nk.user_id
             ORDER BY nk.created_at DESC'
        );

        render('dashboard/admin', compact(
            'totalStudents',
            'totalTeachers',
            'totalCourses',
            'totalClasses',
            'activeClasses',
            'totalRevenue',
            'unpaidInvoices',
            'newStudentsMonth',
            'revenueLabels',
            'revenueValues',
            'studentsByCourse',
            'upcomingSchedules',
            'recentLogs'
        ));
    }

    public function staff(): void
    {
        Auth::requireAuth();
        Auth::authorizeRole(['staff', 'admin']);

        $thirtyDaysAgo = date('Y-m-d H:i:s', strtotime('-30 days'));

        $staffStats = Database::fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM hoc_vien WHERE deleted_at IS NULL AND created_at >= ?) AS new_students,
                (SELECT COUNT(*) FROM dang_ky_khoa_hoc WHERE deleted_at IS NULL AND created_at >= ?) AS new_enrollments,
                (SELECT COUNT(*) FROM hoa_don WHERE trang_thai = 'chua_thanh_toan') AS pending_invoices,
                (SELECT COUNT(*) FROM thanh_toan WHERE trang_thai = 'dang_xu_ly') AS pending_transactions,
                (SELECT COUNT(*) FROM danh_sach_cho WHERE trang_thai = 'dang_cho') AS waitlist_count",
            [$thirtyDaysAgo, $thirtyDaysAgo]
        ) ?: [];

        $newStudents = (int) ($staffStats['new_students'] ?? 0);
        $newEnrollments = (int) ($staffStats['new_enrollments'] ?? 0);
        $pendingInvoices = (int) ($staffStats['pending_invoices'] ?? 0);
        $pendingTransactions = (int) ($staffStats['pending_transactions'] ?? 0);
        $waitlistCount = (int) ($staffStats['waitlist_count'] ?? 0);

        $recentEnrollments = Database::fetchAll(
            'SELECT TOP (8) dk.*, hv.ho_ten, kh.ten_khoa_hoc
             FROM dang_ky_khoa_hoc dk
             LEFT JOIN hoc_vien hv ON hv.id = dk.hoc_vien_id
             LEFT JOIN khoa_hoc kh ON kh.id = dk.khoa_hoc_id
             WHERE dk.deleted_at IS NULL
             ORDER BY dk.ngay_dang_ky DESC'
        );

        $waitlists = Database::fetchAll(
            "SELECT TOP (8) ds.*, hv.ho_ten, kh.ten_khoa_hoc
             FROM danh_sach_cho ds
             LEFT JOIN hoc_vien hv ON hv.id = ds.hoc_vien_id
             LEFT JOIN khoa_hoc kh ON kh.id = ds.khoa_hoc_id
             WHERE ds.trang_thai = 'dang_cho'
             ORDER BY ds.thu_tu_cho ASC"
        );

        render('dashboard/staff', compact(
            'newStudents',
            'newEnrollments',
            'pendingInvoices',
            'pendingTransactions',
            'waitlistCount',
            'recentEnrollments',
            'waitlists'
        ));
    }

    public function teacher(): void
    {
        Auth::requireAuth();
        Auth::authorizeRole('teacher');

        $teacher = Auth::teacherProfile();
        if (! $teacher) {
            render('dashboard/teacher', [
                'teacher' => null,
                'assignedClasses' => [],
                'upcomingSessions' => [],
                'pendingGradingCount' => 0,
                'classStats' => ['classes' => 0, 'students' => 0, 'sessions' => 0],
            ]);
            return;
        }

        $teacherId = (int) $teacher['id'];
        $assignedClasses = Database::fetchAll(
            'SELECT lh.*, kh.ten_khoa_hoc, ph.ten_phong, COALESCE(lhvc.cnt, 0) AS lop_hoc_viens_count
             FROM lop_hoc lh
             INNER JOIN phan_cong_giang_vien pc ON pc.lop_hoc_id = lh.id
             LEFT JOIN khoa_hoc kh ON kh.id = lh.khoa_hoc_id
             LEFT JOIN phong_hoc ph ON ph.id = lh.phong_hoc_id
             LEFT JOIN (
                 SELECT lop_hoc_id, COUNT(*) AS cnt
                 FROM lop_hoc_vien
                 GROUP BY lop_hoc_id
             ) lhvc ON lhvc.lop_hoc_id = lh.id
             WHERE pc.giang_vien_id = ? AND lh.deleted_at IS NULL
             ORDER BY lh.id DESC',
            [$teacherId]
        );

        $classIds = array_column($assignedClasses, 'id');
        $today = date('Y-m-d');

        $upcomingSessions = Database::fetchAll(
            "SELECT TOP (6) bh.*, lh.ten_lop, ph.ten_phong
             FROM buoi_hoc bh
             LEFT JOIN lop_hoc lh ON lh.id = bh.lop_hoc_id
             LEFT JOIN phong_hoc ph ON ph.id = bh.phong_hoc_id
             WHERE bh.giang_vien_id = ? AND bh.ngay_hoc >= ? AND bh.trang_thai != 'da_huy'
             ORDER BY bh.ngay_hoc ASC, bh.gio_bat_dau ASC",
            [$teacherId, $today]
        );

        $pendingGradingCount = 0;
        $totalStudents = 0;
        if (! empty($classIds)) {
            $placeholders = implode(',', array_fill(0, count($classIds), '?'));
            $pendingGradingCount = (int) Database::fetchValue(
                "SELECT COUNT(*) FROM bai_tap bt
                 INNER JOIN bai_nop bn ON bt.id = bn.bai_tap_id
                 WHERE bt.lop_hoc_id IN ({$placeholders}) AND bn.is_latest = 1 AND bn.diem IS NULL",
                $classIds,
                0
            );
            $totalStudents = (int) Database::fetchValue(
                "SELECT COUNT(*) FROM lop_hoc_vien WHERE lop_hoc_id IN ({$placeholders}) AND trang_thai = 'dang_hoc'",
                $classIds,
                0
            );
        }

        render('dashboard/teacher', [
            'teacher' => $teacher,
            'assignedClasses' => $assignedClasses,
            'upcomingSessions' => $upcomingSessions,
            'pendingGradingCount' => $pendingGradingCount,
            'classStats' => [
                'classes' => count($assignedClasses),
                'students' => $totalStudents,
                'sessions' => count($upcomingSessions),
            ],
        ]);
    }

    public function student(): void
    {
        Auth::requireAuth();
        Auth::authorizeRole('student');

        $user = Auth::user();
        $student = Auth::studentProfile();

        if (! $student) {
            render('dashboard/student', [
                'student' => null,
                'enrollments' => [],
                'upcomingSchedules' => [],
                'pendingAssignments' => [],
                'results' => [],
                'notifications' => [],
            ]);
            return;
        }

        $studentId = (int) $student['id'];
        $enrollments = Database::fetchAll(
            'SELECT dk.*, kh.ten_khoa_hoc, lh.ten_lop
             FROM dang_ky_khoa_hoc dk
             LEFT JOIN khoa_hoc kh ON kh.id = dk.khoa_hoc_id
             LEFT JOIN lop_hoc_vien lhv ON lhv.dang_ky_khoa_hoc_id = dk.id
             LEFT JOIN lop_hoc lh ON lh.id = lhv.lop_hoc_id
             WHERE dk.hoc_vien_id = ? AND dk.deleted_at IS NULL
             ORDER BY dk.ngay_dang_ky DESC',
            [$studentId]
        );

        $activeClasses = Database::fetchAll(
            "SELECT lop_hoc_id FROM lop_hoc_vien WHERE hoc_vien_id = ? AND trang_thai = 'dang_hoc'",
            [$studentId]
        );
        $activeClassIds = array_column($activeClasses, 'lop_hoc_id');

        $upcomingSchedules = [];
        $pendingAssignments = [];
        if (! empty($activeClassIds)) {
            $placeholders = implode(',', array_fill(0, count($activeClassIds), '?'));
            $today = date('Y-m-d');

            $upcomingSchedules = Database::fetchAll(
                "SELECT TOP (6) l.*, lh.ten_lop, gv.ho_ten AS ten_giang_vien, ph.ten_phong
                 FROM lich_hoc l
                 LEFT JOIN lop_hoc lh ON lh.id = l.lop_hoc_id
                 LEFT JOIN giang_vien gv ON gv.id = l.giang_vien_id
                 LEFT JOIN phong_hoc ph ON ph.id = l.phong_hoc_id
                 WHERE l.lop_hoc_id IN ({$placeholders}) AND l.ngay_hoc >= ? AND l.trang_thai != 'huy'
                 ORDER BY l.ngay_hoc ASC, l.gio_bat_dau ASC",
                array_merge($activeClassIds, [$today])
            );

            $pendingAssignments = Database::fetchAll(
                "SELECT TOP (6) bt.*, lh.ten_lop
                 FROM bai_tap bt
                 LEFT JOIN lop_hoc lh ON lh.id = bt.lop_hoc_id
                 WHERE bt.lop_hoc_id IN ({$placeholders})
                   AND bt.trang_thai = 'da_giao'
                   AND NOT EXISTS (
                       SELECT 1 FROM bai_nop bn WHERE bn.bai_tap_id = bt.id AND bn.hoc_vien_id = ?
                   )
                 ORDER BY bt.han_nop ASC",
                array_merge($activeClassIds, [$studentId])
            );
        }

        $results = Database::fetchAll(
            'SELECT kq.*, lh.ten_lop, kh.ten_khoa_hoc
             FROM ket_qua_hoc_tap kq
             LEFT JOIN lop_hoc lh ON lh.id = kq.lop_hoc_id
             LEFT JOIN khoa_hoc kh ON kh.id = lh.khoa_hoc_id
             WHERE kq.hoc_vien_id = ?',
            [$studentId]
        );

        $notifications = Database::fetchAll(
            'SELECT TOP (6) tbn.*, tb.tieu_de, tb.noi_dung
             FROM thong_bao_nguoi_nhan tbn
             LEFT JOIN thong_bao tb ON tb.id = tbn.thong_bao_id
             WHERE tbn.user_id = ?
             ORDER BY tbn.created_at DESC',
            [(int) $user['id']]
        );

        render('dashboard/student', compact(
            'student',
            'enrollments',
            'upcomingSchedules',
            'pendingAssignments',
            'results',
            'notifications'
        ));
    }
}

