<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function app_config(?string $key = null, mixed $default = null): mixed
{
    global $APP_CONFIG;
    if ($key === null) {
        return $APP_CONFIG;
    }

    $segments = explode('.', $key);
    $current = $APP_CONFIG;
    foreach ($segments as $seg) {
        if (! is_array($current) || ! array_key_exists($seg, $current)) {
            return $default;
        }
        $current = $current[$seg];
    }

    return $current;
}

function base_url(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = str_replace('\\', '/', dirname($scriptName));
    $dir = rtrim($dir, '/');

    return $dir;
}

function url(string $path = '/', array $query = []): string
{
    $normalized = '/' . ltrim($path, '/');
    if ($path === '/') {
        $normalized = '/';
    }

    $full = base_url() . $normalized;
    if ($full === '') {
        $full = '/';
    }

    if (! empty($query)) {
        $filtered = array_filter($query, fn ($v) => $v !== null && $v !== '');
        if (! empty($filtered)) {
            $full .= '?' . http_build_query($filtered);
        }
    }

    return $full;
}

function asset(string $path): string
{
    $clean = ltrim($path, '/');
    $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
    $url = url('/assets/' . $clean);
    if (is_file($file)) {
        $url .= '?v=' . filemtime($file);
    }

    return $url;
}

function is_modal_request(): bool
{
    return (($_GET['modal'] ?? '') === '1')
        || (($_SERVER['HTTP_X_MODAL_REQUEST'] ?? '') === '1');
}

function is_filter_request(): bool
{
    return ($_SERVER['HTTP_X_FILTER_REQUEST'] ?? '') === '1';
}

function is_safe_upload_ext(string $ext): bool
{
    $ext = strtolower(trim($ext));
    $blocked = app_config('upload.blocked_extensions', ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'jsp', 'asp', 'aspx']);

    return $ext !== '' && ! in_array($ext, $blocked, true);
}

function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH) ?: '/';
    $base = base_url();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base)) ?: '/';
    }

    $path = '/' . trim($path, '/');

    return $path === '//' ? '/' : $path;
}

function path_starts_with(string $prefix): bool
{
    $curr = current_path();
    $prefix = '/' . trim($prefix, '/');

    return $curr === $prefix || str_starts_with($curr, $prefix . '/');
}

function redirect(string $path, array $flash = []): never
{
    foreach ($flash as $k => $v) {
        $_SESSION['_flash'][$k] = $v;
    }

    $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
        ? $path
        : url($path);

    if (is_modal_request()) {
        $hasErrors = ! empty($_SESSION['_flash']['errors']) || ! empty($_SESSION['_flash']['error']);
        if ($hasErrors) {
            if (! str_contains($target, 'modal=1')) {
                $target .= (str_contains($target, '?') ? '&' : '?') . 'modal=1';
            }
            header('Location: ' . $target);
            exit;
        }

        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'ok' => true,
            'redirect' => $target,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    header('Location: ' . $target);
    exit;
}

function redirect_back(array $flash = []): never
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer !== '') {
        foreach ($flash as $k => $v) {
            $_SESSION['_flash'][$k] = $v;
        }
        header('Location: ' . $referer);
        exit;
    }

    redirect('/', $flash);
}

function flash(string $key, mixed $default = null): mixed
{
    return $_SESSION['_flash_now'][$key] ?? $default;
}

function flash_errors(): array
{
    return $_SESSION['_flash_now']['errors'] ?? [];
}

function old(string $key, mixed $default = ''): mixed
{
    $oldInput = $_SESSION['_flash_now']['old'] ?? [];

    if (array_key_exists($key, $oldInput)) {
        return $oldInput[$key];
    }

    return $default;
}

function with_old_and_errors(array $errors, ?array $input = null): void
{
    $_SESSION['_flash']['errors'] = $errors;
    $_SESSION['_flash']['old'] = $input ?? $_POST;
}

function consume_flash(): void
{
    $_SESSION['_flash_now'] = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sessionToken = $_SESSION['_csrf_token'] ?? '';

    if (! is_string($token) || $sessionToken === '' || ! hash_equals($sessionToken, $token)) {
        abort_page(419, 'Phiên làm việc đã hết hạn hoặc CSRF token không hợp lệ. Vui lòng tải lại trang.');
    }
}

