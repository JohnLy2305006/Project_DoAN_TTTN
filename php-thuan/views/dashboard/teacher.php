<?php
$title = 'Dashboard Giảng viên';
$pageTitle = 'Bảng điều khiển Giảng viên';
$breadcrumbs = [['label' => 'Giảng dạy & Chấm bài']];
?>
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <?php partial('components/stat_card', ['title' => 'Lớp đang phụ trách', 'value' => $classStats['classes'], 'icon' => 'bi-easel2', 'tone' => 'primary']); ?>
    </div>
    <div class="col-sm-4">
        <?php partial('components/stat_card', ['title' => 'Tổng học viên đang dạy', 'value' => $classStats['students'], 'icon' => 'bi-people', 'tone' => 'success']); ?>
    </div>
    <div class="col-sm-4">
        <?php partial('components/stat_card', ['title' => 'Bài tập chờ chấm', 'value' => $pendingGradingCount, 'icon' => 'bi-journal-check', 'tone' => 'warning']); ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="saas-card overflow-hidden">
            <div class="p-3 border-bottom"><h5 class="h6 fw-bold mb-0">Lớp được phân công</h5></div>
            <?php if (empty($assignedClasses)): ?>
                <?php partial('components/empty_state', ['title' => 'Chưa có lớp được phân công', 'description' => 'Khi phòng đào tạo phân công lớp, danh sách sẽ hiển thị tại đây.']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead>
                            <tr><th>Mã lớp</th><th>Tên lớp</th><th>Sĩ số</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignedClasses as $lop): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= e($lop['ma_lop']) ?></td>
                                    <td class="small"><?= e($lop['ten_lop']) ?></td>
                                    <td class="small"><?= e((string) $lop['lop_hoc_viens_count']) ?> / <?= e((string) $lop['si_so_toi_da']) ?></td>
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
            <div class="p-3 border-bottom"><h5 class="h6 fw-bold mb-0">Buổi học sắp tới</h5></div>
            <?php if (empty($upcomingSessions)): ?>
                <?php partial('components/empty_state', ['title' => 'Không có buổi học sắp tới', 'description' => 'Chưa có lịch buổi học tiếp theo.']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead>
                            <tr><th>Lớp</th><th>Ngày &amp; Giờ</th><th>Trạng thái</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingSessions as $buoi): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= e($buoi['ten_lop'] ?? '') ?></td>
                                    <td class="small"><?= e(format_date($buoi['ngay_hoc'])) ?> (<?= e(substr($buoi['gio_bat_dau'], 0, 5)) ?>–<?= e(substr($buoi['gio_ket_thuc'], 0, 5)) ?>)</td>
                                    <td><span class="badge bg-secondary"><?= e($buoi['trang_thai']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

