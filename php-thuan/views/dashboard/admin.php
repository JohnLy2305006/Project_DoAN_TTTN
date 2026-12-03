<?php
$title = 'Dashboard Quản trị';
$pageTitle = 'Bảng điều khiển Quản trị viên';
$breadcrumbs = [['label' => 'Tổng quan hệ thống']];
?>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', [
            'title' => 'Tổng học viên',
            'value' => number_format($totalStudents),
            'icon' => 'bi-mortarboard',
            'tone' => 'primary',
            'subtitle' => 'Mới tháng này: ' . $newStudentsMonth,
        ]); ?>
    </div>
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', [
            'title' => 'Giảng viên & Khóa học',
            'value' => $totalTeachers . ' GV / ' . $totalCourses . ' khóa',
            'icon' => 'bi-journal-bookmark',
            'tone' => 'info',
            'subtitle' => 'Tổng lớp: ' . $totalClasses,
        ]); ?>
    </div>
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', [
            'title' => 'Lớp đang hoạt động',
            'value' => number_format($activeClasses),
            'icon' => 'bi-easel',
            'tone' => 'success',
            'subtitle' => 'Trên tổng ' . $totalClasses . ' lớp',
        ]); ?>
    </div>
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', [
            'title' => 'Doanh thu đã thu',
            'value' => format_money($totalRevenue),
            'icon' => 'bi-cash-stack',
            'tone' => 'warning',
            'subtitle' => 'Hóa đơn chưa TT: ' . $unpaidInvoices,
        ]); ?>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="saas-card p-4 h-100">
            <h5 class="h6 fw-bold mb-3">Biểu đồ doanh thu 6 tháng gần nhất</h5>
            <canvas id="adminRevenueChart" height="120"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="saas-card p-4 h-100">
            <h5 class="h6 fw-bold mb-3">Học viên đăng ký theo khóa học</h5>
            <canvas id="adminCourseChart" height="160"></canvas>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="saas-card overflow-hidden">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="h6 fw-bold mb-0">Lịch học sắp diễn ra</h5>
            </div>
            <?php if (empty($upcomingSchedules)): ?>
                <?php partial('components/empty_state', ['title' => 'Chưa có lịch học sắp tới', 'description' => 'Các buổi học mới sẽ xuất hiện tại đây.']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead>
                            <tr>
                                <th>Lớp học</th>
                                <th>Ngày &amp; Giờ</th>
                                <th>Phòng</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingSchedules as $lich): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($lich['ten_lop'] ?? '') ?></div>
                                        <div class="small text-muted"><?= e($lich['ten_giang_vien'] ?? '') ?></div>
                                    </td>
                                    <td class="small"><?= e(format_date($lich['ngay_hoc'])) ?> (<?= e(substr($lich['gio_bat_dau'], 0, 5)) ?>–<?= e(substr($lich['gio_ket_thuc'], 0, 5)) ?>)</td>
                                    <td class="small"><?= e($lich['ten_phong'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="saas-card overflow-hidden">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="h6 fw-bold mb-0">Nhật ký hoạt động gần đây</h5>
                <a href="<?= e(url('/admin/nhat-ky-he-thong')) ?>" class="btn btn-sm btn-light border">Xem tất cả</a>
            </div>
            <?php if (empty($recentLogs)): ?>
                <?php partial('components/empty_state', ['title' => 'Chưa có nhật ký', 'description' => 'Các thao tác quan trọng của người dùng sẽ được ghi tại đây.']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead>
                            <tr>
                                <th>Người thực hiện</th>
                                <th>Hành động</th>
                                <th>Thời gian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentLogs as $log): ?>
                                <tr>
                                    <td class="small fw-medium"><?= e($log['user_name'] ?? 'Hệ thống') ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= e($log['hanh_dong']) ?></span></td>
                                    <td class="small text-muted"><?= e(format_datetime($log['created_at'], 'd/m H:i')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
$courseLabels = array_column($studentsByCourse, 'ten_khoa_hoc');
$courseTotals = array_map('intval', array_column($studentsByCourse, 'total'));
ob_start();
?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const revCtx = document.getElementById('adminRevenueChart');
    if (revCtx && window.Chart) {
        new Chart(revCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($revenueLabels, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: <?= json_encode($revenueValues) ?>,
                    backgroundColor: '#DC2626',
                    borderRadius: 6
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } } }
        });
    }

    const courseCtx = document.getElementById('adminCourseChart');
    if (courseCtx && window.Chart) {
        new Chart(courseCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($courseLabels, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    data: <?= json_encode($courseTotals) ?>,
                    backgroundColor: ['#DC2626', '#EF4444', '#F97316', '#F59E0B', '#B91C1C', '#FB7185']
                }]
            },
            options: { responsive: true }
        });
    }
});
</script>
<?php $scripts = ob_get_clean(); ?>