function abort_page(int $code, string $message = ''): never
{
    http_response_code($code);
    $titles = [
        403 => '403 — Không có quyền truy cập',
        404 => '404 — Không tìm thấy trang',
        419 => '419 — Phiên làm việc hết hạn',
        500 => '500 — Lỗi hệ thống',
    ];
    $title = $titles[$code] ?? "Lỗi {$code}";
    $msg = $message !== '' ? $message : $title;
    if (is_modal_request()) {
        echo '<div data-modal-fragment data-modal-title="' . e($title) . '">';
        echo '<div class="alert alert-danger mb-3" role="alert">';
        echo '<div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>' . e($title) . '</div>';
        echo '<div class="small">' . e($msg) . '</div>';
        echo '</div>';
        echo '<div class="text-end"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button></div>';
        echo '</div>';
        exit;
    }
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title) ?> — NewLife</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
        <div class="card border-0 shadow-sm p-4 text-center" style="max-width: 480px; width: 100%;">
            <div class="display-6 fw-bold text-danger mb-2"><?= e((string) $code) ?></div>
            <h1 class="h5 fw-bold mb-2"><?= e($title) ?></h1>
            <p class="text-muted small mb-4"><?= e($msg) ?></p>
            <div>
                <a href="<?= e(url('/')) ?>" class="btn btn-primary btn-sm">Quay về trang chủ</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

function render(string $view, array $data = [], ?string $layout = 'layouts/app'): void
{
    $viewFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $view) . '.php';
    if (! is_file($viewFile)) {
        abort_page(500, "Không tìm thấy view: {$view}");
    }

    extract($data, EXTR_SKIP);

    ob_start();
    require $viewFile;
    $content = ob_get_clean();

    if ($layout === 'layouts/app' && is_modal_request()) {
        $layout = 'layouts/modal';
    } elseif ($layout === 'layouts/app' && is_filter_request()) {
        $layout = null;
    }

    if ($layout !== null) {
        $layoutFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $layout) . '.php';
        if (! is_file($layoutFile)) {
            abort_page(500, "Không tìm thấy layout: {$layout}");
        }
        require $layoutFile;
    } else {
        echo $content;
    }
}

function partial(string $view, array $data = []): void
{
    $viewFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $view) . '.php';
    if (is_file($viewFile)) {
        extract($data, EXTR_SKIP);
        require $viewFile;
    }
}

function format_money(float|int|string|null $amount): string
{
    return number_format((float) ($amount ?? 0), 0, ',', '.') . ' đ';
}

function format_date(?string $value, string $format = 'd/m/Y'): string
{
    if ($value === null || $value === '') {
        return '—';
    }

    $ts = strtotime($value);

    return $ts === false ? $value : date($format, $ts);
}

function format_datetime(?string $value, string $format = 'd/m/Y H:i'): string
{
    return format_date($value, $format);
}

function paginate_query(string $countSql, string $dataSql, array $params = [], int $perPage = 12): array
{
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $total = (int) Database::fetchValue($countSql, $params, 0);
    $lastPage = max(1, (int) ceil($total / $perPage));
    if ($page > $lastPage) {
        $page = $lastPage;
    }
    $offset = ($page - 1) * $perPage;

    $items = Database::fetchAll($dataSql . " OFFSET {$offset} ROWS FETCH NEXT {$perPage} ROWS ONLY", $params);

    return [
        'items' => $items,
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $page,
        'last_page' => $lastPage,
    ];
}

function query_with(array $overrides = []): string
{
    $merged = array_merge($_GET, $overrides);
    $filtered = array_filter($merged, fn ($v) => $v !== null && $v !== '');

    return empty($filtered) ? '' : ('?' . http_build_query($filtered));
}

function day_of_week_vi(string $dateStr): string
{
    $map = [
        '1' => 'Thứ Hai',
        '2' => 'Thứ Ba',
        '3' => 'Thứ Tư',
        '4' => 'Thứ Năm',
        '5' => 'Thứ Sáu',
        '6' => 'Thứ Bảy',
        '7' => 'Chủ Nhật',
    ];
    $ts = strtotime($dateStr);

    return $ts === false ? '' : ($map[date('N', $ts)] ?? '');
}

