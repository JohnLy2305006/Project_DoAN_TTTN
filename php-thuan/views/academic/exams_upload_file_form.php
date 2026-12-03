<?php
$title = 'Upload file câu hỏi';
$pageTitle = 'Bước 1: Upload file câu hỏi lên hệ thống';
$breadcrumbs = [
    ['label' => 'Đề kiểm tra', 'url' => url('/dao-tao/de-kiem-tra')],
    ['label' => 'Upload file câu hỏi'],
];
?>
<div class="saas-card p-4" style="max-width: 780px;">
    <div class="alert alert-light border small mb-3">
        <div class="fw-semibold mb-1"><i class="bi bi-file-earmark-arrow-up text-primary me-1"></i>Bước 1: Upload file ngân hàng câu hỏi (<strong>PDF, DOCX, DOC, XLSX, CSV, TXT, PPTX, ODT, RTF, JSON...</strong>)</div>
        <div class="text-muted mb-2">
            Sau khi upload file lên kho, bạn có thể tạo nhiều đề kiểm tra khác nhau bằng cách lấy <strong>ngẫu nhiên 40 câu</strong> từ file này với thời gian làm bài <strong>30 phút</strong>.<br>
            - Với <strong>PDF / DOCX / TXT / RTF</strong>: ghi theo dạng <code>Câu 1: ...</code>, đáp án <code>A.</code> <code>B.</code> <code>C.</code> <code>D.</code> (đánh dấu đúng bằng <code>*B.</code> hoặc dòng <code>Đáp án: B</code>).<br>
            - Với <strong>XLSX / CSV / ODS</strong>: cột <code>Nội dung câu hỏi | Đáp án A | Đáp án B | Đáp án C | Đáp án D | Đáp án đúng | Giải thích | Điểm</code>.
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(url('/dao-tao/de-kiem-tra/mau/txt')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1"></i>Tải file mẫu .TXT</a>
            <a href="<?= e(url('/dao-tao/de-kiem-tra/mau/csv')) ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-download me-1"></i>Tải file mẫu .CSV / Excel</a>
        </div>
    </div>

    <form method="POST" action="<?= e(url('/dao-tao/de-kiem-tra/upload-file')) ?>" enctype="multipart/form-data" data-loading>
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label small fw-semibold">Chọn file câu hỏi của bạn</label>
                <input type="file" name="file_de" id="bankExamFileInput" class="form-control" required>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Tên file hiển thị (tự điền theo tên file nếu bỏ trống)</label>
                <input type="text" name="ten_file" id="bankExamFileName" value="<?= e(old('ten_file', '')) ?>" class="form-control" placeholder="VD: Ngân hàng câu hỏi Tin học cơ bản">
            </div>
        </div>

        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/de-kiem-tra')) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang phân tích &amp; lưu file...">
                <i class="bi bi-cloud-arrow-up me-1"></i>Upload file lên kho
            </button>
        </div>
    </form>
</div>
<?php
ob_start();
?>
<script>
(() => {
    const inp = document.getElementById('bankExamFileInput');
    const nameInp = document.getElementById('bankExamFileName');
    if (!inp || !nameInp) return;

    inp.addEventListener('change', () => {
        if (!nameInp.value.trim() && inp.files && inp.files[0]) {
            nameInp.value = inp.files[0].name;
        }
    });
})();
</script>
<?php $scripts = ob_get_clean(); ?>

