<?php
$title = $isEdit ? 'Sửa lớp học' : 'Mở lớp học mới';
$pageTitle = $isEdit ? ('Cập nhật lớp: ' . $courseClass['ten_lop']) : 'Mở lớp học mới';
$breadcrumbs = [
    ['label' => 'Lớp học', 'url' => url('/dao-tao/lop-hoc')],
    ['label' => $isEdit ? 'Chỉnh sửa' : 'Mở lớp'],
];
$actionUrl = $isEdit ? url('/dao-tao/lop-hoc/' . $courseClass['id']) : url('/dao-tao/lop-hoc');
$timeSlots = app_config('time_slots', []);
$selectedCourse = (int) old('khoa_hoc_id', $courseClass['khoa_hoc_id'] ?? 0);
$selectedSlot = (string) old('khung_gio', $courseClass['khung_gio'] ?? '');
$selectedRoom = (int) old('phong_hoc_id', $courseClass['phong_hoc_id'] ?? 0);
$selectedStatus = old('trang_thai', $courseClass['trang_thai'] ?? 'dang_mo');
$statusOptions = [
    'du_kien' => 'Dự kiến',
    'dang_mo' => 'Đang mở',
    'dang_hoc' => 'Đang học',
    'da_ket_thuc' => 'Đã kết thúc',
    'da_huy' => 'Đã hủy',
];
?>
<div class="saas-card p-4" style="max-width: 820px;">
    <form method="POST" action="<?= e($actionUrl) ?>" data-loading>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <?= method_field('PUT') ?>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Khóa học</label>
                <select name="khoa_hoc_id" id="classCourseSelect" class="form-select" required>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= e((string) $c['id']) ?>"
                            data-group="<?= $c['trinh_do'] === 'nang_cao' ? 'NC' : 'CB' ?>"
                            <?= $selectedCourse === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['ma_khoa_hoc']) ?> — <?= e($c['ten_khoa_hoc']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Khung giờ học</label>
                <div class="input-group">
                    <select name="khung_gio" id="classSlotSelect" class="form-select">
                        <option value="">-- Chọn khung giờ --</option>
                        <?php foreach ($timeSlots as $slotKey => $slot): ?>
                            <option value="<?= e($slotKey) ?>" <?= $selectedSlot === $slotKey ? 'selected' : '' ?>><?= e($slot['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" id="applyClassCodeBtn" class="btn btn-outline-primary" title="Tạo mã LOP_CB/NC_Khung giờ">Sinh mã</button>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Mã lớp (LOP_CB/NC_Khung giờ)</label>
                <input type="text" id="classCodeInput" name="ma_lop" value="<?= e(old('ma_lop', $courseClass['ma_lop'] ?? '')) ?>" class="form-control" placeholder="VD: LOP_CB_9-11h" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Tên lớp học</label>
                <input type="text" id="classNameInput" name="ten_lop" value="<?= e(old('ten_lop', $courseClass['ten_lop'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Phòng học mặc định</label>
                <select name="phong_hoc_id" class="form-select">
                    <option value="">-- Chưa chọn --</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= e((string) $r['id']) ?>" <?= $selectedRoom === (int) $r['id'] ? 'selected' : '' ?>>
                            <?= e($r['ten_phong']) ?> (Sức chứa: <?= e((string) $r['suc_chua']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Sĩ số tối đa</label>
                <input type="number" name="si_so_toi_da" value="<?= e((string) old('si_so_toi_da', $courseClass['si_so_toi_da'] ?? 20)) ?>" class="form-control" min="1" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select name="trang_thai" class="form-select" required>
                    <?php foreach ($statusOptions as $k => $v): ?>
                        <option value="<?= e($k) ?>" <?= $selectedStatus === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Ngày bắt đầu</label>
                <input type="date" name="ngay_bat_dau" value="<?= e(old('ngay_bat_dau', $courseClass['ngay_bat_dau'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Ngày kết thúc</label>
                <input type="date" name="ngay_ket_thuc" value="<?= e(old('ngay_ket_thuc', $courseClass['ngay_ket_thuc'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Mô tả</label>
                <textarea name="mo_ta" rows="3" class="form-control"><?= e(old('mo_ta', $courseClass['mo_ta'] ?? '')) ?></textarea>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/lop-hoc')) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang lưu..."><i class="bi bi-check2 me-1"></i>Lưu lớp học</button>
        </div>
    </form>
</div>
<?php
ob_start();
?>
<script>
(() => {
    const courseSel = document.getElementById('classCourseSelect');
    const slotSel = document.getElementById('classSlotSelect');
    const codeInput = document.getElementById('classCodeInput');
    const nameInput = document.getElementById('classNameInput');
    const applyBtn = document.getElementById('applyClassCodeBtn');

    function fillClassPattern() {
        const selectedCourse = courseSel.options[courseSel.selectedIndex];
        const group = selectedCourse?.dataset?.group || 'CB';
        const slot = slotSel.value;
        if (!slot) return;

        codeInput.value = `LOP_${group}_${slot}`;
        if (!nameInput.value.trim()) {
            nameInput.value = group === 'CB'
                ? `Lớp Tin học cơ bản (${slot})`
                : `Lớp Tin học nâng cao (${slot})`;
        }
    }

    if (applyBtn) {
        applyBtn.addEventListener('click', () => {
            const selectedCourse = courseSel.options[courseSel.selectedIndex];
            const group = selectedCourse?.dataset?.group || 'CB';
            const slot = slotSel.value || '9-11h';
            slotSel.value = slot;
            codeInput.value = `LOP_${group}_${slot}`;
            nameInput.value = group === 'CB'
                ? `Lớp Tin học cơ bản (${slot})`
                : `Lớp Tin học nâng cao (${slot})`;
        });
    }

    slotSel?.addEventListener('change', () => {
        if (!codeInput.value.trim()) {
            fillClassPattern();
        }
    });
})();
</script>
<?php $scripts = ob_get_clean(); ?>

