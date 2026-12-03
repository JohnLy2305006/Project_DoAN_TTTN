<?php

declare(strict_types=1);

class NotificationService
{
    public static function sendToUsers(
        array $userIds,
        string $title,
        string $content,
        string $type = 'he_thong',
        ?string $link = null,
        ?int $creatorId = null
    ): void {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds), fn ($id) => $id > 0)));
        if (empty($ids)) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        try {
            $notifId = Database::insert(
                'INSERT INTO thong_bao (tieu_de, noi_dung, loai_thong_bao, duong_dan_lien_ket, nguoi_tao_id, gui_luc, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    mb_substr(trim($title), 0, 200),
                    trim($content),
                    mb_substr($type, 0, 60),
                    $link !== null && $link !== '' ? mb_substr($link, 0, 500) : null,
                    $creatorId,
                    $now,
                    $now,
                    $now,
                ]
            );

            foreach (array_chunk($ids, 50) as $chunk) {
                $placeholders = implode(', ', array_fill(0, count($chunk), '(?, ?, 0, ?, ?)'));
                $params = [];
                foreach ($chunk as $uid) {
                    array_push($params, $notifId, $uid, $now, $now);
                }
                Database::execute(
                    "INSERT INTO thong_bao_nguoi_nhan (thong_bao_id, user_id, da_doc, created_at, updated_at)
                     VALUES {$placeholders}",
                    $params
                );
            }
        } catch (Throwable) {
            // Không chặn luồng nghiệp vụ chính nếu bảng thông báo chưa sẵn sàng
        }
    }

    public static function sendToRoles(
        array $roles,
        string $title,
        string $content,
        string $type = 'he_thong',
        ?string $link = null,
        ?int $creatorId = null
    ): void {
        $roles = array_values(array_filter(array_map('trim', $roles)));
        if (empty($roles)) {
            return;
        }
        try {
            $placeholders = implode(', ', array_fill(0, count($roles), '?'));
            $rows = Database::fetchAll(
                "SELECT DISTINCT u.id
                 FROM users u
                 INNER JOIN role_user ru ON ru.user_id = u.id
                 INNER JOIN roles r ON r.id = ru.role_id
                 WHERE u.deleted_at IS NULL AND u.trang_thai = N'hoat_dong' AND r.name IN ({$placeholders})",
                $roles
            );
            $userIds = array_map(fn ($r) => (int) $r['id'], $rows);
            self::sendToUsers($userIds, $title, $content, $type, $link, $creatorId);
        } catch (Throwable) {
        }
    }

    public static function getRecentForUser(int $userId, int $limit = 8): array
    {
        if ($userId <= 0) {
            return ['unread' => 0, 'items' => []];
        }

        self::ensureInitialNotificationsForUser($userId);

        try {
            $limit = max(1, min(20, $limit));
            $items = Database::fetchAll(
                "SELECT TOP ({$limit}) tbn.id, tbn.thong_bao_id, tbn.da_doc, tbn.created_at,
                        tb.tieu_de, tb.noi_dung, tb.loai_thong_bao, tb.duong_dan_lien_ket, tb.gui_luc,
                        SUM(CASE WHEN tbn.da_doc = 0 THEN 1 ELSE 0 END) OVER() AS unread_total
                 FROM thong_bao_nguoi_nhan tbn
                 INNER JOIN thong_bao tb ON tb.id = tbn.thong_bao_id
                 WHERE tbn.user_id = ?
                 ORDER BY tbn.da_doc ASC, tbn.created_at DESC, tbn.id DESC",
                [$userId]
            );
            $unread = (int) ($items[0]['unread_total'] ?? 0);

            return [
                'unread' => $unread,
                'items' => $items,
            ];
        } catch (Throwable) {
            return ['unread' => 0, 'items' => []];
        }
    }

    public static function markReadAndGetLink(int $recipientId, int $userId): ?string
    {
        $row = Database::fetchOne(
            'SELECT TOP (1) tbn.id, tbn.da_doc, tb.duong_dan_lien_ket
             FROM thong_bao_nguoi_nhan tbn
             INNER JOIN thong_bao tb ON tb.id = tbn.thong_bao_id
             WHERE tbn.id = ? AND tbn.user_id = ?',
            [$recipientId, $userId]
        );
        if (! $row) {
            return null;
        }
        if (empty($row['da_doc'])) {
            $now = date('Y-m-d H:i:s');
            Database::execute(
                'UPDATE thong_bao_nguoi_nhan SET da_doc = 1, doc_luc = ?, updated_at = ? WHERE id = ? AND user_id = ?',
                [$now, $now, $recipientId, $userId]
            );
        }

        $link = trim((string) ($row['duong_dan_lien_ket'] ?? ''));
        return $link !== '' ? $link : '/dashboard';
    }

    public static function markAllRead(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        $now = date('Y-m-d H:i:s');
        return Database::execute(
            'UPDATE thong_bao_nguoi_nhan SET da_doc = 1, doc_luc = ?, updated_at = ? WHERE user_id = ? AND da_doc = 0',
            [$now, $now, $userId]
        );
    }

    public static function formatTimeAgo(?string $datetime): string
    {
        if (empty($datetime)) {
            return '';
        }
        $ts = strtotime($datetime);
        if ($ts === false) {
            return '';
        }
        $diff = max(0, time() - $ts);
        if ($diff < 60) {
            return 'Vừa xong';
        }
        if ($diff < 3600) {
            return intdiv($diff, 60) . ' phút trước';
        }
        if ($diff < 86400) {
            return intdiv($diff, 3600) . ' giờ trước';
        }
        return date('d/m/Y H:i', $ts);
    }

    private static function ensureInitialNotificationsForUser(int $userId): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && ! empty($_SESSION['_notif_synced'][$userId])) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_notif_synced'][$userId] = true;
        }

        try {
            $existing = (int) Database::fetchValue(
                'SELECT COUNT(*) FROM thong_bao_nguoi_nhan WHERE user_id = ?',
                [$userId],
                0
            );
            if ($existing > 0) {
                return;
            }

            $latestExam = Database::fetchOne(
                "SELECT TOP (1) id, ma_de, tieu_de FROM de_kiem_tra WHERE deleted_at IS NULL AND trang_thai = N'da_xuat_ban' AND tao_cho_user_id IS NULL ORDER BY id DESC"
            );
            if ($latestExam) {
                self::sendToUsers(
                    [$userId],
                    'Đề kiểm tra đang mở: ' . $latestExam['ma_de'],
                    $latestExam['tieu_de'] . ' (thang điểm 10, 30 phút).',
                    'kiem_tra',
                    '/dao-tao/de-kiem-tra/' . (int) $latestExam['id'] . '/lam-bai'
                );
            }

            $today = date('Y-m-d');
            $nextWeek = date('Y-m-d', strtotime('+7 days'));
            $upcomingCount = (int) Database::fetchValue(
                'SELECT COUNT(*) FROM lich_hoc WHERE ngay_hoc BETWEEN ? AND ?',
                [$today, $nextWeek],
                0
            );
            if ($upcomingCount > 0) {
                self::sendToUsers(
                    [$userId],
                    'Lịch học sắp tới trong 7 ngày',
                    "Hiện có {$upcomingCount} buổi học được xếp lịch trong 7 ngày tới.",
                    'lich_hoc',
                    '/dao-tao/lich-hoc'
                );
            }

            $latestMaterial = Database::fetchOne('SELECT TOP (1) id, ten_tai_lieu FROM tai_lieu ORDER BY id DESC');
            if ($latestMaterial) {
                self::sendToUsers(
                    [$userId],
                    'Giáo trình mới cập nhật',
                    'Tài liệu "' . $latestMaterial['ten_tai_lieu'] . '" đã sẵn sàng trong thư viện giáo trình.',
                    'giao_trinh',
                    '/dao-tao/tai-lieu/' . (int) $latestMaterial['id'] . '/xem'
                );
            }
        } catch (Throwable) {
        }
    }
}

