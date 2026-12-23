<?php
namespace App\Services;

use App\Core\Config;
use App\Core\DB;
use App\Core\HttpException;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

class ChatService
{
    public static function isStaff(array $user): bool
    {
        return in_array($user['role'], ['admin', 'support'], true);
    }

    public static function isOnline(?string $lastSeen): bool
    {
        return $lastSeen && (time() - strtotime($lastSeen)) < 120;
    }

    /** Trả về hội thoại nếu người dùng được phép truy cập, ngược lại 404 (không tiết lộ sự tồn tại). */
    public static function access(int $convId, array $user): array
    {
        $conv = $convId > 0 ? Conversation::find($convId) : null;
        if ($conv) {
            $ok = Conversation::isParticipant($convId, (int) $user['id'])
                || ($conv['type'] === 'support' && self::isStaff($user));
            if ($ok) {
                return $conv;
            }
        }
        throw new HttpException(404, __('chat.not_found'));
    }

    public static function canContact(array $me, int $otherId): bool
    {
        if ($otherId === (int) $me['id']) {
            return false;
        }
        $other = User::find($otherId);
        if (!$other || $other['status'] !== 'active') {
            return false;
        }
        if (self::isStaff($me) || self::isStaff($other)) {
            return true;
        }
        return (bool) DB::val(
            'SELECT 1 FROM project_members a JOIN project_members b ON a.project_id = b.project_id WHERE a.user_id = ? AND b.user_id = ? LIMIT 1',
            [$me['id'], $otherId]
        );
    }

    public static function openDirect(array $me, int $otherId): int
    {
        if (!self::canContact($me, $otherId)) {
            throw new HttpException(403, __('chat.cannot_contact'));
        }
        $key = min((int) $me['id'], $otherId) . '-' . max((int) $me['id'], $otherId);
        $conv = Conversation::findDirect($key);
        if ($conv) {
            Conversation::ensureParticipant((int) $conv['id'], (int) $me['id']);
            Conversation::setArchived((int) $conv['id'], (int) $me['id'], false);
            return (int) $conv['id'];
        }
        try {
            return Conversation::createDirect((int) $me['id'], $otherId);
        } catch (\PDOException $e) {
            $conv = Conversation::findDirect($key); // tạo đồng thời
            if ($conv) {
                return (int) $conv['id'];
            }
            throw $e;
        }
    }

    public static function openSupport(array $me, string $subject): int
    {
        $existing = Conversation::openSupportOf((int) $me['id']);
        if ($existing) {
            Conversation::setArchived((int) $existing['id'], (int) $me['id'], false);
            return (int) $existing['id'];
        }
        $id = Conversation::createSupport((int) $me['id'], $subject);
        ActivityService::log('chat.support_open', 'conversation', $id, ['title' => $subject]);
        return $id;
    }

    /** Dữ liệu hội thoại phục vụ giao diện (tiêu đề, trạng thái online, tin cuối...). */
    public static function present(array $c, array $me): array
    {
        $title = '';
        $sub = '';
        $peerId = null;
        $lastSeen = null;
        $isMine = (int) $c['created_by'] === (int) $me['id'];
        if ($c['type'] === 'direct') {
            $peer = $c['peers'][0] ?? null;
            $title = $peer['full_name'] ?? __('chat.unknown_user');
            $sub = $peer ? '@' . $peer['username'] : '';
            $peerId = $peer['id'] ?? null;
            $lastSeen = $peer['last_seen_at'] ?? null;
        } else {
            $req = $c['requester'];
            if ($isMine) {
                $title = (string) $c['subject'];
                $staffPeer = null;
                foreach ($c['peers'] as $p) {
                    if (in_array($p['role'], ['admin', 'support'], true)) { $staffPeer = $p; break; }
                }
                $sub = $staffPeer ? $staffPeer['full_name'] : __('chat.support_team');
                $lastSeen = $staffPeer['last_seen_at'] ?? null;
            } else {
                $title = $req['full_name'] ?? __('chat.unknown_user');
                $sub = (string) $c['subject'];
                $peerId = $req['uid'] ?? null;
                $lastSeen = $req['last_seen_at'] ?? null;
            }
        }
        return [
            'id'              => (int) $c['id'],
            'type'            => $c['type'],
            'title'           => $title,
            'subtitle'        => $sub,
            'status'          => $c['status'],
            'unread'          => (int) ($c['unread'] ?? 0),
            'online'          => self::isOnline($lastSeen),
            'peer_id'         => $peerId ? (int) $peerId : null,
            'last_message_at' => iso_date($c['last_message_at'] ?? $c['created_at']),
            'last_message_at_text' => time_ago($c['last_message_at'] ?? $c['created_at']),
            'preview'         => '',
        ];
    }

