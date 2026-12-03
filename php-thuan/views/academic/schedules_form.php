<?php
$title = $isEdit ? 'Sửa lịch học' : 'Xếp lịch học';
$pageTitle = $isEdit ? 'Chỉnh sửa lịch học' : 'Xếp lịch học mới';
$breadcrumbs = [
    ['label' => 'Lịch học', 'url' => url('/dao-tao/lich-hoc')],
    ['label' => $isEdit ? 'Chỉnh sửa' : 'Xếp lịch'],
];
$actionUrl = $isEdit ? url('/dao-tao/lich-hoc/' . $schedule['id']) : url('/dao-tao/lich-hoc');
$timeSlots = app_config('time_slots', []);
$selectedClass = (int) old('lop_hoc_id', $schedule['lop_hoc_id'] ?? 0);
$selectedTeacher = (int) old('giang_vien_id', $schedule['giang_vien_id'] ?? 0);
$selectedRoom = (int) old('phong_hoc_id', $schedule['phong_hoc_id'] ?? 0);
$selectedStatus = old('trang_thai', $schedule['trang_thai'] ?? 'du_kien');
?>
<div class="saas-card p-4" style="max-width: 780px;">
    <form method="POST" action="<?= e($actionUrl) ?>" data-loading>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <?= method_field('PUT') ?>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Lớp học</label>
                <select name="lop_hoc_id" class="form-select" required>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= e((string) $c['id']) ?>" <?= $selectedClass === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['ma_lop']) ?> — <?= e($c['ten_lop']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Giảng viên</label>
                <select name="giang_vien_id" class="form-select" required>
                    <?php foreach ($teachers as $gv): ?>
                        <option value="<?= e((string) $gv['id']) ?>" <?= $selectedTeacher === (int) $gv['id'] ? 'selected' : '' ?>>
                            <?= e($gv['ma_giang_vien']) ?> — <?= e($gv['ho_ten']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Khung giờ chuẩn (chọn nhanh)</label>
                <div class="btn-group btn-group-sm w-100" role="group">
                    <?php foreach ($timeSlots as $slotKey => $slot): ?>
                        <button type="button"
                            class="btn btn-outline-primary quick-slot-btn"
                            data-start="<?= e($slot['start']) ?>"
                            data-end="<?= e($slot['end']) ?>">
                            <?= e($slotKey) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Phòng học</label>
                <select name="phong_hoc_id" class="form-select" required>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= e((string) $r['id']) ?>" <?= $selectedRoom === (int) $r['id'] ? 'selected' : '' ?>>
                            <?= e($r['ten_phong']) ?> (<?= e((string) $r['suc_chua']) ?> chỗ)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Ngày học</label>
                <input type="date" name="ngay_hoc" value="<?= e(old('ngay_hoc', $schedule['ngay_hoc'] ?? date('Y-m-d'))) ?>" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Bắt đầu</label>
                <input type="time" id="scheduleStartInput" name="gio_bat_dau" value="<?= e(old('gio_bat_dau', substr((string) ($schedule['gio_bat_dau'] ?? ''), 0, 5))) ?>" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Kết thúc</label>
                <input type="time" id="scheduleEndInput" name="gio_ket_thuc" value="<?= e(old('gio_ket_thuc', substr((string) ($schedule['gio_ket_thuc'] ?? ''), 0, 5))) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select name="trang_thai" class="form-select" required>
                    <option value="du_kien" <?= $selectedStatus === 'du_kien' ? 'selected' : '' ?>>Dự kiến</option>
                    <option value="da_dien_ra" <?= $selectedStatus === 'da_dien_ra' ? 'selected' : '' ?>>Đã diễn ra</option>
                    <option value="doi_lich" <?= $selectedStatus === 'doi_lich' ? 'selected' : '' ?>>Dời lịch</option>
                    <option value="huy" <?= $selectedStatus === 'huy' ? 'selected' : '' ?>>Hủy</option>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Chủ đề / Ghi chú</label>
                <input type="text" name="ghi_chu" value="<?= e(old('ghi_chu', $schedule['ghi_chu'] ?? '')) ?>" class="form-control">
            </div>
        </div>
        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/lich-hoc')) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang kiểm tra &amp; lưu..."><i class="bi bi-calendar-check me-1"></i>Lưu lịch học</button>
        </div>
    </form>
</div>
<?php
ob_start();
?>
<script>
(() => {
    document.querySelectorAll('.quick-slot-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('scheduleStartInput').value = btn.dataset.start;
            document.getElementById('scheduleEndInput').value = btn.dataset.end;
        });
    });
})();
</script>
<?php $scripts = ob_get_clean(); ?>

