<?php
$title = 'Nhật ký hệ thống';
$pageTitle = 'Nhật ký hoạt động hệ thống';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/admin/dashboard')],
    ['label' => 'Nhật ký hệ thống'],
];
$items = $logs['items'];
?>
<div class="saas-card p-3 mb-4">
    <form method="GET" action="<?= e(url('/admin/nhat-ky-he-thong')) ?>" class="row g-2 align-items-end" data-realtime-filter>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Hành động</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="hanh_dong" value="<?= e($action) ?>" class="form-control" placeholder="VD: dang_nhap, tao_tai_khoan...">
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Đối tượng</label>
            <select name="doi_tuong" class="form-select">
                <option value="">-- Tất cả --</option>
                <?php foreach ($targets as $t): ?>
                    <option value="<?= e($t) ?>" <?= $target === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Người thực hiện</label>
            <select name="user_id" class="form-select">
                <option value="">-- Tất cả --</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= e((string) $u['id']) ?>" <?= (string) $userId === (string) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<div class="saas-card overflow-hidden" data-filter-results>
    <?php if (empty($items)): ?>
        <?php partial('components/empty_state', ['title' => 'Chưa có dữ liệu nhật ký']); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-saas">
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Người dùng</th>
                        <th>Hành động</th>
                        <th>Đối tượng</th>
                        <th>IP</th>
                        <th>Chi tiết thay đổi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $log): ?>
                        <tr>
                            <td class="small text-nowrap"><?= e(format_datetime($log['created_at'], 'd/m/Y H:i:s')) ?></td>
                            <td class="small fw-semibold"><?= e($log['user_name'] ?? 'Hệ thống') ?></td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary"><?= e($log['hanh_dong']) ?></span></td>
                            <td class="small"><?= e($log['doi_tuong']) ?><?= ! empty($log['doi_tuong_id']) ? ' #' . e((string) $log['doi_tuong_id']) : '' ?></td>
                            <td class="small text-muted"><?= e($log['ip_address'] ?? '') ?></td>
                            <td class="small">
                                <?php if (! empty($log['du_lieu_moi'])): ?>
                                    <code class="small"><?= e($log['du_lieu_moi']) ?></code>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            <?php partial('components/pagination', ['pagination' => $logs]); ?>
        </div>
    <?php endif; ?>
</div>

