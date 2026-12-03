<?php
$title = 'Dashboard Học viên';
$pageTitle = 'Cổng học tập Học viên';
$breadcrumbs = [['label' => 'Tổng quan học tập']];
?>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', ['title' => 'Khóa học đã đăng ký', 'value' => count($enrollments), 'icon' => 'bi-book', 'tone' => 'primary']); ?>
    </div>
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', ['title' => 'Lịch học sắp tới', 'value' => count($upcomingSchedules), 'icon' => 'bi-calendar-event', 'tone' => 'info']); ?>
    </div>
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', ['title' => 'Bài tập chưa nộp', 'value' => count($pendingAssignments), 'icon' => 'bi-file-earmark-text', 'tone' => 'warning']); ?>
    </div>
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', ['title' => 'Kết quả tổng kết', 'value' => count($results), 'icon' => 'bi-award', 'tone' => 'success']); ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="saas-card overflow-hidden">
            <div class="p-3 border-bottom"><h5 class="h6 fw-bold mb-0">Khóa học đang tham gia</h5></div>
            <?php if (empty($enrollments)): ?>
                <?php partial('components/empty_state', ['title' => 'Bạn chưa đăng ký khóa học nào', 'description' => 'Liên hệ nhân viên đào tạo để được tư vấn và đăng ký khóa học.']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead>
                            <tr><th>Khóa học</th><th>Lớp</th><th>Học phí</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrollments as $dk): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= e($dk['ten_khoa_hoc'] ?? '') ?></td>
                                    <td class="small"><?= e($dk['ten_lop'] ?? 'Đang xử lý xếp lớp') ?></td>
                                    <td>
                                        <span class="badge <?= $dk['trang_thai_thanh_toan'] === 'da_thanh_toan' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                            <?= $dk['trang_thai_thanh_toan'] === 'da_thanh_toan' ? 'Đã thanh toán' : 'Chưa thanh toán' ?>
                                        </span>
                                    </td>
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
            <div class="p-3 border-bottom"><h5 class="h6 fw-bold mb-0">Lịch học sắp tới</h5></div>
            <?php if (empty($upcomingSchedules)): ?>
                <?php partial('components/empty_state', ['title' => 'Chưa có lịch học mới', 'description' => 'Lịch học các buổi tiếp theo sẽ xuất hiện ở đây.']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead>
                            <tr><th>Lớp</th><th>Thời gian</th><th>Phòng</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingSchedules as $lich): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= e($lich['ten_lop'] ?? '') ?></td>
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
</div>

