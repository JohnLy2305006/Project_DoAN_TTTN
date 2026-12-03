<?php
$title = 'Quản lý khóa học';
$pageTitle = 'Danh sách khóa học';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/dashboard')],
    ['label' => 'Khóa học'],
];
$items = $courses['items'];
$canManage = Auth::can('courses.manage');
?>
<div class="saas-card p-3 mb-4">
    <form method="GET" action="<?= e(url('/dao-tao/khoa-hoc')) ?>" class="row g-2 align-items-end" data-realtime-filter>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Tìm kiếm</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" value="<?= e($search) ?>" class="form-control" placeholder="Mã hoặc tên khóa học...">
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Loại khóa học</label>
            <select name="loai_khoa_hoc_id" class="form-select">
                <option value="">-- Tất cả loại --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e((string) $cat['id']) ?>" <?= (string) $categoryId === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['ten_loai']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Trạng thái</label>
            <select name="trang_thai" class="form-select">
                <option value="">-- Tất cả --</option>
                <option value="dang_mo" <?= $status === 'dang_mo' ? 'selected' : '' ?>>Đang mở</option>
                <option value="nhap" <?= $status === 'nhap' ? 'selected' : '' ?>>Nháp</option>
                <option value="tam_dung" <?= $status === 'tam_dung' ? 'selected' : '' ?>>Tạm dừng</option>
                <option value="ngung_mo" <?= $status === 'ngung_mo' ? 'selected' : '' ?>>Ngưng mở</option>
            </select>
        </div>
        <div class="col-md-2 d-flex justify-content-md-end">
            <?php if ($canManage): ?>
                <a href="<?= e(url('/dao-tao/khoa-hoc/create')) ?>" class="btn btn-primary w-100" data-modal-link><i class="bi bi-plus-lg me-1"></i>Thêm</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="saas-card overflow-hidden" data-filter-results>
    <?php if (empty($items)): ?>
        <?php partial('components/empty_state', ['title' => 'Chưa có khóa học']); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-saas">
                <thead>
                    <tr>
                        <th>Mã KH</th>
                        <th>Tên khóa học</th>
                        <th>Loại</th>
                        <th>Học phí</th>
                        <th>Thời lượng</th>
                        <th>Điểm đạt</th>
                        <th>Số lớp</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $c): ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($c['ma_khoa_hoc']) ?></td>
                            <td>
                                <a href="<?= e(url('/dao-tao/khoa-hoc/' . $c['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($c['ten_khoa_hoc']) ?></a>
                                <div class="small text-muted">Trình độ: <?= e($c['trinh_do']) ?> | Sĩ số mặc định: <?= e((string) $c['si_so_toi_da_mac_dinh']) ?></div>
                            </td>
                            <td class="small"><?= e($c['ten_loai'] ?? '') ?></td>
                            <td class="fw-semibold text-primary text-nowrap"><?= e(format_money($c['hoc_phi'])) ?></td>
                            <td class="small text-nowrap"><?= e((string) $c['thoi_luong_gio']) ?>h (<?= e((string) $c['so_buoi_hoc']) ?> buổi)</td>
                            <td class="small"><?= e((string) $c['diem_dat_toi_thieu']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= e((string) $c['lop_hocs_count']) ?></span></td>
                            <td>
                                <span class="badge <?= $c['trang_thai'] === 'dang_mo' ? 'bg-success' : 'bg-secondary' ?>"><?= e($c['trang_thai']) ?></span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('/dao-tao/khoa-hoc/' . $c['id'])) ?>" class="btn btn-sm btn-light border me-1" title="Xem khóa học &amp; giáo trình"><i class="bi bi-eye"></i></a>
                                <?php if (Auth::can('curriculums.manage')): ?>
                                    <a href="<?= e(url('/dao-tao/khoa-hoc/' . $c['id'] . '/day-giao-trinh')) ?>" class="btn btn-sm btn-outline-primary me-1" title="Đẩy giáo trình bảo mật" data-modal-link><i class="bi bi-cloud-arrow-up"></i></a>
                                <?php endif; ?>
                                <?php if ($canManage): ?>
                                    <a href="<?= e(url('/dao-tao/khoa-hoc/' . $c['id'] . '/edit')) ?>" class="btn btn-sm btn-light border me-1" data-modal-link><i class="bi bi-pencil"></i></a>
                                    <form action="<?= e(url('/dao-tao/khoa-hoc/' . $c['id'])) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <?= method_field('DELETE') ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-form data-confirm-message="<?= e('Xóa khóa học ' . $c['ten_khoa_hoc'] . '?') ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            <?php partial('components/pagination', ['pagination' => $courses]); ?>
        </div>
    <?php endif; ?>
</div>

