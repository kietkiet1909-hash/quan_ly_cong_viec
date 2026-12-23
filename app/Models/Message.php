<?php
namespace App\Models;

use App\Core\DB;

class Message
{
    private const SELECT = 'SELECT m.id, m.conversation_id, m.sender_id, m.body, m.client_uuid, m.deleted_at, m.created_at, u.full_name AS sender_name
        FROM messages m JOIN users u ON u.id = m.sender_id';

    public static function find(int $id): ?array
    {
        return DB::one(self::SELECT . ' WHERE m.id = ?', [$id]);
    }

    public static function findByClient(int $convId, int $senderId, string $uuid): ?array
    {
        return DB::one(self::SELECT . ' WHERE m.conversation_id = ? AND m.sender_id = ? AND m.client_uuid = ?', [$convId, $senderId, $uuid]);
    }

    /** Lịch sử: $beforeId = 0 lấy mới nhất; trả về từ cũ -> mới. */
    public static function history(int $convId, int $beforeId, int $limit): array
    {
        $sql = self::SELECT . ' WHERE m.conversation_id = ?';
        $p = [$convId];
        if ($beforeId > 0) {
            $sql .= ' AND m.id < ?';
            $p[] = $beforeId;
        }
        $rows = DB::all($sql . ' ORDER BY m.id DESC LIMIT ' . (int) $limit, $p);
        return array_reverse($rows);
    }

    public static function after(int $convId, int $afterId, int $limit = 100): array
    {
        return DB::all(self::SELECT . ' WHERE m.conversation_id = ? AND m.id > ? ORDER BY m.id ASC LIMIT ' . (int) $limit, [$convId, $afterId]);
    }

    public static function insert(int $convId, int $senderId, ?string $body, ?string $uuid): int
    {
        return DB::insert('INSERT INTO messages (conversation_id, sender_id, body, client_uuid) VALUES (?,?,?,?)', [$convId, $senderId, $body, $uuid]);
    }

    public static function addAttachment(int $messageId, array $a): int
    {
        return DB::insert(
            'INSERT INTO message_attachments (message_id, original_name, stored_name, mime_type, file_size, is_image) VALUES (?,?,?,?,?,?)',
            [$messageId, $a['original_name'], $a['stored_name'], $a['mime_type'], $a['file_size'], $a['is_image'] ? 1 : 0]
        );
    }

    /** @return array<int, array> attachments theo message_id */
    public static function attachmentsFor(array $messageIds): array
    {
        if (!$messageIds) {
            return [];
        }
        $in = implode(',', array_map('intval', $messageIds));
        $out = [];
        foreach (DB::all("SELECT * FROM message_attachments WHERE message_id IN ($in) ORDER BY id") as $a) {
            $out[$a['message_id']][] = $a;
        }
        return $out;
    }

    public static function findAttachment(int $id): ?array
    {
        return DB::one(
            'SELECT a.*, m.conversation_id, m.deleted_at FROM message_attachments a JOIN messages m ON m.id = a.message_id WHERE a.id = ?',
            [$id]
        );
    }

    public static function softDelete(int $id): array
    {
        $files = DB::all('SELECT stored_name FROM message_attachments WHERE message_id = ?', [$id]);
        DB::tx(function () use ($id) {
            DB::exec('UPDATE messages SET deleted_at = NOW(), body = NULL WHERE id = ?', [$id]);
            DB::exec('DELETE FROM message_attachments WHERE message_id = ?', [$id]);
        });
        return array_column($files, 'stored_name');
    }

    public static function countRecentBy(int $senderId, int $seconds): int
    {
        return (int) DB::val('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ' . (int) $seconds . ' SECOND)', [$senderId]);
    }

    /** Tin nhắn mới của người khác trong mọi hội thoại của $userId (để thông báo). */
    public static function incoming(int $userId, int $afterId, int $limit = 5): array
    {
        return DB::all(
            'SELECT m.id, m.conversation_id, m.body, u.full_name AS sender_name,
                (SELECT COUNT(*) FROM message_attachments a WHERE a.message_id = m.id) AS att
             FROM messages m JOIN conversation_participants cp ON cp.conversation_id = m.conversation_id AND cp.user_id = :u
             JOIN users u ON u.id = m.sender_id
             WHERE m.id > :after AND m.sender_id <> :u AND m.deleted_at IS NULL
             ORDER BY m.id ASC LIMIT ' . (int) $limit,
            ['u' => $userId, 'after' => $afterId]
        );
    }

    /** Xem trước tin nhắn cuối của nhiều hội thoại: [message_id => row]. */
    public static function previews(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', $ids);
        $out = [];
        foreach (DB::all("SELECT m.id, m.body, m.deleted_at, m.sender_id, (SELECT COUNT(*) FROM message_attachments a WHERE a.message_id = m.id) AS att FROM messages m WHERE m.id IN ($in)") as $r) {
            $out[$r['id']] = $r;
        }
        return $out;
    }

    public static function maxIdFor(int $userId): int
    {
        return (int) DB::val(
            'SELECT COALESCE(MAX(m.id),0) FROM messages m JOIN conversation_participants cp ON cp.conversation_id = m.conversation_id AND cp.user_id = ?',
            [$userId]
        );
    }

    public static function search(int $userId, string $q, int $limit = 20): array
    {
        return DB::all(
            "SELECT m.id, m.conversation_id, m.body, m.created_at, u.full_name AS sender_name
             FROM messages m JOIN users u ON u.id = m.sender_id
             WHERE EXISTS (SELECT 1 FROM conversation_participants cp WHERE cp.conversation_id = m.conversation_id AND cp.user_id = :u)
               AND m.deleted_at IS NULL AND m.body LIKE :q ORDER BY m.id DESC LIMIT " . (int) $limit,
            ['u' => $userId, 'q' => DB::like($q)]
        );
    }

    /** Id các tin vừa bị thu hồi (để phía đang mở hội thoại cập nhật ngay). */
    public static function recentlyRecalled(int $conversationId, int $seconds = 300): array
    {
        $rows = DB::all(
            'SELECT id FROM messages WHERE conversation_id = ? AND deleted_at >= ? ORDER BY id DESC LIMIT 100',
            [$conversationId, date('Y-m-d H:i:s', time() - $seconds)]
        );
        return array_map('intval', array_column($rows, 'id'));
    }
}
