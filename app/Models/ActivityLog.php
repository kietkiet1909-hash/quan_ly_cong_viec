<?php
namespace App\Models;

use App\Core\DB;

class ActivityLog
{
    public static function create(?int $userId, string $action, ?string $entityType, ?int $entityId, ?array $details, string $ip): void
    {
        DB::exec(
            'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?,?,?,?,?,?)',
            [$userId, $action, $entityType, $entityId, $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null, $ip]
        );
    }

    public static function paginate(array $f, int $page, int $per): array
    {
        $where = ['1=1'];
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $where[] = '(l.action LIKE :q OR u.full_name LIKE :q OR u.username LIKE :q OR l.details LIKE :q)';
            $p['q'] = DB::like($f['q']);
        }
        if (($f['action'] ?? '') !== '') {
            $where[] = 'l.action LIKE :act';
            $p['act'] = DB::like($f['action']);
        }
        $w = implode(' AND ', $where);
        $total = (int) DB::val("SELECT COUNT(*) FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id WHERE $w", $p);
        $offset = max(0, ($page - 1) * $per);
        $rows = DB::all(
            "SELECT l.*, u.full_name, u.username FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id WHERE $w
             ORDER BY l.id DESC LIMIT " . (int) $per . ' OFFSET ' . (int) $offset,
            $p
        );
        return [self::decode($rows), $total];
    }

    public static function recent(?int $userId, int $limit = 8): array
    {
        $sql = 'SELECT l.*, u.full_name, u.username FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id';
        $p = [];
        if ($userId !== null) {
            $sql .= ' WHERE l.user_id = ?';
            $p[] = $userId;
        }
        return self::decode(DB::all($sql . ' ORDER BY l.id DESC LIMIT ' . (int) $limit, $p));
    }

    private static function decode(array $rows): array
    {
        foreach ($rows as &$r) {
            $r['details'] = $r['details'] ? (json_decode((string) $r['details'], true) ?: []) : [];
        }
        return $rows;
    }
}
