<?php
$title = 'Chỉnh sửa đề kiểm tra';
$pageTitle = 'Cập nhật đề: ' . $exam['tieu_de'];
$breadcrumbs = [
    ['label' => 'Đề kiểm tra', 'url' => url('/dao-tao/de-kiem-tra')],
    ['label' => $exam['ma_de'], 'url' => url('/dao-tao/de-kiem-tra/' . $exam['id'])],
    ['label' => 'Chỉnh sửa'],
];
$selectedCourse = (int) old('khoa_hoc_id', $exam['khoa_hoc_id'] ?? 0);
$selectedClass = (int) old('lop_hoc_id', $exam['lop_hoc_id'] ?? 0);
$selectedStatus = old('trang_thai', $exam['trang_thai'] ?? 'nhap');
?>
<div class="saas-card p-4" style="max-width: 780px;">
    <form method="POST" action="<?= e(url('/dao-tao/de-kiem-tra/' . $exam['id'])) ?>" data-loading>
        <?= csrf_field() ?>
        <?= method_field('PUT') ?>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Mã đề</label>
                <input type="text" name="ma_de" value="<?= e(old('ma_de', $exam['ma_de'])) ?>" class="form-control" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Tiêu đề đề kiểm tra</label>
                <input type="text" name="tieu_de" value="<?= e(old('tieu_de', $exam['tieu_de'])) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Khóa học</label>
                <select name="khoa_hoc_id" class="form-select">
                    <option value="">-- Áp dụng chung --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= e((string) $c['id']) ?>" <?= $selectedCourse === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['ten_khoa_hoc']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Lớp học</label>
                <select name="lop_hoc_id" class="form-select">
                    <option value="">-- Tất cả lớp --</option>
                    <?php foreach ($classes as $cl): ?>
                        <option value="<?= e((string) $cl['id']) ?>" <?= $selectedClass === (int) $cl['id'] ? 'selected' : '' ?>>
                            <?= e($cl['ma_lop']) ?> — <?= e($cl['ten_lop']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Thời gian làm bài (phút)</label>
                <input type="number" name="thoi_gian_lam_phut" value="<?= e((string) old('thoi_gian_lam_phut', $exam['thoi_gian_lam_phut'])) ?>" class="form-control" min="1" max="300" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select name="trang_thai" class="form-select" required>
                    <option value="nhap" <?= $selectedStatus === 'nhap' ? 'selected' : '' ?>>Nháp</option>
                    <option value="da_xuat_ban" <?= $selectedStatus === 'da_xuat_ban' ? 'selected' : '' ?>>Đang mở</option>
                    <option value="da_dong" <?= $selectedStatus === 'da_dong' ? 'selected' : '' ?>>Đã đóng</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Mô tả</label>
                <textarea name="mo_ta" rows="3" class="form-control"><?= e(old('mo_ta', $exam['mo_ta'] ?? '')) ?></textarea>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/de-kiem-tra/' . $exam['id'])) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang lưu...">
                <i class="bi bi-check2 me-1"></i>Lưu thay đổi
            </button>
        </div>
    </form>
</div>

