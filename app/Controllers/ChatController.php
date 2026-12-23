<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use App\Services\ChatService;
use App\Services\UploadService;

class ChatController extends Controller
{
    /** Trang chat đầy đủ (hai cột). */
    public function page(Request $r): void
    {
        $this->view('chat/index', ['title' => __('nav.chat'), 'chatMode' => 'page', 'openConversation' => $r->int('c')]);
    }

    public function conversations(Request $r): void
    {
        $u = $this->user();
        $list = ChatService::conversations($u, $r->str('q'), $r->int('archived') === 1);
        Response::ok(['conversations' => $list, 'unread_total' => Conversation::unreadTotal((int) $u['id'])]);
    }

    /** POST /api/chat/conversations  {type: direct, user_id} | {type: support, subject} */
    public function open(Request $r): void
    {
        $u = $this->user();
        $type = $r->str('type');
        if ($type === 'direct') {
            $id = ChatService::openDirect($u, $r->int('user_id'));
        } elseif ($type === 'support') {
            $subject = $r->str('subject');
            if ($subject === '' || mb_strlen($subject) > 150) {
                Response::fail(__('chat.err_subject'), 422);
            }
            $id = ChatService::openSupport($u, $subject);
        } else {
            Response::fail(__('error.invalid'), 422);
        }
        Response::ok(['conversation_id' => $id]);
    }

    public function messages(Request $r, int $id): void
    {
        $u = $this->user();
        $conv = ChatService::access($id, $u);
        [$messages, $hasMore] = ChatService::history($conv, $u, $r->int('before_id'), $r->int('limit', 30));
        if ($r->int('before_id') === 0 && Conversation::isParticipant($id, (int) $u['id'])) {
            Conversation::markRead($id, (int) $u['id']);
        }
        Response::ok([
            'conversation' => ChatService::conversationInfo($conv, $u) + ['can_manage' => ChatService::isStaff($u) && $conv['type'] === 'support', 'is_owner' => (int) $conv['created_by'] === (int) $u['id']],
            'messages'     => $messages,
            'has_more'     => $hasMore,
            'peer_read_id' => Conversation::peerReadId($id, (int) $u['id']),
        ]);
    }

    public function send(Request $r, int $id): void
    {
        $u = $this->user();
        $conv = ChatService::access($id, $u);
        $files = UploadService::collect($r->file('files'));
        $msg = ChatService::send($conv, $u, (string) $r->input('body', ''), $r->str('client_uuid') ?: null, $files);
        Response::ok(['message' => $msg]);
    }

    public function read(Request $r, int $id): void
    {
        $u = $this->user();
        ChatService::access($id, $u);
        if (Conversation::isParticipant($id, (int) $u['id'])) {
            Conversation::markRead($id, (int) $u['id']);
        }
        Response::ok(['unread_total' => Conversation::unreadTotal((int) $u['id'])]);
    }

    public function archive(Request $r, int $id): void
    {
        $u = $this->user();
        ChatService::access($id, $u);
        Conversation::ensureParticipant($id, (int) $u['id']);
        Conversation::setArchived($id, (int) $u['id'], filter_var($r->input('archived', true), FILTER_VALIDATE_BOOLEAN));
        Response::ok(['unread_total' => Conversation::unreadTotal((int) $u['id'])]);
    }

    public function supportAction(Request $r, int $id): void
    {
        $u = $this->user();
        $conv = ChatService::access($id, $u);
        ChatService::supportAction($conv, $u, $r->str('action'));
        Response::ok(['message' => __('chat.support_updated')]);
    }

    public function recall(Request $r, int $id): void
    {
        ChatService::recall($id, $this->user());
        Response::ok();
    }

    public function search(Request $r): void
    {
        $u = $this->user();
        $q = $r->str('q');
        if (mb_strlen($q) < 2) {
            Response::ok(['conversations' => [], 'messages' => []]);
        }
        $convs = ChatService::conversations($u, $q);
        $msgs = array_map(fn($m) => [
            'id'              => (int) $m['id'],
            'conversation_id' => (int) $m['conversation_id'],
            'sender_name'     => $m['sender_name'],
            'snippet'         => str_limit(preg_replace('/\s+/u', ' ', (string) $m['body']), 90),
            'created_at'      => iso_date($m['created_at']),
        ], Message::search((int) $u['id'], $q));
        Response::ok(['conversations' => $convs, 'messages' => $msgs]);
    }

