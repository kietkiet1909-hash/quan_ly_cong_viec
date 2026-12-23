<?php
namespace App\Models;

use App\Core\DB;

class Notification
{
    public static function create(int $userId, string $type, array $data, ?string $link): void
    {
        DB::exec(
            'INSERT INTO notifications (user_id, type, data, link) VALUES (?,?,?,?)',
            [$userId, $type, json_encode($data, JSON_UNESCAPED_UNICODE), $link]
        );
    }

    public static function latest(int $userId, int $limit, int $offset = 0): array
    {
        $rows = DB::all(
            'SELECT id, type, data, link, read_at, created_at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            [$userId]
        );
        foreach ($rows as &$r) {
            $r['data'] = json_decode((string) $r['data'], true) ?: [];
        }
        return $rows;
    }

    public static function total(int $userId): int
    {
        return (int) DB::val('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$userId]);
    }

    public static function unreadCount(int $userId): int
    {
        return (int) DB::val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public static function markRead(int $id, int $userId): ?array
    {
        $row = DB::one('SELECT link FROM notifications WHERE id = ? AND user_id = ?', [$id, $userId]);
        if ($row) {
            DB::exec('UPDATE notifications SET read_at = COALESCE(read_at, NOW()) WHERE id = ? AND user_id = ?', [$id, $userId]);
        }
        return $row;
    }

    public static function markAllRead(int $userId): void
    {
        DB::exec('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }
}
