<?php
$title = 'Chi tiết giảng viên';
$pageTitle = $teacher['ho_ten'];
$breadcrumbs = [
    ['label' => 'Giảng viên', 'url' => url('/dao-tao/giang-vien')],
    ['label' => $teacher['ma_giang_vien']],
];
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="saas-card p-4">
            <span class="badge bg-primary mb-2"><?= e($teacher['ma_giang_vien']) ?></span>
            <h5 class="fw-bold mb-3"><?= e($teacher['ho_ten']) ?></h5>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Chuyên môn</span><strong><?= e($teacher['chuyen_mon']) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Trình độ</span><strong><?= e($teacher['trinh_do']) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Email</span><strong><?= e($teacher['email']) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>SĐT</span><strong><?= e($teacher['so_dien_thoai']) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Ngày vào làm</span><strong><?= e(format_date($teacher['ngay_vao_lam'])) ?></strong></li>
            </ul>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="saas-card p-4 mb-4">
            <h6 class="fw-bold mb-3">Lớp được phân công</h6>
            <?php if (empty($classes)): ?>
                <?php partial('components/empty_state', ['title' => 'Chưa có lớp được phân công']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead><tr><th>Mã lớp</th><th>Tên lớp</th><th>Khóa học</th><th>Trạng thái</th></tr></thead>
                        <tbody>
                            <?php foreach ($classes as $lop): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= e($lop['ma_lop']) ?></td>
                                    <td class="small"><a href="<?= e(url('/dao-tao/lop-hoc/' . $lop['id'])) ?>"><?= e($lop['ten_lop']) ?></a></td>
                                    <td class="small"><?= e($lop['ten_khoa_hoc'] ?? '') ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= e($lop['trang_thai']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="saas-card p-4">
            <h6 class="fw-bold mb-3">Lịch giảng dạy</h6>
            <?php if (empty($schedules)): ?>
                <?php partial('components/empty_state', ['title' => 'Chưa có lịch giảng dạy']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead><tr><th>Ngày</th><th>Giờ</th><th>Lớp</th><th>Phòng</th></tr></thead>
                        <tbody>
                            <?php foreach ($schedules as $lich): ?>
                                <tr>
                                    <td class="small"><?= e(format_date($lich['ngay_hoc'])) ?></td>
                                    <td class="small"><?= e(substr($lich['gio_bat_dau'], 0, 5)) ?>–<?= e(substr($lich['gio_ket_thuc'], 0, 5)) ?></td>
                                    <td class="small fw-semibold"><?= e($lich['ten_lop'] ?? '') ?></td>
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

