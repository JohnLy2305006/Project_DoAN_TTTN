<?php
$icon = $icon ?? 'bi-inbox';
$title = $title ?? 'Chưa có dữ liệu';
$description = $description ?? 'Hiện tại chưa có bản ghi nào phù hợp với điều kiện lọc.';
?>
<div class="text-center py-5 px-3">
    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-muted mb-3" style="width: 56px; height: 56px;">
        <i class="bi <?= e($icon) ?> fs-4"></i>
    </div>
    <h6 class="fw-semibold text-dark mb-1"><?= e($title) ?></h6>
    <p class="text-muted small mb-0"><?= e($description) ?></p>
</div>

