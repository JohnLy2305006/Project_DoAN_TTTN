<?php

declare(strict_types=1);

class NotificationController
{
    public function open(string $id): void
    {
        $user = Auth::requireAuth();
        $target = NotificationService::markReadAndGetLink((int) $id, (int) $user['id']);
        redirect($target ?? '/dashboard');
    }

    public function markAllRead(): void
    {
        $user = Auth::requireAuth();
        NotificationService::markAllRead((int) $user['id']);

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (str_contains($accept, 'application/json') || ! empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            json_response(['ok' => true, 'unread' => 0]);
        }

        redirect_back(['success' => 'Đã đánh dấu toàn bộ thông báo là đã đọc.']);
    }
}

