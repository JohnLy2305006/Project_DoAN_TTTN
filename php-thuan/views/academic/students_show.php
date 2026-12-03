<?php
$title = 'Hồ sơ học viên: ' . $student['ho_ten'];
$pageTitle = 'Chi tiết hồ sơ học viên';
$breadcrumbs = [
    ['label' => 'Học viên', 'url' => url('/dao-tao/hoc-vien')],
    ['label' => $student['ma_hoc_vien']],
];
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="saas-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="badge bg-primary"><?= e($student['ma_hoc_vien']) ?></span>
                <a href="<?= e(url('/dao-tao/hoc-vien/' . $student['id'] . '/edit')) ?>" class="btn btn-sm btn-light border" data-modal-link><i class="bi bi-pencil"></i> Sửa</a>
            </div>
            <h5 class="fw-bold mb-3"><?= e($student['ho_ten']) ?></h5>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Email</span><strong><?= e($student['email']) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>SĐT</span><strong><?= e($student['so_dien_thoai']) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Ngày sinh</span><strong><?= e(format_date($student['ngay_sinh'] ?? null)) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Địa chỉ</span><strong><?= e($student['dia_chi'] ?: '—') ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Trạng thái</span><span class="badge bg-success"><?= e($student['trang_thai']) ?></span></li>
            </ul>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="saas-card p-4 mb-4">
            <h6 class="fw-bold mb-3">Lịch sử đăng ký khóa học &amp; Lớp tham gia</h6>
            <?php if (empty($enrollments)): ?>
                <?php partial('components/empty_state', ['title' => 'Chưa có đăng ký khóa học']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead>
                            <tr><th>Mã ĐK</th><th>Khóa học</th><th>Thanh toán</th><th>Xếp lớp</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrollments as $dk): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= e($dk['ma_dang_ky']) ?></td>
                                    <td class="small"><?= e($dk['ten_khoa_hoc'] ?? '') ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= e($dk['trang_thai_thanh_toan']) ?></span></td>
                                    <td><span class="badge bg-light text-dark border"><?= e($dk['trang_thai_xep_lop']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

