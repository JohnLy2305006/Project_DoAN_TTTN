<?php if (($pagination['last_page'] ?? 1) > 1): ?>
    <?php
    $current = (int) $pagination['current_page'];
    $last = (int) $pagination['last_page'];
    $basePath = current_path();
    ?>
    <nav aria-label="Phân trang" class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="small text-muted">
            Trang <?= e((string) $current) ?> / <?= e((string) $last) ?> (Tổng <?= e((string) $pagination['total']) ?> bản ghi)
        </div>
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $current <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e(url($basePath) . query_with(['page' => max(1, $current - 1)])) ?>">&laquo;</a>
            </li>
            <?php
            $start = max(1, $current - 2);
            $end = min($last, $current + 2);
            for ($p = $start; $p <= $end; $p++):
            ?>
                <li class="page-item <?= $p === $current ? 'active' : '' ?>">
                    <a class="page-link" href="<?= e(url($basePath) . query_with(['page' => $p])) ?>"><?= e((string) $p) ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $current >= $last ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e(url($basePath) . query_with(['page' => min($last, $current + 1)])) ?>">&raquo;</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

