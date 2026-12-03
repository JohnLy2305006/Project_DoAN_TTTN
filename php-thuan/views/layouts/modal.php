<?php
$errors = flash_errors();
$pageTitle = $pageTitle ?? ($title ?? 'Biểu mẫu');
?>
<div data-modal-fragment data-modal-title="<?= e($pageTitle) ?>">
    <?php if (! empty($errors)): ?>
        <div class="alert alert-danger mb-3" role="alert">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Vui lòng kiểm tra lại dữ liệu:</div>
            <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <?= $content ?>
    <?= $scripts ?? '' ?>
</div>

