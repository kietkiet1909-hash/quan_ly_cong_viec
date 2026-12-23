<?php
namespace App\Services;

use App\Core\Lang;
use App\Models\Notification;

class NotificationService
{
    /** Tạo thông báo cho $userId (bỏ qua nếu chính người thực hiện). */
    public static function notify(int $userId, int $actorId, string $type, array $data, string $link): void
    {
        if ($userId <= 0 || $userId === $actorId) {
            return;
        }
        try {
            Notification::create($userId, $type, $data, $link);
        } catch (\Throwable $e) {
            app_log('Notification error: ' . $e->getMessage());
        }
    }

    /** Văn bản thông báo theo ngôn ngữ hiện tại. */
    public static function text(array $n): string
    {
        $d = $n['data'] ?? [];
        if (isset($d['status'])) {
            $d['status'] = __('status.' . $d['status']);
        }
        $key = 'notif.' . $n['type'];
        return Lang::has($key) ? __($key, $d) : (string) $n['type'];
    }
}
