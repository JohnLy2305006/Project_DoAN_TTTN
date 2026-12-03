<?php
$toneMap = [
    'primary' => 'bg-primary bg-opacity-10 text-primary',
    'success' => 'bg-success bg-opacity-10 text-success',
    'warning' => 'bg-warning bg-opacity-10 text-warning',
    'danger' => 'bg-danger bg-opacity-10 text-danger',
    'info' => 'bg-info bg-opacity-10 text-info',
];
$iconClass = $toneMap[$tone ?? 'primary'] ?? $toneMap['primary'];
$icon = $icon ?? 'bi-bar-chart';
?>
<div class="saas-stat-card">
    <div class="d-flex align-items-start justify-content-between gap-2">
        <div>
            <div class="text-muted small fw-medium mb-1"><?= e($title) ?></div>
            <div class="fs-4 fw-bold text-dark lh-sm"><?= e((string) $value) ?></div>
            <?php if (! empty($subtitle)): ?>
                <div class="small text-muted mt-1"><?= e($subtitle) ?></div>
            <?php endif; ?>
        </div>
        <div class="saas-stat-icon <?= e($iconClass) ?>">
            <i class="bi <?= e($icon) ?>"></i>
        </div>
    </div>
</div>

