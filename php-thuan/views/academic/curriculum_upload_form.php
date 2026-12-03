<?php
$title = 'Đẩy giáo trình bảo mật';
$pageTitle = 'Đẩy giáo trình — ' . $course['ten_khoa_hoc'];
$breadcrumbs = [
    ['label' => 'Khóa học', 'url' => url('/dao-tao/khoa-hoc')],
    ['label' => $course['ma_khoa_hoc'], 'url' => url('/dao-tao/khoa-hoc/' . $course['id'])],
    ['label' => 'Đẩy giáo trình'],
];
$selectedLesson = (int) old('bai_hoc_id', 0);
?>
<div class="saas-card p-4" style="max-width: 780px;">
    <div class="alert alert-info small d-flex align-items-start gap-2 mb-3">
        <i class="bi bi-shield-lock-fill fs-5 mt-1"></i>
        <div>
            <strong>Chế độ bảo vệ giáo trình đang bật:</strong>
            Học viên chỉ có thể xem nội dung trực tiếp trên trình xem bảo mật (có watermark định danh, khóa tải file, chặn chuột phải, chặn in và làm mờ khi chụp màn hình).
        </div>
    </div>

    <form method="POST" action="<?= e(url('/dao-tao/khoa-hoc/' . $course['id'] . '/day-giao-trinh')) ?>" enctype="multipart/form-data" data-loading>
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label small fw-semibold">Tên giáo trình / Tài liệu</label>
                <input type="text" name="ten_tai_lieu" value="<?= e(old('ten_tai_lieu', '')) ?>" class="form-control" placeholder="VD: Giáo trình Tin học văn phòng - Chương 1" required>
            </div>

            <?php if (! empty($lessons)): ?>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Chọn bài học có sẵn</label>
                    <select name="bai_hoc_id" class="form-select">
                        <option value="">-- Hoặc tạo bài học mới bên cạnh --</option>
                        <?php foreach ($lessons as $ls): ?>
                            <option value="<?= e((string) $ls['id']) ?>" <?= $selectedLesson === (int) $ls['id'] ? 'selected' : '' ?>>
                                <?= e($ls['ten_chuong']) ?> › <?= e((string) $ls['thu_tu']) ?>. <?= e($ls['tieu_de']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Hoặc nhập tên bài học mới</label>
                    <input type="text" name="ten_bai_hoc_moi" value="<?= e(old('ten_bai_hoc_moi', '')) ?>" class="form-control" placeholder="Bỏ trống nếu đã chọn bài học bên trái">
                </div>
            <?php else: ?>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Tên bài học mới (khóa học chưa có bài học)</label>
                    <input type="text" name="ten_bai_hoc_moi" value="<?= e(old('ten_bai_hoc_moi', 'Bài 1: Giáo trình tổng quan')) ?>" class="form-control" required>
                </div>
            <?php endif; ?>

            <div class="col-12">
                <label class="form-label small fw-semibold">Tệp giáo trình</label>
                <input type="file" name="tep_tin" class="form-control" required>
                <div class="form-text">Chấp nhận <strong>PDF</strong> và mọi định dạng tài liệu/ảnh/nén (hỗ trợ xem trực tiếp bảo mật tốt nhất: PDF, DOCX, PPTX, TXT, PNG, JPG).</div>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/khoa-hoc/' . $course['id'])) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang đẩy giáo trình...">
                <i class="bi bi-cloud-arrow-up me-1"></i>Đẩy giáo trình
            </button>
        </div>
    </form>
</div>

