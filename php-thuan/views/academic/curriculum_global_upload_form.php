<?php
$title = 'Upload file giáo trình';
$pageTitle = 'Upload file giáo trình bảo mật';
$breadcrumbs = [
    ['label' => 'Giáo trình', 'url' => url('/dao-tao/giao-trinh')],
    ['label' => 'Upload file giáo trình'],
];
?>
<div class="saas-card p-4" style="max-width: 720px;">
    <div class="alert alert-light border small d-flex align-items-start gap-2 mb-3">
        <i class="bi bi-shield-lock-fill text-primary fs-5 mt-1"></i>
        <div>
            <strong>Upload trực tiếp — Ai cũng có thể vào xem bảo mật:</strong>
            Không cần chọn lớp hay khóa học. Mọi tài khoản đều có thể mở xem trực tiếp, nhưng bị khóa tải file về, khóa chuột phải, khóa in và tự làm mờ khi chụp màn hình.
        </div>
    </div>

    <form method="POST" action="<?= e(url('/dao-tao/giao-trinh/upload')) ?>" enctype="multipart/form-data" data-loading>
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label small fw-semibold">Chọn file giáo trình</label>
                <input type="file" name="tep_tin" id="directCurriculumFile" class="form-control" required>
                <div class="form-text">Chấp nhận <strong>PDF</strong> và mọi định dạng tài liệu/ảnh/nén (xem trực tiếp bảo mật tốt nhất với PDF, DOCX, PPTX, TXT, PNG, JPG — tối đa 10 MB).</div>
            </div>

            <div class="col-12">
                <label class="form-label small fw-semibold">Tên giáo trình (tự điền theo tên file nếu để trống)</label>
                <input type="text" name="ten_tai_lieu" id="directCurriculumTitle" value="<?= e(old('ten_tai_lieu', '')) ?>" class="form-control" placeholder="VD: Giáo trình Tin học văn phòng">
            </div>
        </div>

        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/giao-trinh')) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang upload...">
                <i class="bi bi-cloud-arrow-up me-1"></i>Upload giáo trình
            </button>
        </div>
    </form>
</div>
<?php
ob_start();
?>
<script>
(() => {
    const fileInput = document.getElementById('directCurriculumFile');
    const titleInput = document.getElementById('directCurriculumTitle');
    if (!fileInput || !titleInput) return;

    fileInput.addEventListener('change', () => {
        if (!titleInput.value.trim() && fileInput.files && fileInput.files[0]) {
            const name = fileInput.files[0].name.replace(/\.[^/.]+$/, '');
            titleInput.value = name;
        }
    });
})();
</script>
<?php $scripts = ob_get_clean(); ?>
