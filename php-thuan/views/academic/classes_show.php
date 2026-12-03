<?php
$title = $courseClass['ten_lop'];
$pageTitle = $courseClass['ten_lop'];
$breadcrumbs = [
    ['label' => 'Lớp học', 'url' => url('/dao-tao/lop-hoc')],
    ['label' => $courseClass['ma_lop']],
];
$canManageClasses = Auth::can('classes.manage');
$canManageSchedules = Auth::can('schedules.manage');
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="saas-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="badge bg-primary"><?= e($courseClass['ma_lop']) ?></span>
                <?php if ($canManageClasses): ?>
                    <a href="<?= e(url('/dao-tao/lop-hoc/' . $courseClass['id'] . '/edit')) ?>" class="btn btn-sm btn-light border" data-modal-link><i class="bi bi-pencil"></i> Sửa</a>
                <?php endif; ?>
            </div>
            <h5 class="fw-bold mb-2"><?= e($courseClass['ten_lop']) ?></h5>
            <div class="small text-muted mb-3"><?= e($courseClass['ten_khoa_hoc'] ?? '') ?></div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Phòng mặc định</span><strong><?= e($courseClass['ten_phong'] ?? '—') ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Sĩ số chính thức</span><strong><?= e((string) $officialCount) ?> / <?= e((string) $courseClass['si_so_toi_da']) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Thời gian</span><strong><?= e(format_date($courseClass['ngay_bat_dau'])) ?> – <?= e(format_date($courseClass['ngay_ket_thuc'])) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Trạng thái</span><span class="badge bg-success"><?= e($courseClass['trang_thai']) ?></span></li>
            </ul>
        </div>

        <div class="saas-card p-4">
            <h6 class="fw-bold mb-3">Giảng viên phụ trách</h6>
            <?php foreach ($assignments as $pc): ?>
                <div class="d-flex justify-content-between align-items-center small py-2 border-bottom">
                    <div>
                        <div class="fw-semibold"><?= e($pc['ho_ten']) ?></div>
                        <div class="text-muted"><?= e($pc['vai_tro_giang_day']) ?></div>
                    </div>
                    <?php if ($canManageClasses): ?>
                        <form action="<?= e(url('/dao-tao/lop-hoc/' . $courseClass['id'] . '/phan-cong/' . $pc['teacher_id'])) ?>" method="POST">
                            <?= csrf_field() ?>
                            <?= method_field('DELETE') ?>
                            <button type="button" class="btn btn-sm btn-outline-danger py-0" data-confirm-form data-confirm-message="Gỡ giảng viên khỏi lớp?"><i class="bi bi-x"></i></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if ($canManageClasses): ?>
                <form action="<?= e(url('/dao-tao/lop-hoc/' . $courseClass['id'] . '/phan-cong')) ?>" method="POST" class="mt-3">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <select name="giang_vien_id" class="form-select form-select-sm" required>
                            <option value="">-- Chọn giảng viên --</option>
                            <?php foreach ($teachers as $gv): ?>
                                <option value="<?= e((string) $gv['id']) ?>"><?= e($gv['ma_giang_vien']) ?> — <?= e($gv['ho_ten']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <select name="vai_tro_giang_day" class="form-select form-select-sm">
                            <option value="giang_vien_chinh">Giảng viên chính</option>
                            <option value="tro_giang">Trợ giảng</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary text-nowrap">Phân công</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="saas-card p-4 mb-4">
            <h6 class="fw-bold mb-3">Danh sách học viên trong lớp (<?= e((string) count($students)) ?>)</h6>
            <?php if (empty($students)): ?>
                <?php partial('components/empty_state', ['title' => 'Chưa có học viên nào trong lớp']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead><tr><th>Mã HV</th><th>Họ tên</th><th>Ngày vào lớp</th><th>Trạng thái</th></tr></thead>
                        <tbody>
                            <?php foreach ($students as $hvLop): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= e($hvLop['ma_hoc_vien']) ?></td>
                                    <td class="small"><?= e($hvLop['ho_ten']) ?></td>
                                    <td class="small"><?= e(format_date($hvLop['ngay_vao_lop'])) ?></td>
                                    <td><span class="badge bg-success"><?= e($hvLop['trang_thai']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="saas-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Lịch học của lớp</h6>
                <?php if ($canManageSchedules): ?>
                    <a href="<?= e(url('/dao-tao/lich-hoc/create', ['lop_hoc_id' => $courseClass['id']])) ?>" class="btn btn-sm btn-primary" data-modal-link>+ Thêm lịch học</a>
                <?php endif; ?>
            </div>
            <?php if (empty($schedules)): ?>
                <?php partial('components/empty_state', ['title' => 'Chưa có lịch học']); ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead><tr><th>Ngày</th><th>Giờ</th><th>Giảng viên</th><th>Phòng</th><th>Trạng thái</th></tr></thead>
                        <tbody>
                            <?php foreach ($schedules as $lich): ?>
                                <tr>
                                    <td class="small"><?= e(format_date($lich['ngay_hoc'])) ?></td>
                                    <td class="small"><?= e(substr($lich['gio_bat_dau'], 0, 5)) ?>–<?= e(substr($lich['gio_ket_thuc'], 0, 5)) ?></td>
                                    <td class="small"><?= e($lich['ten_giang_vien'] ?? '') ?></td>
                                    <td class="small"><?= e($lich['ten_phong'] ?? '') ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= e($lich['trang_thai']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

