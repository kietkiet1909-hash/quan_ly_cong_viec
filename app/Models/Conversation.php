<?php
namespace App\Models;

use App\Core\DB;

class Conversation
{
    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT c.*, cu.full_name AS creator_name, cu.username AS creator_username, au.full_name AS assignee_name
             FROM conversations c JOIN users cu ON cu.id = c.created_by LEFT JOIN users au ON au.id = c.assigned_to WHERE c.id = ?',
            [$id]
        );
    }

    public static function isParticipant(int $convId, int $userId): bool
    {
        return (bool) DB::val('SELECT 1 FROM conversation_participants WHERE conversation_id = ? AND user_id = ?', [$convId, $userId]);
    }

    public static function participants(int $convId): array
    {
        return DB::all(
            'SELECT u.id, u.full_name, u.username, u.role, u.last_seen_at, cp.last_read_message_id
             FROM conversation_participants cp JOIN users u ON u.id = cp.user_id WHERE cp.conversation_id = ?',
            [$convId]
        );
    }

    public static function ensureParticipant(int $convId, int $userId): void
    {
        DB::exec('INSERT IGNORE INTO conversation_participants (conversation_id, user_id) VALUES (?,?)', [$convId, $userId]);
    }

    public static function findDirect(string $key): ?array
    {
        return DB::one('SELECT * FROM conversations WHERE direct_key = ?', [$key]);
    }

    public static function createDirect(int $a, int $b): int
    {
        $key = min($a, $b) . '-' . max($a, $b);
        return DB::tx(function () use ($a, $b, $key) {
            $id = DB::insert('INSERT INTO conversations (type, direct_key, created_by) VALUES (\'direct\', ?, ?)', [$key, $a]);
            DB::exec('INSERT INTO conversation_participants (conversation_id, user_id) VALUES (?,?),(?,?)', [$id, $a, $id, $b]);
            return $id;
        });
    }

    public static function openSupportOf(int $userId): ?array
    {
        return DB::one('SELECT * FROM conversations WHERE type = \'support\' AND created_by = ? AND status <> \'closed\' ORDER BY id DESC LIMIT 1', [$userId]);
    }

    public static function createSupport(int $userId, string $subject): int
    {
        return DB::tx(function () use ($userId, $subject) {
            $id = DB::insert('INSERT INTO conversations (type, subject, created_by, status) VALUES (\'support\', ?, ?, \'open\')', [$subject, $userId]);
            DB::exec('INSERT INTO conversation_participants (conversation_id, user_id) VALUES (?,?)', [$id, $userId]);
            return $id;
        });
    }

    /** Danh sách hội thoại của người dùng, kèm số tin chưa đọc và tin nhắn cuối. */
    public static function listFor(int $userId, string $q = '', bool $archived = false): array
    {
        $params = ['u' => $userId, 'arch' => $archived ? 1 : 0];
        $extra = '';
        if ($q !== '') {
            $extra = ' AND (c.subject LIKE :q OR EXISTS (
                SELECT 1 FROM conversation_participants cp2 JOIN users u2 ON u2.id = cp2.user_id
                WHERE cp2.conversation_id = c.id AND cp2.user_id <> :u AND (u2.full_name LIKE :q OR u2.username LIKE :q)))';
            $params['q'] = DB::like($q);
        }
        $rows = DB::all(
            'SELECT c.id, c.type, c.subject, c.status, c.created_by, c.assigned_to, c.last_message_at, c.created_at,
                cp.last_read_message_id,
                (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.id > cp.last_read_message_id AND m.sender_id <> :u AND m.deleted_at IS NULL) AS unread,
                (SELECT m2.id FROM messages m2 WHERE m2.conversation_id = c.id ORDER BY m2.id DESC LIMIT 1) AS last_id
             FROM conversation_participants cp JOIN conversations c ON c.id = cp.conversation_id
             WHERE cp.user_id = :u AND cp.is_archived = :arch' . $extra . '
             ORDER BY COALESCE(c.last_message_at, c.created_at) DESC, c.id DESC LIMIT 100',
            $params
        );
        if (!$rows) {
            return [];
        }
        $ids = array_map('intval', array_column($rows, 'id'));
        $in = implode(',', $ids);
        $peers = DB::all(
            "SELECT cp.conversation_id, u.id, u.full_name, u.username, u.role, u.last_seen_at
             FROM conversation_participants cp JOIN users u ON u.id = cp.user_id
             WHERE cp.conversation_id IN ($in) AND cp.user_id <> ?",
            [$userId]
        );
        $byConv = [];
        foreach ($peers as $p) {
            $byConv[$p['conversation_id']][] = $p;
        }
        $requesters = [];
        foreach (DB::all("SELECT c.id, u.id AS uid, u.full_name, u.username, u.last_seen_at FROM conversations c JOIN users u ON u.id = c.created_by WHERE c.id IN ($in)") as $r) {
            $requesters[$r['id']] = $r;
        }
        foreach ($rows as &$r) {
            $r['peers'] = $byConv[$r['id']] ?? [];
            $r['requester'] = $requesters[$r['id']] ?? null;
        }
        return $rows;
    }

    public static function unreadTotal(int $userId): int
    {
        return (int) DB::val(
            'SELECT COUNT(*) FROM messages m JOIN conversation_participants cp ON cp.conversation_id = m.conversation_id AND cp.user_id = :u
             WHERE m.id > cp.last_read_message_id AND m.sender_id <> :u AND m.deleted_at IS NULL AND cp.is_archived = 0',
            ['u' => $userId]
        );
    }

    public static function markRead(int $convId, int $userId): void
    {
        DB::exec(
            'UPDATE conversation_participants SET last_read_message_id = GREATEST(last_read_message_id, COALESCE((SELECT MAX(id) FROM messages WHERE conversation_id = ?), 0))
             WHERE conversation_id = ? AND user_id = ?',
            [$convId, $convId, $userId]
        );
    }

    public static function setArchived(int $convId, int $userId, bool $archived): void
    {
        DB::exec('UPDATE conversation_participants SET is_archived = ? WHERE conversation_id = ? AND user_id = ?', [$archived ? 1 : 0, $convId, $userId]);
    }

    public static function peerReadId(int $convId, int $userId): int
    {
        return (int) DB::val('SELECT COALESCE(MAX(last_read_message_id),0) FROM conversation_participants WHERE conversation_id = ? AND user_id <> ?', [$convId, $userId]);
    }

    /** Hàng đợi hỗ trợ cho nhân viên. */
    public static function supportQueue(array $f, int $page, int $per): array
    {
        $where = ['c.type = \'support\''];
        $p = [];
        if (in_array($f['status'] ?? '', ['open', 'pending', 'closed'], true)) {
            $where[] = 'c.status = :st';
            $p['st'] = $f['status'];
        }
        if (($f['assigned'] ?? '') === 'me') {
            $where[] = 'c.assigned_to = :me';
            $p['me'] = $f['me'];
        } elseif (($f['assigned'] ?? '') === 'none') {
            $where[] = 'c.assigned_to IS NULL';
        }
        if (($f['q'] ?? '') !== '') {
            $where[] = '(c.subject LIKE :q OR cu.full_name LIKE :q)';
            $p['q'] = DB::like($f['q']);
        }
        $w = implode(' AND ', $where);
        $total = (int) DB::val("SELECT COUNT(*) FROM conversations c JOIN users cu ON cu.id = c.created_by WHERE $w", $p);
        $offset = max(0, ($page - 1) * $per);
        $rows = DB::all(
            "SELECT c.*, cu.full_name AS creator_name, au.full_name AS assignee_name,
                (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL) AS message_count
             FROM conversations c JOIN users cu ON cu.id = c.created_by LEFT JOIN users au ON au.id = c.assigned_to
             WHERE $w ORDER BY FIELD(c.status,'open','pending','closed'), COALESCE(c.last_message_at, c.created_at) DESC
             LIMIT " . (int) $per . ' OFFSET ' . (int) $offset,
            $p
        );
        return [$rows, $total];
    }

    public static function setStatus(int $id, string $status, ?int $assignTo = null): void
    {
        if ($assignTo !== null) {
            DB::exec('UPDATE conversations SET status = ?, assigned_to = ? WHERE id = ?', [$status, $assignTo, $id]);
        } else {
            DB::exec('UPDATE conversations SET status = ? WHERE id = ?', [$status, $id]);
        }
    }
}
