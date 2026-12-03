<?php
$currentUser = Auth::user();
$roleName = Auth::primaryRole();
$roleLabels = [
    'admin' => 'Quản trị viên',
    'staff' => 'Nhân viên đào tạo',
    'teacher' => 'Giảng viên',
    'student' => 'Học viên',
];
$unreadCount = 0;
$recentNotifications = [];
if ($currentUser) {
    $notifFeed = NotificationService::getRecentForUser((int) $currentUser['id'], 8);
    $unreadCount = (int) ($notifFeed['unread'] ?? 0);
    $recentNotifications = $notifFeed['items'] ?? [];
}
$errors = flash_errors();
$successMsg = flash('success');
$errorMsg = flash('error');
$title = $title ?? 'Bảng điều khiển';
$pageTitle = $pageTitle ?? $title;
$breadcrumbs = $breadcrumbs ?? [];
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
<body>
    <div class="edutech-sidebar-backdrop" id="edutechSidebarBackdrop"></div>

    <div class="edutech-wrapper">
        <aside class="edutech-sidebar" id="edutechSidebar">
            <div class="edutech-sidebar-brand d-flex align-items-center gap-2">
                <a href="<?= e(url('/dashboard')) ?>" class="d-inline-flex align-items-center justify-content-center flex-shrink-0 text-decoration-none" style="width: 48px; height: 38px;">
                    <img src="<?= e(asset('logo.png')) ?>" alt="NewLife" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                </a>
                <div>
                    <div class="fw-bold text-dark lh-sm">NewLife</div>
                </div>
            </div>

            <nav class="edutech-sidebar-nav">
                <div class="edutech-nav-section">Tổng quan</div>
                <a href="<?= e(url('/dashboard')) ?>" class="edutech-nav-link <?= (path_starts_with('/admin/dashboard') || path_starts_with('/nhan-vien/dashboard') || path_starts_with('/giang-vien/dashboard') || path_starts_with('/hoc-vien/dashboard')) ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Bảng điều khiển</span>
                </a>

                <div class="edutech-nav-section">Quản lý đào tạo</div>
                <?php if (Auth::can('course_categories.view')): ?>
                    <a href="<?= e(url('/dao-tao/loai-khoa-hoc')) ?>" class="edutech-nav-link <?= path_starts_with('/dao-tao/loai-khoa-hoc') ? 'active' : '' ?>">
                        <i class="bi bi-tags"></i>
                        <span>Loại khóa học</span>
                    </a>
                <?php endif; ?>
                <?php if (Auth::can('courses.view')): ?>
                    <a href="<?= e(url('/dao-tao/khoa-hoc')) ?>" class="edutech-nav-link <?= path_starts_with('/dao-tao/khoa-hoc') ? 'active' : '' ?>">
                        <i class="bi bi-journal-bookmark"></i>
                        <span>Khóa học</span>
                    </a>
                <?php endif; ?>
                <a href="<?= e(url('/dao-tao/giao-trinh')) ?>" class="edutech-nav-link <?= (path_starts_with('/dao-tao/giao-trinh') || path_starts_with('/dao-tao/tai-lieu')) ? 'active' : '' ?>">
                    <i class="bi bi-file-earmark-lock"></i>
                    <span>Giáo trình</span>
                </a>
                <?php if (Auth::can('classes.view')): ?>
                    <a href="<?= e(url('/dao-tao/lop-hoc')) ?>" class="edutech-nav-link <?= path_starts_with('/dao-tao/lop-hoc') ? 'active' : '' ?>">
                        <i class="bi bi-easel2"></i>
                        <span>Lớp học</span>
                    </a>
                <?php endif; ?>
                <?php if (Auth::can('schedules.view')): ?>
                    <a href="<?= e(url('/dao-tao/lich-hoc')) ?>" class="edutech-nav-link <?= path_starts_with('/dao-tao/lich-hoc') ? 'active' : '' ?>">
                        <i class="bi bi-calendar3"></i>
                        <span>Lịch học &amp; Giảng dạy</span>
                    </a>
                <?php endif; ?>
                <?php if (Auth::can('exams.view') || Auth::can('exams.take')): ?>
                    <a href="<?= e(url('/dao-tao/de-kiem-tra')) ?>" class="edutech-nav-link <?= path_starts_with('/dao-tao/de-kiem-tra') ? 'active' : '' ?>">
                        <i class="bi bi-file-earmark-check"></i>
                        <span>Đề ôn &amp; Kiểm tra</span>
                    </a>
                <?php endif; ?>
                <?php if (Auth::hasAnyRole(['admin', 'staff'])): ?>
                    <a href="<?= e(url('/dao-tao/hoc-vien')) ?>" class="edutech-nav-link <?= path_starts_with('/dao-tao/hoc-vien') ? 'active' : '' ?>">
                        <i class="bi bi-mortarboard"></i>
                        <span>Học viên</span>
                    </a>
                    <a href="<?= e(url('/dao-tao/giang-vien')) ?>" class="edutech-nav-link <?= path_starts_with('/dao-tao/giang-vien') ? 'active' : '' ?>">
                        <i class="bi bi-person-badge"></i>
                        <span>Giảng viên</span>
                    </a>
                    <a href="<?= e(url('/dao-tao/phong-hoc')) ?>" class="edutech-nav-link <?= path_starts_with('/dao-tao/phong-hoc') ? 'active' : '' ?>">
                        <i class="bi bi-building"></i>
                        <span>Phòng học</span>
                    </a>
                <?php endif; ?>

                <?php if (Auth::hasRole('admin')): ?>
                    <div class="edutech-nav-section">Quản trị hệ thống</div>
                    <a href="<?= e(url('/admin/nguoi-dung')) ?>" class="edutech-nav-link <?= path_starts_with('/admin/nguoi-dung') ? 'active' : '' ?>">
                        <i class="bi bi-people"></i>
                        <span>Quản lý tài khoản</span>
                    </a>
                    <a href="<?= e(url('/admin/phan-quyen')) ?>" class="edutech-nav-link <?= path_starts_with('/admin/phan-quyen') ? 'active' : '' ?>">
                        <i class="bi bi-shield-lock"></i>
                        <span>Ma trận phân quyền</span>
                    </a>
                    <a href="<?= e(url('/admin/cau-hinh')) ?>" class="edutech-nav-link <?= path_starts_with('/admin/cau-hinh') ? 'active' : '' ?>">
                        <i class="bi bi-sliders"></i>
                        <span>Cấu hình nghiệp vụ</span>
                    </a>
                    <a href="<?= e(url('/admin/nhat-ky-he-thong')) ?>" class="edutech-nav-link <?= path_starts_with('/admin/nhat-ky-he-thong') ? 'active' : '' ?>">
                        <i class="bi bi-journal-text"></i>
                        <span>Nhật ký hệ thống</span>
                    </a>
                <?php endif; ?>

                <div class="edutech-nav-section">Tài khoản</div>
                <a href="<?= e(url('/ho-so-ca-nhan')) ?>" class="edutech-nav-link <?= path_starts_with('/ho-so-ca-nhan') ? 'active' : '' ?>">
                    <i class="bi bi-person-circle"></i>
                    <span>Hồ sơ cá nhân</span>
                </a>
            </nav>

            <div class="p-3 border-top">
                <div class="d-flex align-items-center justify-content-between small text-muted">
                    <span>Vai trò:</span>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25"><?= e($roleLabels[$roleName] ?? $roleName) ?></span>
                </div>
            </div>
        </aside>

        <div class="edutech-main">
            <header class="edutech-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggleBtn" aria-label="Mở menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <div>
                        <h2 class="h6 fw-bold mb-0"><?= e($pageTitle) ?></h2>
                        <?php if (! empty($breadcrumbs)): ?>
                            <nav aria-label="breadcrumb" class="mt-1">
                                <ol class="breadcrumb mb-0" style="font-size: 0.78rem;">
                                    <?php foreach ($breadcrumbs as $bc): ?>
                                        <?php if (! empty($bc['url'])): ?>
                                            <li class="breadcrumb-item"><a href="<?= e($bc['url']) ?>"><?= e($bc['label']) ?></a></li>
                                        <?php else: ?>
                                            <li class="breadcrumb-item active"><?= e($bc['label']) ?></li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ol>
                            </nav>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <div class="dropdown">
                        <button class="btn btn-light btn-sm position-relative border" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Thông báo" id="notifBellBtn">
                            <i class="bi bi-bell"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifUnreadBadge"><?= e((string) ($unreadCount > 9 ? '9+' : $unreadCount)) ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shadow-sm p-0 overflow-hidden" style="width: 340px; max-width: 92vw;">
                            <div class="px-3 py-2 border-bottom fw-semibold small d-flex justify-content-between align-items-center gap-2 bg-white">
                                <span>Thông báo <span class="text-muted fw-normal" id="notifUnreadText">(<?= e((string) $unreadCount) ?> chưa đọc)</span></span>
                                <?php if ($unreadCount > 0): ?>
                                    <form method="POST" action="<?= e(url('/thong-bao/doc-tat-ca')) ?>" class="d-inline flex-shrink-0" id="notifMarkAllForm">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none small">Đánh dấu đã đọc</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <div class="list-group list-group-flush" style="max-height: 360px; overflow-y: auto; overflow-x: hidden;">
                                <?php if (empty($recentNotifications)): ?>
                                    <div class="p-3 text-center text-muted small">Chưa có thông báo mới.</div>
                                <?php else: ?>
                                    <?php foreach ($recentNotifications as $item): ?>
                                        <?php
                                        $isUnread = empty($item['da_doc']);
                                        $typeIcon = match ($item['loai_thong_bao'] ?? '') {
                                            'kiem_tra' => 'bi-file-earmark-check text-primary',
                                            'lich_hoc' => 'bi-calendar-event text-warning',
                                            'giao_trinh' => 'bi-journal-text text-success',
                                            default => 'bi-bell text-secondary',
                                        };
                                        ?>
                                        <a href="<?= e(url('/thong-bao/' . (int) $item['id'] . '/mo')) ?>"
                                           class="list-group-item list-group-item-action small py-2 px-3 <?= $isUnread ? 'bg-danger bg-opacity-10' : '' ?>"
                                           style="white-space: normal;">
                                            <div class="d-flex align-items-start gap-2">
                                                <i class="bi <?= e($typeIcon) ?> mt-1 flex-shrink-0"></i>
                                                <div class="flex-grow-1" style="min-width: 0; overflow-wrap: anywhere;">
                                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                                        <span class="<?= $isUnread ? 'fw-semibold text-dark' : 'fw-medium text-secondary' ?>"><?= e($item['tieu_de'] ?? '') ?></span>
                                                        <?php if ($isUnread): ?>
                                                            <span class="rounded-circle bg-danger flex-shrink-0 mt-1" style="width: 7px; height: 7px;"></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-muted mt-1" style="font-size: 0.78rem; line-height: 1.35;"><?= e($item['noi_dung'] ?? '') ?></div>
                                                    <div class="text-muted mt-1" style="font-size: 0.72rem;"><?= e(NotificationService::formatTimeAgo($item['gui_luc'] ?? $item['created_at'] ?? null)) ?></div>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="dropdown">
                        <button class="btn btn-light btn-sm border d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px; font-size: 0.78rem;">
                                <?= e(mb_strtoupper(mb_substr($currentUser['name'] ?? 'U', 0, 1))) ?>
                            </span>
                            <span class="d-none d-sm-inline fw-medium"><?= e($currentUser['name'] ?? '') ?></span>
                            <i class="bi bi-chevron-down small text-muted"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-semibold small"><?= e($currentUser['name'] ?? '') ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= e($currentUser['email'] ?? '') ?></div>
                            </li>
                            <li>
                                <a class="dropdown-item small py-2" href="<?= e(url('/ho-so-ca-nhan')) ?>">
                                    <i class="bi bi-person me-2"></i>Hồ sơ cá nhân
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form action="<?= e(url('/dang-xuat')) ?>" method="POST">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item small py-2 text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i>Đăng xuất
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <main class="edutech-content">
                <?php if (! empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Vui lòng kiểm tra lại dữ liệu:</div>
                        <ul class="mb-0 ps-3 small">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                    </div>
                <?php endif; ?>

                <?= $content ?>
            </main>

            <footer class="edutech-footer">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-danger bg-opacity-10 text-danger fw-semibold">NewLife</span>
                        <span>&copy; <?= e(date('Y')) ?> Trung tâm Đào tạo Tin học NewLife. Bảo lưu mọi quyền.</span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <a href="<?= e(url('/dashboard')) ?>" class="text-decoration-none text-muted">Bảng điều khiển</a>
                        <?php if (Auth::can('courses.view')): ?>
                            <a href="<?= e(url('/dao-tao/khoa-hoc')) ?>" class="text-decoration-none text-muted">Khóa học &amp; Giáo trình</a>
                        <?php endif; ?>
                        <a href="<?= e(url('/ho-so-ca-nhan')) ?>" class="text-decoration-none text-muted">Hồ sơ cá nhân</a>
                    </div>
                </div>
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

    <div class="modal fade" id="edutechFormModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable edutech-form-modal-dialog">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title h6 fw-bold" id="edutechFormModalTitle">Biểu mẫu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body p-4" id="edutechFormModalBody">
                    <div class="text-center py-4 text-muted small">
                        <div class="spinner-border spinner-border-sm me-2" role="status"></div>Đang tải...
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="edutechConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title h6 fw-bold"><i class="bi bi-exclamation-circle text-warning me-2"></i>Xác nhận thao tác</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0 text-secondary" id="edutechConfirmMessage">Bạn có chắc chắn muốn thực hiện thao tác này?</p>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Hủy</button>
                    <button type="button" class="btn btn-danger" id="edutechConfirmSubmit">Xác nhận</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="<?= e(asset('app.js')) ?>"></script>
    <?= $scripts ?? '' ?>
</body>
</html>

