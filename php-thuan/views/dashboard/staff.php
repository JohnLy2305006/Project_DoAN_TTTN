<?php
$title = 'Dashboard Nhân viên đào tạo';
$pageTitle = 'Bảng điều khiển Nhân viên đào tạo';
$breadcrumbs = [['label' => 'Tuyển sinh & Xếp lớp']];
?>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', ['title' => 'Học viên mới (30 ngày)', 'value' => number_format($newStudents), 'icon' => 'bi-person-plus', 'tone' => 'primary']); ?>
    </div>
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', ['title' => 'Đăng ký mới (30 ngày)', 'value' => number_format($newEnrollments), 'icon' => 'bi-clipboard-check', 'tone' => 'info']); ?>
    </div>
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', ['title' => 'Hóa đơn chờ thanh toán', 'value' => number_format($pendingInvoices), 'icon' => 'bi-receipt', 'tone' => 'warning', 'subtitle' => 'GD chờ xác nhận: ' . $pendingTransactions]); ?>
    </div>
    <div class="col-sm-6 col-xl-3">
        <?php partial('components/stat_card', ['title' => 'Danh sách chờ xếp lớp', 'value' => number_format($waitlistCount), 'icon' => 'bi-hourglass-split', 'tone' => 'danger']); ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="saas-card overflow-hidden">
            <div class="p-3 border-bottom"><h5 class="h6 fw-bold mb-0">Đăng ký khóa học gần đây</h5></div>
            <?php if (empty($recentEnrollments)): ?>
                <?php partial('components/empty_state'); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead>
                            <tr><th>Mã ĐK</th><th>Học viên</th><th>Khóa học</th><th>Thanh toán</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentEnrollments as $dk): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= e($dk['ma_dang_ky']) ?></td>
                                    <td class="small"><?= e($dk['ho_ten'] ?? '') ?></td>
                                    <td class="small"><?= e($dk['ten_khoa_hoc'] ?? '') ?></td>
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

    <div class="col-lg-5">
        <div class="saas-card overflow-hidden">
            <div class="p-3 border-bottom"><h5 class="h6 fw-bold mb-0">Danh sách chờ xếp lớp</h5></div>
            <?php if (empty($waitlists)): ?>
                <?php partial('components/empty_state', ['title' => 'Không có học viên đang chờ', 'description' => 'Mọi học viên đã được xếp lớp hoặc chưa có hàng chờ.']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead>
                            <tr><th>STT</th><th>Học viên</th><th>Khóa học</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($waitlists as $w): ?>
                                <tr>
                                    <td class="fw-bold">#<?= e((string) $w['thu_tu_cho']) ?></td>
                                    <td class="small"><?= e($w['ho_ten'] ?? '') ?></td>
                                    <td class="small"><?= e($w['ten_khoa_hoc'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