    public static function conversations(array $me, string $q = '', bool $archived = false): array
    {
        $rows = Conversation::listFor((int) $me['id'], $q, $archived);
        $previews = Message::previews(array_column($rows, 'last_id'));
        $out = [];
        foreach ($rows as $r) {
            $item = self::present($r, $me);
            $pv = $previews[$r['last_id']] ?? null;
            if ($pv) {
                if ($pv['deleted_at']) {
                    $text = __('chat.message_deleted');
                } elseif ($pv['body'] !== null && $pv['body'] !== '') {
                    $text = str_limit(preg_replace('/\s+/u', ' ', $pv['body']), 60);
                } else {
                    $text = '📎 ' . __('chat.attachment');
                }
                $item['preview'] = ((int) $pv['sender_id'] === (int) $me['id'] ? __('chat.you') . ': ' : '') . $text;
            }
            $out[] = $item;
        }
        return $out;
    }

    public static function conversationInfo(array $conv, array $me): array
    {
        $rows = Conversation::listFor((int) $me['id']);
        foreach ($rows as $r) {
            if ((int) $r['id'] === (int) $conv['id']) {
                return self::present($r, $me);
            }
        }
        // Nhân viên xem hội thoại support mà chưa là thành viên
        $peers = [];
        $req = ['uid' => $conv['created_by'], 'full_name' => $conv['creator_name'], 'username' => $conv['creator_username'], 'last_seen_at' => null];
        $conv['peers'] = $peers;
        $conv['requester'] = $req;
        $conv['unread'] = 0;
        return self::present($conv, $me) + [];
    }

    public static function formatMessages(array $rows, int $viewerId): array
    {
        $atts = Message::attachmentsFor(array_column($rows, 'id'));
        $out = [];
        foreach ($rows as $m) {
            $deleted = $m['deleted_at'] !== null;
            $list = [];
            if (!$deleted) {
                foreach ($atts[$m['id']] ?? [] as $a) {
                    $list[] = [
                        'id'       => (int) $a['id'],
                        'name'     => $a['original_name'],
                        'mime'     => $a['mime_type'],
                        'size'     => (int) $a['file_size'],
                        'is_image' => (bool) $a['is_image'],
                        'url'      => url('/chat/attachments/' . $a['id']),
                    ];
                }
            }
            $out[] = [
                'id'              => (int) $m['id'],
                'conversation_id' => (int) $m['conversation_id'],
                'sender_id'       => (int) $m['sender_id'],
                'sender_name'     => $m['sender_name'],
                'mine'            => (int) $m['sender_id'] === $viewerId,
                'body'            => $deleted ? null : $m['body'],
                'deleted'         => $deleted,
                'created_at'      => iso_date($m['created_at']),
                'client_uuid'     => $m['client_uuid'],
                'attachments'     => $list,
            ];
        }
        return $out;
    }

