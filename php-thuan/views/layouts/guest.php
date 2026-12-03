<?php
$title = $title ?? 'Đăng nhập';
$successMsg = flash('success');
$errorMsg = flash('error');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title) ?> — NewLife</title>
    <link rel="icon" type="image/png" href="<?= e(asset('logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('app.css')) ?>" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="min-vh-100 d-flex align-items-center justify-content-center p-3" style="background: linear-gradient(135deg, #FFF5F5 0%, #FFFFFF 55%, #FEE2E2 100%);">
        <div class="w-100" style="max-width: 440px;">
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center bg-white rounded-3 px-3 py-2 shadow-sm border border-danger border-opacity-10 mb-3" style="height: 60px;">
                    <img src="<?= e(asset('logo.png')) ?>" alt="NewLife" style="height: 46px; width: auto; max-width: 100%; object-fit: contain;">
                </div>
                <h1 class="h4 fw-bold text-danger mb-1">NewLife Center</h1>
                <p class="text-muted small mb-0">Hệ thống quản lý trung tâm đào tạo tin học</p>
            </div>

            <?= $content ?>

            <footer class="text-center text-muted small mt-4">
                &copy; <?= e(date('Y')) ?> NewLife Center — Hệ thống quản lý đào tạo
            </footer>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
        <?php if ($successMsg): ?>
            <div class="toast auto-show align-items-center text-bg-success border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill"></i>
                        <span><?= e($successMsg) ?></span>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
            <div class="toast auto-show align-items-center text-bg-danger border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-center gap-2">
                        <i class="bi bi-x-circle-fill"></i>
                        <span><?= e($errorMsg) ?></span>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(asset('app.js')) ?>"></script>
</body>
</html>

