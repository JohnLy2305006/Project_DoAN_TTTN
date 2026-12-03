<?php
$title = 'Quản lý giáo trình';
$pageTitle = 'Kho giáo trình bảo mật';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/dashboard')],
    ['label' => 'Giáo trình'],
];
$items = $materials['items'];
?>
<div class="saas-card p-3 mb-4">
    <form method="GET" action="<?= e(url('/dao-tao/giao-trinh')) ?>" class="row g-2 align-items-end" data-realtime-filter>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Tìm kiếm giáo trình</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" value="<?= e($search) ?>" class="form-control" placeholder="Gõ tên giáo trình, bài học...">
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Phạm vi / Khóa học</label>
            <select name="khoa_hoc_id" class="form-select">
                <option value="">-- Tất cả --</option>
                <option value="chung" <?= $courseId === 'chung' ? 'selected' : '' ?>>Giáo trình dùng chung</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= e((string) $c['id']) ?>" <?= (string) $courseId === (string) $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['ten_khoa_hoc']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Định dạng</label>
            <select name="loai_file" class="form-select">
                <option value="">-- Tất cả --</option>
                <option value="pdf" <?= $fileType === 'pdf' ? 'selected' : '' ?>>PDF</option>
                <option value="docx" <?= $fileType === 'docx' ? 'selected' : '' ?>>DOCX</option>
                <option value="pptx" <?= $fileType === 'pptx' ? 'selected' : '' ?>>PPTX</option>
                <option value="txt" <?= $fileType === 'txt' ? 'selected' : '' ?>>TXT</option>
                <option value="image" <?= $fileType === 'image' ? 'selected' : '' ?>>Hình ảnh</option>
            </select>
        </div>
        <?php if ($canManage): ?>
            <div class="col-md-3 d-flex justify-content-md-end">
                <a href="<?= e(url('/dao-tao/giao-trinh/upload')) ?>" class="btn btn-primary text-nowrap" data-modal-link>
                    <i class="bi bi-cloud-arrow-up me-1"></i>Upload giáo trình
                </a>
            </div>
        <?php endif; ?>
    </form>
</div>

<div class="saas-card overflow-hidden" data-filter-results>
    <?php if (empty($items)): ?>
        <?php partial('components/empty_state', [
            'title' => 'Chưa có file giáo trình nào',
            'description' => $canManage ? 'Bấm "Upload giáo trình" để tải lên giáo trình bảo mật cho học viên.' : 'Giáo trình của các khóa học sẽ hiển thị tại đây.',
        ]); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-saas">
                <thead>
                    <tr>
                        <th>Tên giáo trình</th>
                        <th>Khóa học &amp; Bài học</th>
                        <th>Định dạng</th>
                        <th>Dung lượng</th>
                        <th>Ngày đẩy</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $mat): ?>
                        <?php
                        $bytes = (int) ($mat['kich_thuoc_bytes'] ?? 0);
                        $sizeLabel = $bytes >= 1048576
                            ? number_format($bytes / 1048576, 2) . ' MB'
                            : ($bytes > 0 ? number_format(max(1, $bytes / 1024), 0) . ' KB' : '—');
                        ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('/dao-tao/tai-lieu/' . $mat['id'] . '/xem')) ?>" class="fw-semibold text-decoration-none">
                                    <i class="bi bi-shield-lock text-primary me-1"></i><?= e($mat['ten_tai_lieu']) ?>
                                </a>
                            </td>
                            <td class="small">
                                <?php if (! empty($mat['khoa_hoc_id'])): ?>
                                    <a href="<?= e(url('/dao-tao/khoa-hoc/' . $mat['khoa_hoc_id'])) ?>" class="fw-medium text-decoration-none text-dark">
                                        <?= e($mat['ten_khoa_hoc']) ?>
                                    </a>
                                    <div class="text-muted"><?= e($mat['ten_chuong']) ?> › <?= e($mat['ten_bai_hoc']) ?></div>
                                <?php else: ?>
                                    <span class="badge bg-success bg-opacity-10 text-success">Dùng chung — Ai cũng xem được</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-primary bg-opacity-10 text-primary text-uppercase">
                                    <?= e($mat['loai_nguon'] === 'lien_ket' ? 'LINK' : ($mat['loai_file'] ?: 'FILE')) ?>
                                </span>
                            </td>
                            <td class="small text-muted text-nowrap"><?= e($sizeLabel) ?></td>
                            <td class="small text-muted text-nowrap"><?= e(format_datetime($mat['created_at'] ?? null)) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('/dao-tao/tai-lieu/' . $mat['id'] . '/xem')) ?>" class="btn btn-sm btn-outline-primary me-1">
                                    <i class="bi bi-eye me-1"></i>Xem bảo mật
                                </a>
                                <?php if ($canDownload && $mat['loai_nguon'] === 'tep_tin'): ?>
                                    <a href="<?= e(url('/dao-tao/tai-lieu/' . $mat['id'] . '/tai-xuong')) ?>" class="btn btn-sm btn-light border me-1" title="Tải về (chỉ dành cho giảng viên/quản lý)">
                                        <i class="bi bi-download"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($canManage): ?>
                                    <form action="<?= e(url('/dao-tao/tai-lieu/' . $mat['id'])) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <?= method_field('DELETE') ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-form data-confirm-message="<?= e('Xóa giáo trình ' . $mat['ten_tai_lieu'] . '?') ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            <?php partial('components/pagination', ['pagination' => $materials]); ?>
        </div>
    <?php endif; ?>
</div>

