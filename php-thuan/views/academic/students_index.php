<?php
$title = 'Quản lý học viên';
$pageTitle = 'Danh sách học viên';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/dashboard')],
    ['label' => 'Học viên'],
];
$items = $students['items'];
$canDelete = Auth::hasRole('admin') || Auth::can('students.delete');
?>
<div class="saas-card p-3 mb-4">
    <form method="GET" action="<?= e(url('/dao-tao/hoc-vien')) ?>" class="row g-2 align-items-end" data-realtime-filter>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Tìm kiếm học viên</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" value="<?= e($search) ?>" class="form-control" placeholder="Mã HV, họ tên, SĐT, email...">
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Trạng thái</label>
            <select name="trang_thai" class="form-select">
                <option value="">-- Tất cả --</option>
                <option value="hoat_dong" <?= $status === 'hoat_dong' ? 'selected' : '' ?>>Hoạt động</option>
                <option value="tam_ngung" <?= $status === 'tam_ngung' ? 'selected' : '' ?>>Tạm ngưng</option>
                <option value="da_tot_nghiep" <?= $status === 'da_tot_nghiep' ? 'selected' : '' ?>>Đã tốt nghiệp</option>
            </select>
        </div>
        <div class="col-md-3 d-flex justify-content-md-end">
            <a href="<?= e(url('/dao-tao/hoc-vien/create')) ?>" class="btn btn-primary w-100" data-modal-link><i class="bi bi-person-plus me-1"></i>Tiếp nhận HV</a>
        </div>
    </form>
</div>

<div class="saas-card overflow-hidden" data-filter-results>
    <?php if (empty($items)): ?>
        <?php partial('components/empty_state', ['title' => 'Chưa có hồ sơ học viên']); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-saas">
                <thead>
                    <tr>
                        <th>Mã HV</th>
                        <th>Họ tên</th>
                        <th>Liên hệ</th>
                        <th>Tài khoản</th>
                        <th>Ngày tạo HS</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $st): ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($st['ma_hoc_vien']) ?></td>
                            <td>
                                <a href="<?= e(url('/dao-tao/hoc-vien/' . $st['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($st['ho_ten']) ?></a>
                            </td>
                            <td class="small">
                                <div><?= e($st['so_dien_thoai']) ?></div>
                                <div class="text-muted"><?= e($st['email']) ?></div>
                            </td>
                            <td>
                                <?php if (! empty($st['user_email'])): ?>
                                    <span class="badge bg-info bg-opacity-10 text-info">Đã liên kết</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">Chưa có TK</span>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= e(format_date($st['ngay_tao_ho_so'])) ?></td>
                            <td><span class="badge <?= $st['trang_thai'] === 'hoat_dong' ? 'bg-success' : 'bg-secondary' ?>"><?= e($st['trang_thai']) ?></span></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('/dao-tao/hoc-vien/' . $st['id'])) ?>" class="btn btn-sm btn-light border me-1"><i class="bi bi-eye"></i></a>
                                <a href="<?= e(url('/dao-tao/hoc-vien/' . $st['id'] . '/edit')) ?>" class="btn btn-sm btn-light border me-1" data-modal-link><i class="bi bi-pencil"></i></a>
                                <?php if ($canDelete): ?>
                                    <form action="<?= e(url('/dao-tao/hoc-vien/' . $st['id'])) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <?= method_field('DELETE') ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-form data-confirm-message="<?= e('Xóa hồ sơ học viên ' . $st['ho_ten'] . '?') ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            <?php partial('components/pagination', ['pagination' => $students]); ?>
        </div>
    <?php endif; ?>
</div>

