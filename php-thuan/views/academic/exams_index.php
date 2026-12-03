<?php
$title = 'Quản lý đề kiểm tra';
$pageTitle = 'Ngân hàng & Đề kiểm tra';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/dashboard')],
    ['label' => 'Đề kiểm tra'],
];
$items = $exams['items'];
$statusLabels = [
    'nhap' => ['label' => 'Nháp', 'class' => 'bg-secondary'],
    'da_xuat_ban' => ['label' => 'Đang mở', 'class' => 'bg-success'],
    'da_dong' => ['label' => 'Đã đóng', 'class' => 'bg-dark'],
];
?>
<div class="saas-card p-3 mb-4">
    <form method="GET" action="<?= e(url('/dao-tao/de-kiem-tra')) ?>" class="row g-2 align-items-end" data-realtime-filter>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Tìm kiếm đề kiểm tra</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" value="<?= e($search) ?>" class="form-control" placeholder="Gõ mã đề hoặc tiêu đề để lọc ngay...">
            </div>
        </div>
        <?php if ($isManager): ?>
            <div class="col-md-6 d-flex gap-2 justify-content-md-end">
                <a href="<?= e(url('/dao-tao/de-kiem-tra/upload-file')) ?>" class="btn btn-outline-primary text-nowrap" data-modal-link>
                    <i class="bi bi-cloud-arrow-up me-1"></i>Upload file
                </a>
                <a href="<?= e(url('/dao-tao/de-kiem-tra/tao-tu-file')) ?>" class="btn btn-primary text-nowrap" data-modal-link>
                    <i class="bi bi-shuffle me-1"></i>Tạo đề 40 câu
                </a>
            </div>
        <?php endif; ?>
    </form>
</div>

