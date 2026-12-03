<?php
$title = 'Quản lý tài khoản';
$pageTitle = 'Quản lý tài khoản người dùng';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/admin/dashboard')],
    ['label' => 'Tài khoản'],
];
$items = $users['items'];
$authId = Auth::id();
?>
<div class="saas-card p-3 mb-4">
    <form method="GET" action="<?= e(url('/admin/nguoi-dung')) ?>" class="row g-2 align-items-end" data-realtime-filter>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Tìm kiếm</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" value="<?= e($search) ?>" class="form-control" placeholder="Tên, email hoặc SĐT...">
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Vai trò</label>
            <select name="role" class="form-select">
                <option value="">-- Tất cả vai trò --</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= e($r['name']) ?>" <?= $role === $r['name'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Trạng thái</label>
            <select name="status" class="form-select">
                <option value="">-- Tất cả --</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                <option value="locked" <?= $status === 'locked' ? 'selected' : '' ?>>Đã khóa</option>
            </select>
        </div>
        <div class="col-md-2 d-flex justify-content-md-end">
            <a href="<?= e(url('/admin/nguoi-dung/tao-moi')) ?>" class="btn btn-primary w-100" data-modal-link><i class="bi bi-plus-lg me-1"></i>Tạo mới</a>
        </div>
    </form>
</div>

<div class="saas-card overflow-hidden" data-filter-results>
    <?php if (empty($items)): ?>
        <?php partial('components/empty_state', ['title' => 'Không tìm thấy tài khoản', 'description' => 'Thử thay đổi từ khóa tìm kiếm hoặc tạo tài khoản mới.']); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-saas">
                <thead>
                    <tr>
                        <th>Họ và tên</th>
                        <th>Email / SĐT</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th>Đăng nhập cuối</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $u): ?>
                        <?php $userRoles = array_filter(explode(',', (string) ($u['role_names'] ?? ''))); ?>
                        <tr>
                            <td class="fw-semibold"><?= e($u['name']) ?></td>
                            <td class="small">
                                <div><?= e($u['email']) ?></div>
                                <div class="text-muted"><?= e($u['phone'] ?: '—') ?></div>
                            </td>
                            <td>
                                <?php foreach ($userRoles as $rName): ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25"><?= e($rName) ?></span>
                                <?php endforeach; ?>
                            </td>
                            <td>
                                <?php if ($u['status'] === 'active'): ?>
                                    <span class="badge bg-success">Hoạt động</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Đã khóa</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= e(! empty($u['last_login_at']) ? format_datetime($u['last_login_at']) : 'Chưa đăng nhập') ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('/admin/nguoi-dung/' . $u['id'] . '/chinh-sua')) ?>" class="btn btn-sm btn-light border me-1" data-modal-link>
                                    <i class="bi bi-pencil"></i> Sửa
                                </a>
                                <?php if ($authId !== (int) $u['id']): ?>
                                    <form action="<?= e(url('/admin/nguoi-dung/' . $u['id'] . '/trang-thai')) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <?= method_field('PATCH') ?>
                                        <button type="button"
                                            class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                            data-confirm-form
                                            data-confirm-message="<?= e($u['status'] === 'active' ? 'Khóa tài khoản ' . $u['email'] . '?' : 'Mở khóa tài khoản ' . $u['email'] . '?') ?>">
                                            <i class="bi <?= $u['status'] === 'active' ? 'bi-lock' : 'bi-unlock' ?>"></i>
                                            <?= $u['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?>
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
            <?php partial('components/pagination', ['pagination' => $users]); ?>
        </div>
    <?php endif; ?>
</div>

