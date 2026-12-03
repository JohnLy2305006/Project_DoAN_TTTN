<?php

declare(strict_types=1);

class AdminAuditLogController
{
    public function index(): void
    {
        Auth::requireAuth();
        Auth::authorizePermission('audit_logs.view');

        $action = trim((string) ($_GET['hanh_dong'] ?? ''));
        $target = trim((string) ($_GET['doi_tuong'] ?? ''));
        $userId = trim((string) ($_GET['user_id'] ?? ''));

        $where = ['1=1'];
        $params = [];

        if ($action !== '') {
            $where[] = 'nk.hanh_dong LIKE ?';
            $params[] = "%{$action}%";
        }
        if ($target !== '') {
            $where[] = 'nk.doi_tuong = ?';
            $params[] = $target;
        }
        if ($userId !== '') {
            $where[] = 'nk.user_id = ?';
            $params[] = (int) $userId;
        }

        $whereSql = implode(' AND ', $where);
        $countSql = "SELECT COUNT(*) FROM nhat_ky_he_thong nk WHERE {$whereSql}";
        $dataSql = "SELECT nk.*, u.name AS user_name
                    FROM nhat_ky_he_thong nk
                    LEFT JOIN users u ON u.id = nk.user_id
                    WHERE {$whereSql}
                    ORDER BY nk.created_at DESC, nk.id DESC";

        $logs = paginate_query($countSql, $dataSql, $params, 20);
        $users = Database::fetchAll('SELECT id, name, email FROM users ORDER BY name');
        $targets = array_column(
            Database::fetchAll('SELECT DISTINCT doi_tuong FROM nhat_ky_he_thong ORDER BY doi_tuong'),
            'doi_tuong'
        );

        render('admin/audit_logs_index', compact('logs', 'users', 'targets', 'action', 'target', 'userId'));
    }
}

