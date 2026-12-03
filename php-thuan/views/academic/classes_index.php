<?php
$title = 'Quản lý lớp học';
$pageTitle = 'Danh sách lớp học';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/dashboard')],
    ['label' => 'Lớp học'],
];
$items = $classes['items'];
$canManage = Auth::can('classes.manage');
$statusOptions = [
    'du_kien' => 'Dự kiến',
    'dang_mo' => 'Đang mở',
    'dang_hoc' => 'Đang học',
    'da_ket_thuc' => 'Đã kết thúc',
    'da_huy' => 'Đã hủy',
];
?>
<div class="saas-card p-3 mb-4">
    <form method="GET" action="<?= e(url('/dao-tao/lop-hoc')) ?>" class="row g-2 align-items-end" data-realtime-filter>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Tìm kiếm lớp</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" value="<?= e($search) ?>" class="form-control" placeholder="Mã lớp hoặc tên lớp...">
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Trạng thái</label>
            <select name="trang_thai" class="form-select">
                <option value="">-- Tất cả --</option>
                <?php foreach ($statusOptions as $k => $v): ?>
                    <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex justify-content-md-end">
            <?php if ($canManage): ?>
                <a href="<?= e(url('/dao-tao/lop-hoc/create')) ?>" class="btn btn-primary w-100" data-modal-link><i class="bi bi-plus-lg me-1"></i>Mở lớp</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="saas-card overflow-hidden" data-filter-results>
    <?php if (empty($items)): ?>
        <?php partial('components/empty_state', ['title' => 'Chưa có lớp học']); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-saas">
                <thead>
                    <tr>
                        <th>Mã lớp</th>
                        <th>Tên lớp &amp; Khóa học</th>
                        <th>Phòng học</th>
                        <th>Sĩ số</th>
                        <th>Thời gian</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $lop): ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($lop['ma_lop']) ?></td>
                            <td>
                                <a href="<?= e(url('/dao-tao/lop-hoc/' . $lop['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($lop['ten_lop']) ?></a>
                                <div class="small text-muted">
                                    <?= e($lop['ten_khoa_hoc'] ?? '') ?>
                                    <?php if (! empty($lop['khung_gio'])): ?>
                                        · <span class="badge bg-light text-dark border"><?= e($lop['khung_gio']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="small"><?= e($lop['ten_phong'] ?? 'Chưa gán') ?></td>
                            <td>
                                <span class="badge <?= (int) $lop['official_students_count'] >= (int) $lop['si_so_toi_da'] ? 'bg-danger' : 'bg-info bg-opacity-10 text-info' ?>">
                                    <?= e((string) $lop['official_students_count']) ?> / <?= e((string) $lop['si_so_toi_da']) ?>
                                </span>
                            </td>
                            <td class="small"><?= e(format_date($lop['ngay_bat_dau'])) ?> – <?= e(format_date($lop['ngay_ket_thuc'])) ?></td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary"><?= e($lop['trang_thai']) ?></span></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('/dao-tao/lop-hoc/' . $lop['id'])) ?>" class="btn btn-sm btn-light border me-1"><i class="bi bi-eye"></i></a>
                                <?php if ($canManage): ?>
                                    <a href="<?= e(url('/dao-tao/lop-hoc/' . $lop['id'] . '/edit')) ?>" class="btn btn-sm btn-light border me-1" data-modal-link><i class="bi bi-pencil"></i></a>
                                    <form action="<?= e(url('/dao-tao/lop-hoc/' . $lop['id'])) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <?= method_field('DELETE') ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-form data-confirm-message="<?= e('Xóa lớp học ' . $lop['ten_lop'] . '?') ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            <?php partial('components/pagination', ['pagination' => $classes]); ?>
        </div>
    <?php endif; ?>
</div>