<div class="saas-card overflow-hidden mb-4">
    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="h6 fw-bold mb-0"><i class="bi bi-folder2-open text-primary me-2"></i><?= $isManager ? 'Bước 1: Kho file câu hỏi đã upload' : 'Kho file câu hỏi ôn tập (Tự động tạo đề ngẫu nhiên 40 câu · 30 phút)' ?></h5>
            <div class="small text-muted">
                <?= $isManager
                    ? 'Admin/Giảng viên upload file lên kho để học viên tự động tạo đề ôn ngẫu nhiên 40 câu · 30 phút (hoặc tự tạo đề kiểm tra).'
                    : 'Chọn bất kỳ file câu hỏi nào bên dưới rồi bấm "Tạo đề ôn" — hệ thống sẽ bốc ngẫu nhiên 40 câu trong 30 phút để bạn làm bài ngay.' ?>
            </div>
        </div>
        <?php if ($isManager): ?>
            <a href="<?= e(url('/dao-tao/de-kiem-tra/upload-file')) ?>" class="btn btn-sm btn-primary" data-modal-link>
                <i class="bi bi-cloud-arrow-up me-1"></i>Upload file câu hỏi
            </a>
        <?php endif; ?>
    </div>
    <?php if (empty($sourceFiles)): ?>
        <div class="p-4 text-center text-muted small">
            <?= $isManager
                ? 'Chưa có file câu hỏi nào. Hãy bấm <strong>Upload file câu hỏi</strong> để tải file lên cho học viên tự động tạo đề ôn.'
                : 'Admin/Giảng viên chưa tải lên file câu hỏi ôn tập nào.' ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-saas">
                <thead>
                    <tr>
                        <th>Tên file câu hỏi</th>
                        <th>Định dạng</th>
                        <th>Ngân hàng câu</th>
                        <th>Ngày upload</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sourceFiles as $sf): ?>
                        <tr>
                            <td class="fw-semibold small"><i class="bi bi-file-earmark-text text-primary me-1"></i><?= e($sf['ten_file']) ?></td>
                            <td><span class="badge bg-light text-dark border text-uppercase"><?= e($sf['loai_file']) ?></span></td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary"><?= e((string) $sf['so_cau_hoi']) ?> câu</span></td>
                            <td class="small text-muted text-nowrap"><?= e(format_datetime($sf['created_at'] ?? null)) ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ($isManager): ?>
                                    <a href="<?= e(url('/dao-tao/de-kiem-tra/tao-tu-file', ['file_id' => $sf['id']])) ?>" class="btn btn-sm btn-primary me-1" data-modal-link>
                                        <i class="bi bi-shuffle me-1"></i>Tạo đề ngẫu nhiên (40 câu · 30p)
                                    </a>
                                    <form action="<?= e(url('/dao-tao/de-kiem-tra/file/' . $sf['id'])) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <?= method_field('DELETE') ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-form data-confirm-message="<?= e('Xóa file câu hỏi ' . $sf['ten_file'] . '?') ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php else: ?>
                                    <form action="<?= e(url('/dao-tao/de-kiem-tra/tu-tao-de-on')) ?>" method="POST" class="d-inline" data-loading>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="file_id" value="<?= e((string) $sf['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-primary" data-loading-text="Đang tạo đề ôn...">
                                            <i class="bi bi-shuffle me-1"></i>Tạo đề ôn (40 câu · 30p)
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="saas-card overflow-hidden" data-filter-results>
    <?php if (empty($items)): ?>
        <?php partial('components/empty_state', [
            'title' => 'Chưa có đề ôn / đề kiểm tra',
            'description' => $isManager ? 'Upload file câu hỏi ở bước 1 để học viên tự tạo đề ôn hoặc bấm Tạo đề 40 câu.' : 'Hãy bấm "Tạo đề ôn (40 câu · 30p)" ở danh sách file phía trên để bắt đầu ôn tập.',
        ]); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-saas">
                <thead>
                    <tr>
                        <th>Mã đề</th>
                        <th>Tiêu đề &amp; Khóa học</th>
                        <th>Số câu / Điểm</th>
                        <th>Thời gian</th>
                        <?php if ($isManager): ?>
                            <th>Nguồn file</th>
                            <th>Lượt làm</th>
                            <th>Trạng thái</th>
                        <?php endif; ?>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $ex): ?>
                        <?php $stInfo = $statusLabels[$ex['trang_thai']] ?? ['label' => $ex['trang_thai'], 'class' => 'bg-secondary']; ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($ex['ma_de']) ?></td>
                            <td>
                                <a href="<?= e(url('/dao-tao/de-kiem-tra/' . $ex['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($ex['tieu_de']) ?></a>
                                <?php if (! empty($ex['tao_cho_user_id'])): ?>
                                    <span class="badge bg-info bg-opacity-10 text-info ms-1">Đề ôn tự tạo</span>
                                <?php endif; ?>
                                <div class="small text-muted">
                                    <?= e($ex['ten_khoa_hoc'] ?? 'Chung') ?>
                                    <?php if (! empty($ex['ten_lop'])): ?>
                                        · Lớp: <?= e($ex['ten_lop']) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="small">
                                <span class="badge bg-primary bg-opacity-10 text-primary"><?= e((string) $ex['so_cau_hoi']) ?> câu</span>
                                <span class="text-muted ms-1">(<?= e((string) $ex['diem_toi_da']) ?> đ)</span>
                            </td>
                            <td class="small text-nowrap"><?= e((string) $ex['thoi_gian_lam_phut']) ?> phút</td>
                            <?php if ($isManager): ?>
                                <td class="small text-muted"><?= e($ex['nguon_file_ten'] ?: '—') ?></td>
                                <td class="small"><span class="badge bg-light text-dark border"><?= e((string) $ex['so_luot_lam']) ?></span></td>
                                <td><span class="badge <?= e($stInfo['class']) ?>"><?= e($stInfo['label']) ?></span></td>
                            <?php endif; ?>
                            <td class="text-end text-nowrap">
                                <?php if ($isManager): ?>
                                    <a href="<?= e(url('/dao-tao/de-kiem-tra/' . $ex['id'])) ?>" class="btn btn-sm btn-light border me-1" title="Chi tiết câu hỏi"><i class="bi bi-eye"></i></a>
                                    <a href="<?= e(url('/dao-tao/de-kiem-tra/' . $ex['id'] . '/lam-bai')) ?>" class="btn btn-sm btn-outline-primary me-1" title="Làm thử"><i class="bi bi-play-fill"></i></a>
                                    <a href="<?= e(url('/dao-tao/de-kiem-tra/' . $ex['id'] . '/edit')) ?>" class="btn btn-sm btn-light border me-1" data-modal-link title="Sửa"><i class="bi bi-pencil"></i></a>
                                    <form action="<?= e(url('/dao-tao/de-kiem-tra/' . $ex['id'])) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <?= method_field('DELETE') ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-form data-confirm-message="<?= e('Xóa đề kiểm tra ' . $ex['tieu_de'] . '?') ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php else: ?>
                                    <a href="<?= e(url('/dao-tao/de-kiem-tra/' . $ex['id'] . '/lam-bai')) ?>" class="btn btn-sm btn-primary">
                                        <i class="bi bi-pencil-square me-1"></i>Làm bài
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            <?php partial('components/pagination', ['pagination' => $exams]); ?>
        </div>
    <?php endif; ?>
</div>