    public static function history(array $conv, array $me, int $beforeId, int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        $rows = Message::history((int) $conv['id'], $beforeId, $limit + 1);
        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_shift($rows);
        }
        return [self::formatMessages($rows, (int) $me['id']), $hasMore];
    }

    /**
     * Gửi tin nhắn (kèm tệp). Chống gửi trùng bằng client_uuid, dùng transaction.
     * @return array tin nhắn đã định dạng
     */
    public static function send(array $conv, array $me, string $body, ?string $uuid, array $files): array
    {
        $cfg = Config::get('app.chat');
        $body = trim($body);
        if ($body === '' && !$files) {
            throw new HttpException(422, __('chat.err_empty'));
        }
        if (mb_strlen($body) > (int) $cfg['max_body']) {
            throw new HttpException(422, __('chat.err_too_long', ['n' => $cfg['max_body']]));
        }
        if ($uuid !== null && !preg_match('/^[A-Za-z0-9-]{8,36}$/', $uuid)) {
            $uuid = null;
        }
        $convId = (int) $conv['id'];
        $uid = (int) $me['id'];

        if ($uuid !== null && ($dup = Message::findByClient($convId, $uid, $uuid))) {
            return self::formatMessages([$dup], $uid)[0];
        }
        if (Message::countRecentBy($uid, 60) >= (int) $cfg['rate_per_minute']) {
            throw new HttpException(429, __('chat.err_rate'));
        }
        [$err, $prepared] = UploadService::validate($files);
        if ($err) {
            throw new HttpException(422, $err);
        }

        $stored = [];
        try {
            $msgId = DB::tx(function () use ($conv, $me, $body, $uuid, $prepared, $convId, $uid, &$stored) {
                Conversation::ensureParticipant($convId, $uid);
                $id = Message::insert($convId, $uid, $body === '' ? null : $body, $uuid);
                foreach ($prepared as $p) {
                    if (!UploadService::store($p)) {
                        throw new \RuntimeException('Cannot store upload');
                    }
                    $stored[] = $p['stored_name'];
                    Message::addAttachment($id, $p);
                }
                DB::exec('UPDATE conversations SET last_message_at = NOW() WHERE id = ?', [$convId]);
                if ($conv['type'] === 'support') {
                    if (self::isStaff($me) && $uid !== (int) $conv['created_by']) {
                        DB::exec('UPDATE conversations SET status = \'pending\', assigned_to = COALESCE(assigned_to, ?) WHERE id = ?', [$uid, $convId]);
                    } else {
                        DB::exec('UPDATE conversations SET status = \'open\' WHERE id = ?', [$convId]);
                    }
                }
                // Gửi tin => bản thân đã đọc tới tin này; hội thoại bị lưu trữ của người khác được hiện lại
                DB::exec('UPDATE conversation_participants SET last_read_message_id = GREATEST(last_read_message_id, ?) WHERE conversation_id = ? AND user_id = ?', [$id, $convId, $uid]);
                DB::exec('UPDATE conversation_participants SET is_archived = 0 WHERE conversation_id = ? AND user_id <> ?', [$convId, $uid]);
                return $id;
            });
        } catch (\PDOException $e) {
            foreach ($stored as $s) UploadService::remove($s);
            if ($uuid !== null && ($dup = Message::findByClient($convId, $uid, $uuid))) {
                return self::formatMessages([$dup], $uid)[0];
            }
            throw $e;
        } catch (\Throwable $e) {
            foreach ($stored as $s) UploadService::remove($s);
            throw $e;
        }
        return self::formatMessages([Message::find($msgId)], $uid)[0];
    }

    public static function recall(int $messageId, array $me): void
    {
        $m = Message::find($messageId);
        if (!$m) {
            throw new HttpException(404, __('chat.not_found'));
        }
        self::access((int) $m['conversation_id'], $me);
        if ((int) $m['sender_id'] !== (int) $me['id'] && $me['role'] !== 'admin') {
            throw new HttpException(403, __('error.forbidden'));
        }
        if ($m['deleted_at'] === null) {
            foreach (Message::softDelete($messageId) as $f) {
                UploadService::remove($f);
            }
            if ((int) $m['sender_id'] !== (int) $me['id']) {
                ActivityService::log('chat.message_delete', 'message', $messageId, null);
            }
        }
    }

    /** Nhân viên nhận xử lý / đóng / mở lại hội thoại hỗ trợ. Người yêu cầu có thể đóng yêu cầu của mình. */
    public static function supportAction(array $conv, array $me, string $action): void
    {
        if ($conv['type'] !== 'support') {
            throw new HttpException(422, __('error.invalid'));
        }
        $isOwner = (int) $conv['created_by'] === (int) $me['id'];
        $staff = self::isStaff($me);
        if (!$staff && !($isOwner && $action === 'close')) {
            throw new HttpException(403, __('error.forbidden'));
        }
        $id = (int) $conv['id'];
        switch ($action) {
            case 'claim':
                Conversation::ensureParticipant($id, (int) $me['id']);
                Conversation::setStatus($id, 'pending', (int) $me['id']);
                break;
            case 'close':
                Conversation::setStatus($id, 'closed');
                break;
            case 'reopen':
                Conversation::setStatus($id, 'open');
                break;
            default:
                throw new HttpException(422, __('error.invalid'));
        }
        ActivityService::log('chat.support_' . $action, 'conversation', $id, ['title' => $conv['subject']]);
    }
}
