<?php
$title = 'Tạo đề ngẫu nhiên từ file';
$pageTitle = 'Bước 2: Tạo đề ngẫu nhiên 40 câu (30 phút)';
$breadcrumbs = [
    ['label' => 'Đề kiểm tra', 'url' => url('/dao-tao/de-kiem-tra')],
    ['label' => 'Tạo đề ngẫu nhiên'],
];
$selectedFile = (int) old('file_id', $selectedFileId ?? 0);
$selectedCourse = (int) old('khoa_hoc_id', 0);
$selectedClass = (int) old('lop_hoc_id', 0);
$selectedStatus = old('trang_thai', 'da_xuat_ban');
?>
<div class="saas-card p-4" style="max-width: 820px;">
    <?php if (empty($sourceFiles)): ?>
        <div class="alert alert-warning small mb-3">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Chưa có file câu hỏi nào được upload!</div>
            <div class="mb-2">Theo quy trình, bạn cần upload file câu hỏi lên hệ thống trước, sau đó mới tạo đề ngẫu nhiên 40 câu (30 phút) từ file đó.</div>
            <a href="<?= e(url('/dao-tao/de-kiem-tra/upload-file')) ?>" class="btn btn-sm btn-primary" data-modal-link>
                <i class="bi bi-cloud-arrow-up me-1"></i>Upload file câu hỏi ngay
            </a>
        </div>
    <?php else: ?>
        <div class="alert alert-light border small mb-3">
            <i class="bi bi-shuffle text-primary me-1"></i>
            Hệ thống sẽ chọn <strong>ngẫu nhiên 40 câu</strong> từ file đã upload (hoặc toàn bộ số câu nếu file có ít hơn 40 câu) với thời gian làm bài mặc định <strong>30 phút</strong>.
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('/dao-tao/de-kiem-tra/tao-tu-file')) ?>" data-loading>
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label small fw-semibold">Chọn file câu hỏi đã upload</label>
                <select name="file_id" class="form-select" required>
                    <option value="">-- Chọn file câu hỏi nguồn --</option>
                    <?php foreach ($sourceFiles as $sf): ?>
                        <option value="<?= e((string) $sf['id']) ?>" <?= $selectedFile === (int) $sf['id'] ? 'selected' : '' ?>>
                            <?= e($sf['ten_file']) ?> (<?= e((string) $sf['so_cau_hoi']) ?> câu · <?= e(strtoupper($sf['loai_file'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Mã đề kiểm tra</label>
                <input type="text" name="ma_de" value="<?= e(old('ma_de', $nextCode)) ?>" class="form-control" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Tiêu đề đề kiểm tra</label>
                <input type="text" name="tieu_de" value="<?= e(old('tieu_de', '')) ?>" class="form-control" placeholder="VD: Đề kiểm tra 40 câu — Ca sáng" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Số câu ngẫu nhiên</label>
                <input type="number" name="so_cau_ngau_nhien" value="<?= e((string) old('so_cau_ngau_nhien', 40)) ?>" class="form-control" min="1" max="200" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Thời gian (phút)</label>
                <input type="number" name="thoi_gian_lam_phut" value="<?= e((string) old('thoi_gian_lam_phut', 30)) ?>" class="form-control" min="1" max="300" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Trạng thái phát hành</label>
                <select name="trang_thai" class="form-select" required>
                    <option value="da_xuat_ban" <?= $selectedStatus === 'da_xuat_ban' ? 'selected' : '' ?>>Mở ngay cho học viên</option>
                    <option value="nhap" <?= $selectedStatus === 'nhap' ? 'selected' : '' ?>>Lưu nháp để rà soát</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Khóa học (tùy chọn)</label>
                <select name="khoa_hoc_id" class="form-select">
                    <option value="">-- Áp dụng chung --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= e((string) $c['id']) ?>" <?= $selectedCourse === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['ma_khoa_hoc']) ?> — <?= e($c['ten_khoa_hoc']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Lớp học (tùy chọn)</label>
                <select name="lop_hoc_id" class="form-select">
                    <option value="">-- Tất cả lớp --</option>
                    <?php foreach ($classes as $cl): ?>
                        <option value="<?= e((string) $cl['id']) ?>" <?= $selectedClass === (int) $cl['id'] ? 'selected' : '' ?>>
                            <?= e($cl['ma_lop']) ?> — <?= e($cl['ten_lop']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Mô tả / Hướng dẫn làm bài</label>
                <textarea name="mo_ta" rows="2" class="form-control" placeholder="Lưu ý cho học viên khi làm bài..."><?= e(old('mo_ta', '')) ?></textarea>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/de-kiem-tra')) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang bốc ngẫu nhiên câu hỏi..." <?= empty($sourceFiles) ? 'disabled' : '' ?>>
                <i class="bi bi-shuffle me-1"></i>Tạo đề ngẫu nhiên (40 câu · 30p)
            </button>
        </div>
    </form>
</div>
