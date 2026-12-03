<?php
$title = 'Quản lý phòng học';
$pageTitle = 'Danh sách phòng học';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/dashboard')],
    ['label' => 'Phòng học'],
];
$items = $rooms['items'];
$canManage = Auth::can('rooms.manage');
?>
<div class="saas-card p-3 mb-4">
    <form method="GET" action="<?= e(url('/dao-tao/phong-hoc')) ?>" class="row g-2 align-items-end" data-realtime-filter>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Tìm kiếm phòng</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" value="<?= e($search) ?>" class="form-control" placeholder="Mã phòng hoặc tên phòng...">
            </div>
        </div>
        <div class="col-md-6 d-flex gap-2 justify-content-md-end">
            <?php if ($canManage): ?>
                <a href="<?= e(url('/dao-tao/phong-hoc/create')) ?>" class="btn btn-primary" data-modal-link><i class="bi bi-plus-lg me-1"></i>Thêm phòng</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="saas-card overflow-hidden" data-filter-results>
    <?php if (empty($items)): ?>
        <?php partial('components/empty_state', ['title' => 'Chưa có phòng học']); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-saas">
                <thead>
                    <tr>
                        <th>Mã phòng</th>
                        <th>Tên phòng</th>
                        <th>Vị trí</th>
                        <th>Sức chứa</th>
                        <th>Trang thiết bị</th>
                        <th>Trạng thái</th>
                        <?php if ($canManage): ?>
                            <th class="text-end">Thao tác</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $room): ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($room['ma_phong']) ?></td>
                            <td class="fw-medium"><?= e($room['ten_phong']) ?></td>
                            <td class="small text-muted"><?= e($room['vi_tri'] ?: '—') ?></td>
                            <td><span class="badge bg-info bg-opacity-10 text-info"><?= e((string) $room['suc_chua']) ?> chỗ</span></td>
                            <td class="small"><?= e($room['trang_thiet_bi'] ?: '—') ?></td>
                            <td><span class="badge <?= $room['trang_thai'] === 'san_sang' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= e($room['trang_thai']) ?></span></td>
                            <?php if ($canManage): ?>
                                <td class="text-end text-nowrap">
                                    <a href="<?= e(url('/dao-tao/phong-hoc/' . $room['id'] . '/edit')) ?>" class="btn btn-sm btn-light border me-1" data-modal-link><i class="bi bi-pencil"></i></a>
                                    <form action="<?= e(url('/dao-tao/phong-hoc/' . $room['id'])) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <?= method_field('DELETE') ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-form data-confirm-message="<?= e('Xóa phòng ' . $room['ten_phong'] . '?') ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            <?php partial('components/pagination', ['pagination' => $rooms]); ?>
        </div>
    <?php endif; ?>
</div>

