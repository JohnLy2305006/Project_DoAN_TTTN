<?php

declare(strict_types=1);

class AuditLog
{
    public static function log(
        string $action,
        string $target,
        ?int $targetId = null,
        ?array $oldData = null,
        ?array $newData = null,
        ?int $userId = null
    ): void {
        $uid = $userId ?? Auth::id();
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);

        Database::insert(
            'INSERT INTO nhat_ky_he_thong (user_id, hanh_dong, doi_tuong, doi_tuong_id, du_lieu_cu, du_lieu_moi, ip_address, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $uid,
                $action,
                $target,
                $targetId,
                $oldData !== null ? json_encode($oldData, JSON_UNESCAPED_UNICODE) : null,
                $newData !== null ? json_encode($newData, JSON_UNESCAPED_UNICODE) : null,
                $ip,
                $ua,
                date('Y-m-d H:i:s'),
            ]
        );
    }
}

