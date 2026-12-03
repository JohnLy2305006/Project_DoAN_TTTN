<?php
$title = 'Loại khóa học';
$pageTitle = 'Quản lý loại khóa học';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/dashboard')],
    ['label' => 'Loại khóa học'],
];
$items = $categories['items'];
$canManage = Auth::can('course_categories.manage');
$groupLabels = [
    'tin_hoc_co_ban' => 'Tin học cơ bản',
    'tin_hoc_nang_cao' => 'Tin học nâng cao',
    'khac' => 'Khác',
];
?>
<div class="saas-card p-3 mb-4">
    <form method="GET" action="<?= e(url('/dao-tao/loai-khoa-hoc')) ?>" class="row g-2 align-items-end" data-realtime-filter>
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Nhóm chính</label>
            <select name="nhom_chinh" class="form-select">
                <option value="">-- Tất cả nhóm --</option>
                <option value="tin_hoc_co_ban" <?= $group === 'tin_hoc_co_ban' ? 'selected' : '' ?>>Tin học cơ bản</option>
                <option value="tin_hoc_nang_cao" <?= $group === 'tin_hoc_nang_cao' ? 'selected' : '' ?>>Tin học nâng cao</option>
                <option value="khac" <?= $group === 'khac' ? 'selected' : '' ?>>Mở rộng khác</option>
            </select>
        </div>
        <div class="col-md-7 d-flex gap-2 justify-content-md-end">
            <?php if ($canManage): ?>
                <a href="<?= e(url('/dao-tao/loai-khoa-hoc/create')) ?>" class="btn btn-primary" data-modal-link><i class="bi bi-plus-lg me-1"></i>Thêm loại khóa học</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="saas-card overflow-hidden" data-filter-results>
    <?php if (empty($items)): ?>
        <?php partial('components/empty_state', ['title' => 'Chưa có loại khóa học']); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-saas">
                <thead>
                    <tr>
                        <th>Mã loại</th>
                        <th>Tên loại khóa học</th>
                        <th>Nhóm chính</th>
                        <th>Số khóa học</th>
                        <th>Trạng thái</th>
                        <?php if ($canManage): ?>
                            <th class="text-end">Thao tác</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $cat): ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($cat['ma_loai']) ?></td>
                            <td class="fw-medium"><?= e($cat['ten_loai']) ?></td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary"><?= e($groupLabels[$cat['nhom_chinh']] ?? $cat['nhom_chinh']) ?></span></td>
                            <td><?= e((string) $cat['khoa_hocs_count']) ?></td>
                            <td>
                                <span class="badge <?= $cat['trang_thai'] === 'hoat_dong' ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= $cat['trang_thai'] === 'hoat_dong' ? 'Hoạt động' : 'Ngưng hoạt động' ?>
                                </span>
                            </td>
                            <?php if ($canManage): ?>
                                <td class="text-end text-nowrap">
                                    <a href="<?= e(url('/dao-tao/loai-khoa-hoc/' . $cat['id'] . '/edit')) ?>" class="btn btn-sm btn-light border me-1" data-modal-link><i class="bi bi-pencil"></i> Sửa</a>
                                    <form action="<?= e(url('/dao-tao/loai-khoa-hoc/' . $cat['id'])) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <?= method_field('DELETE') ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-form data-confirm-message="<?= e('Xóa loại khóa học ' . $cat['ten_loai'] . '?') ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            <?php partial('components/pagination', ['pagination' => $categories]); ?>
        </div>
    <?php endif; ?>
</div>

