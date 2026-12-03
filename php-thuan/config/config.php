<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');

function loadEnvFile(string $path): array
{
    if (! is_file($path)) {
        return [];
    }

    $vars = [];
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return [];
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        $vars[$key] = $val;
    }

    return $vars;
}

$rootEnv = loadEnvFile(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env');
$localEnv = loadEnvFile(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');
$env = array_merge($rootEnv, $localEnv);

return [
    'app' => [
        'name' => $env['APP_NAME'] ?? 'NewLife',
        'debug' => ($env['APP_DEBUG'] ?? 'true') === 'true',
        'timezone' => $env['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh',
    ],
    'db' => [
        // Hỗ trợ 'sqlsrv' (mặc định: SQL Server) hoặc 'mysql'
        'driver' => $env['PHP_THUAN_DB_DRIVER'] ?? 'sqlsrv',
        'host' => $env['SQLSRV_HOST'] ?? '.\\SQLEXPRESS',
        'port' => $env['SQLSRV_PORT'] ?? '',
        'database' => $env['SQLSRV_DATABASE'] ?? ($env['DB_DATABASE'] ?? 'edutech'),
        // Để trống username nếu dùng Windows Authentication (Trusted_Connection)
        'username' => $env['SQLSRV_USERNAME'] ?? '',
        'password' => $env['SQLSRV_PASSWORD'] ?? '',
        'odbc_driver' => $env['SQLSRV_ODBC_DRIVER'] ?? 'ODBC Driver 17 for SQL Server',
        'trust_server_certificate' => ($env['SQLSRV_TRUST_CERT'] ?? 'true') === 'true',
    ],
    'upload' => [
        'max_bytes' => ((int) ($env['EDUTECH_UPLOAD_MAX_KB'] ?? 10240)) * 1024,
        'allowed_mimes' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf', 'txt', 'md', 'csv', 'tsv', 'json', 'html', 'htm', 'xml', 'zip', 'rar', '7z', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'mp3', 'mp4'],
        'blocked_extensions' => ['php', 'phtml', 'php3', 'php4', 'php5', 'php8', 'phar', 'exe', 'bat', 'cmd', 'com', 'msi', 'vbs', 'ps1', 'sh', 'jsp', 'asp', 'aspx', 'cgi'],
        'materials_dir' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'materials',
        'legacy_storage_dirs' => [
            dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'private',
            dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app',
        ],
    ],
    'time_slots' => [
        '9-11h' => ['label' => '9-11h (09:00 – 11:00)', 'start' => '09:00', 'end' => '11:00'],
        '17-19h' => ['label' => '17-19h (17:00 – 19:00)', 'start' => '17:00', 'end' => '19:00'],
        '19-21h' => ['label' => '19-21h (19:00 – 21:00)', 'start' => '19:00', 'end' => '21:00'],
    ],
];