    /** Danh bạ người có thể nhắn tin trực tiếp (chỉ tên & username). */
    public function users(Request $r): void
    {
        $rows = User::contactable($this->user(), $r->str('q'));
        Response::ok(['users' => array_map(fn($x) => [
            'id' => (int) $x['id'], 'name' => $x['full_name'], 'username' => $x['username'],
            'role' => $x['role'], 'online' => ChatService::isOnline($x['last_seen_at']),
        ], $rows)]);
    }

    /**
     * Polling có kiểm soát: chỉ trả tin mới hơn after_id của hội thoại đang mở,
     * cộng số chưa đọc, và các tin mới (để toast/âm thanh) kể từ notified_id.
     */
    public function poll(Request $r): void
    {
        $u = $this->user();
        $uid = (int) $u['id'];
        $unread = Conversation::unreadTotal($uid);
        $out = [
            'unread_total' => $unread,
            'notif_unread' => Notification::unreadCount($uid),
            'server_time'  => date('c'),
        ];
        $convId = $r->int('conversation_id');
        if ($convId > 0) {
            try {
                $conv = ChatService::access($convId, $u);
                $rows = Message::after($convId, $r->int('after_id'));
                $out['messages'] = ChatService::formatMessages($rows, $uid);
                $out['peer_read_id'] = Conversation::peerReadId($convId, $uid);
                $out['recalled'] = Message::recentlyRecalled($convId);
                $out['conversation_status'] = $conv['status'];
                if ($rows && $r->int('mark_read') === 1 && Conversation::isParticipant($convId, $uid)) {
                    Conversation::markRead($convId, $uid);
                    $out['unread_total'] = Conversation::unreadTotal($uid);
                }
            } catch (\Throwable $e) {
                $out['messages'] = [];
                $out['conversation_lost'] = true;
            }
        }
        $notified = $r->input('notified_id');
        if ($notified === null || $notified === '' || (int) $notified < 0) {
            $out['max_id'] = Message::maxIdFor($uid);
            $out['incoming'] = [];
        } else {
            $incoming = Message::incoming($uid, (int) $notified);
            $out['max_id'] = $incoming ? (int) end($incoming)['id'] : (int) $notified;
            $out['incoming'] = array_map(fn($m) => [
                'id'              => (int) $m['id'],
                'conversation_id' => (int) $m['conversation_id'],
                'sender_name'     => $m['sender_name'],
                'preview'         => $m['body'] !== null && $m['body'] !== '' ? str_limit(preg_replace('/\s+/u', ' ', $m['body']), 80) : '📎 ' . __('chat.attachment'),
            ], $incoming);
        }
        $out['list_version'] = Message::maxIdFor($uid) . ':' . $out['unread_total'];
        Response::ok($out);
    }

    /** Tải/xem tệp đính kèm sau khi kiểm tra quyền truy cập hội thoại. */
    public function attachment(Request $r, int $id): void
    {
        $u = $this->user();
        $a = Message::findAttachment($id);
        if (!$a || $a['deleted_at'] !== null) {
            $this->abort(404);
        }
        ChatService::access((int) $a['conversation_id'], $u);
        $path = UploadService::path($a['stored_name']);
        if (!$path) {
            $this->abort(404);
        }
        $inlineOk = (bool) $a['is_image'] && in_array($a['mime_type'], ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true) && $r->int('download') !== 1;
        header('Content-Type: ' . ($inlineOk ? $a['mime_type'] : 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        header('Cache-Control: private, max-age=3600');
        $name = $a['original_name'];
        header('Content-Disposition: ' . ($inlineOk ? 'inline' : 'attachment') . '; filename="' . addcslashes(preg_replace('/[^\x20-\x7E]/', '_', $name), '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        readfile($path);
        exit;
    }
}
