<?php
$title = 'Ma trận phân quyền';
$pageTitle = 'Ma trận phân quyền theo vai trò';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/admin/dashboard')],
    ['label' => 'Phân quyền'],
];
?>
<form method="POST" action="<?= e(url('/admin/phan-quyen')) ?>" data-loading>
    <?= csrf_field() ?>
    <?= method_field('PUT') ?>

    <div class="saas-card overflow-hidden mb-3">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="small text-muted">Quyền được lưu trực tiếp vào bảng phân quyền MySQL (role_has_permissions) và kiểm tra qua PHP Auth.</span>
            <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Đang lưu...">
                <i class="bi bi-shield-check me-1"></i>Lưu ma trận phân quyền
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-saas align-middle">
                <thead>
                    <tr>
                        <th>Nhóm / Quyền hạn</th>
                        <?php foreach ($roles as $r): ?>
                            <th class="text-center text-uppercase"><?= e($r['name']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($permissions as $module => $perms): ?>
                        <tr class="table-light">
                            <td colspan="<?= 1 + count($roles) ?>" class="fw-bold small text-uppercase text-primary py-2">
                                Phân hệ: <?= e($module) ?>
                            </td>
                        </tr>
                        <?php foreach ($perms as $perm): ?>
                            <tr>
                                <td class="small fw-medium"><?= e($perm['name']) ?></td>
                                <?php foreach ($roles as $r): ?>
                                    <?php $checked = in_array($perm['name'], $rolePermMap[(int) $r['id']] ?? [], true); ?>
                                    <td class="text-center">
                                        <input type="checkbox"
                                            class="form-check-input"
                                            name="permissions[<?= e($r['name']) ?>][]"
                                            value="<?= e($perm['name']) ?>"
                                            <?= $checked ? 'checked' : '' ?>>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</form>

