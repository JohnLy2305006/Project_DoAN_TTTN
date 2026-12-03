<?php
$title = 'Quản lý giảng viên';
$pageTitle = 'Danh sách giảng viên';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/dashboard')],
    ['label' => 'Giảng viên'],
];
$items = $teachers['items'];
$canManage = Auth::hasRole('admin') || Auth::can('teachers.manage');
?>
<div class="saas-card p-3 mb-4">
    <form method="GET" action="<?= e(url('/dao-tao/giang-vien')) ?>" class="row g-2 align-items-end" data-realtime-filter>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Tìm kiếm</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" value="<?= e($search) ?>" class="form-control" placeholder="Mã GV, họ tên, chuyên môn...">
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Trạng thái</label>
            <select name="trang_thai" class="form-select">
                <option value="">-- Tất cả --</option>
                <option value="dang_cong_tac" <?= $status === 'dang_cong_tac' ? 'selected' : '' ?>>Đang công tác</option>
                <option value="tam_nghi" <?= $status === 'tam_nghi' ? 'selected' : '' ?>>Tạm nghỉ</option>
                <option value="nghi_viec" <?= $status === 'nghi_viec' ? 'selected' : '' ?>>Nghỉ việc</option>
            </select>
        </div>
        <div class="col-md-2 d-flex justify-content-md-end">
            <?php if ($canManage): ?>
                <a href="<?= e(url('/dao-tao/giang-vien/create')) ?>" class="btn btn-primary w-100" data-modal-link><i class="bi bi-plus-lg me-1"></i>Thêm GV</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="saas-card overflow-hidden" data-filter-results>
    <?php if (empty($items)): ?>
        <?php partial('components/empty_state', ['title' => 'Chưa có giảng viên']); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-saas">
                <thead>
                    <tr>
                        <th>Mã GV</th>
                        <th>Họ tên</th>
                        <th>Chuyên môn &amp; Trình độ</th>
                        <th>Liên hệ</th>
                        <th>Lớp phụ trách</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $gv): ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($gv['ma_giang_vien']) ?></td>
                            <td><a href="<?= e(url('/dao-tao/giang-vien/' . $gv['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($gv['ho_ten']) ?></a></td>
                            <td class="small">
                                <div><?= e($gv['chuyen_mon']) ?></div>
                                <div class="text-muted"><?= e($gv['trinh_do']) ?></div>
                            </td>
                            <td class="small">
                                <div><?= e($gv['so_dien_thoai']) ?></div>
                                <div class="text-muted"><?= e($gv['email']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= e((string) $gv['lop_hocs_count']) ?></span></td>
                            <td><span class="badge <?= $gv['trang_thai'] === 'dang_cong_tac' ? 'bg-success' : 'bg-secondary' ?>"><?= e($gv['trang_thai']) ?></span></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('/dao-tao/giang-vien/' . $gv['id'])) ?>" class="btn btn-sm btn-light border me-1"><i class="bi bi-eye"></i></a>
                                <?php if ($canManage): ?>
                                    <a href="<?= e(url('/dao-tao/giang-vien/' . $gv['id'] . '/edit')) ?>" class="btn btn-sm btn-light border me-1" data-modal-link><i class="bi bi-pencil"></i></a>
                                    <form action="<?= e(url('/dao-tao/giang-vien/' . $gv['id'])) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <?= method_field('DELETE') ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-form data-confirm-message="<?= e('Xóa giảng viên ' . $gv['ho_ten'] . '?') ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            <?php partial('components/pagination', ['pagination' => $teachers]); ?>
        </div>
    <?php endif; ?>
</div>

