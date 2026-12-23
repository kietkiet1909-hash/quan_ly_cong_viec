<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Notification;
use App\Services\NotificationService;

class NotificationController extends Controller
{
    public function index(Request $r): void
    {
        $u = $this->user();
        $per = 15;
        $page = $this->pageNo($r);
        $total = Notification::total((int) $u['id']);
        $items = Notification::latest((int) $u['id'], $per, ($page - 1) * $per);
        $this->view('notifications/index', [
            'title' => __('nav.notifications'),
            'items' => $items,
            'pg'    => $this->pagination($total, $page, $per),
        ]);
    }

    public function readAll(Request $r): void
    {
        Notification::markAllRead((int) $this->user()['id']);
        if ($r->isApi()) {
            Response::ok();
        }
        $this->flash('success', __('notif.all_read'));
        $this->redirect('/notifications');
    }

    public function read(Request $r, int $id): void
    {
        $row = Notification::markRead($id, (int) $this->user()['id']);
        if ($r->isApi()) {
            Response::ok();
        }
        $link = $row['link'] ?? '/notifications';
        $this->redirect(self::safeNext($link, '/notifications'));
    }

    /** GET /api/notifications : 8 thông báo mới nhất cho dropdown. */
    public function recent(Request $r): void
    {
        $uid = (int) $this->user()['id'];
        $items = array_map(fn($n) => [
            'id'   => (int) $n['id'],
            'text' => NotificationService::text($n),
            'link' => url($n['link'] ?? '/notifications'),
            'read' => $n['read_at'] !== null,
            'time' => time_ago($n['created_at']),
        ], Notification::latest($uid, 8));
        Response::ok(['unread' => Notification::unreadCount($uid), 'items' => $items]);
    }
}
