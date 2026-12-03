<?php
$title = 'Cấu hình nghiệp vụ';
$pageTitle = 'Cấu hình nghiệp vụ hệ thống';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/admin/dashboard')],
    ['label' => 'Cấu hình nghiệp vụ'],
];
$oldSettings = old('settings', []);
?>
<form method="POST" action="<?= e(url('/admin/cau-hinh')) ?>" data-loading>
    <?= csrf_field() ?>
    <?= method_field('PUT') ?>

    <div class="row g-4">
        <?php foreach ($configs as $group => $items): ?>
            <div class="col-lg-6">
                <div class="saas-card p-4 h-100">
                    <h5 class="h6 fw-bold text-uppercase text-primary mb-3">Nhóm: <?= e($group) ?></h5>
                    <?php foreach ($items as $cfg): ?>
                        <?php $key = $cfg['khoa']; ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold"><?= e($key) ?></label>
                            <?php if ($cfg['kieu_du_lieu'] === 'boolean'): ?>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="settings[<?= e($key) ?>]" value="1" <?= ($cfg['gia_tri'] === '1') ? 'checked' : '' ?>>
                                    <label class="form-check-label small text-muted"><?= e($cfg['mo_ta'] ?? '') ?></label>
                                </div>
                            <?php else: ?>
                                <?php $val = is_array($oldSettings) && array_key_exists($key, $oldSettings) ? $oldSettings[$key] : $cfg['gia_tri']; ?>
                                <input type="<?= $cfg['kieu_du_lieu'] === 'integer' ? 'number' : 'text' ?>"
                                    name="settings[<?= e($key) ?>]"
                                    value="<?= e($val) ?>"
                                    class="form-control">
                                <?php if (! empty($cfg['mo_ta'])): ?>
                                    <div class="form-text"><?= e($cfg['mo_ta']) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="mt-4">
        <button type="submit" class="btn btn-primary" data-loading-text="Đang lưu...">
            <i class="bi bi-save me-1"></i>Lưu cấu hình
        </button>
    </div>
</form>

