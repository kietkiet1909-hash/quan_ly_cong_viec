<?php
namespace App\Services;

use App\Models\ActivityLog;

class ActivityService
{
    /** Ghi nhật ký hoạt động. Không ghi nội dung riêng tư (mật khẩu, tin nhắn). */
    public static function log(string $action, ?string $entityType = null, ?int $entityId = null, ?array $details = null, ?int $userId = null): void
    {
        try {
            ActivityLog::create(
                $userId ?? (AuthService::user()['id'] ?? null),
                $action,
                $entityType,
                $entityId,
                $details,
                substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)
            );
        } catch (\Throwable $e) {
            app_log('ActivityService error: ' . $e->getMessage());
        }
    }

    public static function describe(array $row): string
    {
        $key = 'log.' . $row['action'];
        $text = \App\Core\Lang::has($key) ? __($key) : $row['action'];
        $d = $row['details'] ?? [];
        $extra = $d['title'] ?? $d['name'] ?? $d['username'] ?? null;
        return $extra ? $text . ': ' . $extra : $text;
    }
}
