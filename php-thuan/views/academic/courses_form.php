<?php
$title = $isEdit ? 'Cập nhật khóa học' : 'Tạo khóa học';
$pageTitle = $isEdit ? ('Cập nhật khóa học: ' . $course['ten_khoa_hoc']) : 'Thêm khóa học mới';
$breadcrumbs = [
    ['label' => 'Khóa học', 'url' => url('/dao-tao/khoa-hoc')],
    ['label' => $isEdit ? 'Chỉnh sửa' : 'Tạo mới'],
];
$actionUrl = $isEdit ? url('/dao-tao/khoa-hoc/' . $course['id']) : url('/dao-tao/khoa-hoc');
$selectedCat = (int) old('loai_khoa_hoc_id', $course['loai_khoa_hoc_id'] ?? 0);
$selectedLevel = old('trinh_do', $course['trinh_do'] ?? 'co_ban');
$selectedStatus = old('trang_thai', $course['trang_thai'] ?? 'dang_mo');
$allowReg = old('cho_phep_dang_ky', $course['cho_phep_dang_ky'] ?? 1);
$curMonth = (int) date('n');
?>
<div class="saas-card p-4" style="max-width: 900px;">
    <form method="POST" action="<?= e($actionUrl) ?>" data-loading>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <?= method_field('PUT') ?>
        <?php endif; ?>

        <?php if (! $isEdit): ?>
            <div class="alert alert-light border small mb-3">
                <div class="fw-semibold mb-2"><i class="bi bi-magic text-primary me-1"></i>Gợi ý sinh mã theo quy ước <code>KH_CB/NC_Tháng</code></div>
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Nhóm</label>
                        <select id="helperCourseGroup" class="form-select form-select-sm">
                            <option value="CB">CB (Tin học cơ bản)</option>
                            <option value="NC">NC (Tin học nâng cao)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Tháng khai giảng</label>
                        <select id="helperCourseMonth" class="form-select form-select-sm">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <?php $mm = str_pad((string) $m, 2, '0', STR_PAD_LEFT); ?>
                                <option value="<?= e($mm) ?>" <?= $m === $curMonth ? 'selected' : '' ?>>Tháng <?= e((string) $m) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="button" id="applyCourseCodeBtn" class="btn btn-sm btn-outline-primary w-100">Áp dụng mã &amp; tên gợi ý</button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Mã khóa học (KH_CB/NC_Tháng)</label>
                <input type="text" id="courseCodeInput" name="ma_khoa_hoc" value="<?= e(old('ma_khoa_hoc', $course['ma_khoa_hoc'] ?? '')) ?>" class="form-control" placeholder="VD: KH_CB_11" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Tên khóa học</label>
                <input type="text" id="courseNameInput" name="ten_khoa_hoc" value="<?= e(old('ten_khoa_hoc', $course['ten_khoa_hoc'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Loại khóa học</label>
                <select name="loai_khoa_hoc_id" id="courseCategorySelect" class="form-select" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e((string) $cat['id']) ?>" data-code="<?= e($cat['ma_loai']) ?>" <?= $selectedCat === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['ma_loai']) ?> — <?= e($cat['ten_loai']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Trình độ</label>
                <select name="trinh_do" id="courseLevelSelect" class="form-select" required>
                    <option value="co_ban" <?= $selectedLevel === 'co_ban' ? 'selected' : '' ?>>Cơ bản</option>
                    <option value="trung_cap" <?= $selectedLevel === 'trung_cap' ? 'selected' : '' ?>>Trung cấp</option>
                    <option value="nang_cao" <?= $selectedLevel === 'nang_cao' ? 'selected' : '' ?>>Nâng cao</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select name="trang_thai" class="form-select" required>
                    <option value="dang_mo" <?= $selectedStatus === 'dang_mo' ? 'selected' : '' ?>>Đang mở</option>
                    <option value="nhap" <?= $selectedStatus === 'nhap' ? 'selected' : '' ?>>Nháp</option>
                    <option value="tam_dung" <?= $selectedStatus === 'tam_dung' ? 'selected' : '' ?>>Tạm dừng</option>
                    <option value="ngung_mo" <?= $selectedStatus === 'ngung_mo' ? 'selected' : '' ?>>Ngưng mở</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Học phí (VNĐ)</label>
                <input type="number" name="hoc_phi" value="<?= e((string) old('hoc_phi', $course['hoc_phi'] ?? '')) ?>" class="form-control" min="0" step="1000" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Thời lượng (giờ)</label>
                <input type="number" name="thoi_luong_gio" value="<?= e((string) old('thoi_luong_gio', $course['thoi_luong_gio'] ?? 48)) ?>" class="form-control" min="1" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Số buổi học</label>
                <input type="number" name="so_buoi_hoc" value="<?= e((string) old('so_buoi_hoc', $course['so_buoi_hoc'] ?? 24)) ?>" class="form-control" min="1" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Sĩ số mặc định</label>
                <input type="number" name="si_so_toi_da_mac_dinh" value="<?= e((string) old('si_so_toi_da_mac_dinh', $course['si_so_toi_da_mac_dinh'] ?? 20)) ?>" class="form-control" min="1" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Điểm đạt tối thiểu (0–10)</label>
                <input type="number" name="diem_dat_toi_thieu" value="<?= e((string) old('diem_dat_toi_thieu', $course['diem_dat_toi_thieu'] ?? '5.00')) ?>" class="form-control" min="0" max="10" step="0.25" required>
            </div>
            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="cho_phep_dang_ky" value="1" id="choPhepDangKy" <?= ! empty($allowReg) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="choPhepDangKy">Cho phép tuyển sinh / tạo đăng ký khóa học</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Mô tả chi tiết</label>
                <textarea name="mo_ta" rows="4" class="form-control"><?= e(old('mo_ta', $course['mo_ta'] ?? '')) ?></textarea>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/khoa-hoc')) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang lưu..."><i class="bi bi-check2 me-1"></i>Lưu khóa học</button>
        </div>
    </form>
</div>
<?php
ob_start();
?>
<script>
(() => {
    const btn = document.getElementById('applyCourseCodeBtn');
    if (!btn) return;

    btn.addEventListener('click', () => {
        const group = document.getElementById('helperCourseGroup').value;
        const month = document.getElementById('helperCourseMonth').value;
        document.getElementById('courseCodeInput').value = `KH_${group}_${month}`;
        document.getElementById('courseNameInput').value = group === 'CB'
            ? `Khóa Tin học cơ bản - Tháng ${parseInt(month, 10)}`
            : `Khóa Tin học nâng cao - Tháng ${parseInt(month, 10)}`;
        document.getElementById('courseLevelSelect').value = group === 'CB' ? 'co_ban' : 'nang_cao';

        const catSelect = document.getElementById('courseCategorySelect');
        for (const opt of catSelect.options) {
            if (opt.dataset.code === group) {
                catSelect.value = opt.value;
                break;
            }
        }
    });
})();
</script>
<?php $scripts = ob_get_clean(); ?>

