<?php
namespace App\Services;

use App\Core\DB;
use App\Core\Lang;
use App\Models\Conversation;
use App\Models\Notification;
use App\Models\Task;

/** Thống kê Dashboard: mọi số liệu lấy trực tiếp từ MySQL, không dùng dữ liệu giả. */
class DashboardService
{
    public static function normalizeRange($range): int
    {
        $r = (int) $range;
        return in_array($r, [7, 30, 90], true) ? $r : 30;
    }

    /** Thẻ thống kê cá nhân (công việc được giao cho tôi). */
    public static function personal(int $uid): array
    {
        $r = DB::one(
            'SELECT COUNT(*) AS total,
                COALESCE(SUM(status <> \'done\'),0) AS open_tasks,
                COALESCE(SUM(status <> \'done\' AND due_date = CURDATE()),0) AS due_today,
                COALESCE(SUM(status <> \'done\' AND due_date < CURDATE()),0) AS overdue,
                COALESCE(SUM(status = \'done\'),0) AS done_total,
                COALESCE(SUM(status = \'done\' AND completed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)),0) AS done_week
             FROM tasks WHERE assignee_id = ?',
            [$uid]
        );
        $r = array_map('intval', $r);
        $r['projects'] = (int) DB::val('SELECT COUNT(*) FROM project_members pm JOIN projects p ON p.id = pm.project_id WHERE pm.user_id = ? AND p.status = \'active\'', [$uid]);
        $r['unread_chat'] = Conversation::unreadTotal($uid);
        $r['unread_notif'] = Notification::unreadCount($uid);
        return $r;
    }

    public static function upcoming(int $uid, int $limit = 6): array
    {
        [$rows] = Task::search(['scope' => 'assigned', 'sort' => 'due'], ['id' => $uid, 'role' => 'user'], 1, 60);
        $rows = array_values(array_filter($rows, fn($t) => $t['status'] !== 'done'));
        return array_slice($rows, 0, $limit);
    }

    public static function recentTasks(array $user, int $limit = 6): array
    {
        [$rows] = Task::search(['scope' => 'all', 'sort' => 'updated'], $user, 1, $limit);
        return $rows;
    }

    public static function admin(int $range): array
    {
        $r = DB::one(
            'SELECT COUNT(*) AS users_total,
                COALESCE(SUM(status = \'active\'),0) AS users_active,
                COALESCE(SUM(status = \'locked\'),0) AS users_locked,
                COALESCE(SUM(last_seen_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)),0) AS users_online,
                COALESCE(SUM(created_at >= DATE_SUB(CURDATE(), INTERVAL ' . ($range - 1) . ' DAY)),0) AS users_new
             FROM users'
        );
        $t = DB::one(
            'SELECT COUNT(*) AS tasks_total, COALESCE(SUM(status = \'done\'),0) AS tasks_done,
                COALESCE(SUM(status <> \'done\' AND due_date < CURDATE()),0) AS tasks_overdue,
                COALESCE(SUM(created_at >= DATE_SUB(CURDATE(), INTERVAL ' . ($range - 1) . ' DAY)),0) AS tasks_new
             FROM tasks'
        );
        $out = array_map('intval', $r + $t);
        $out['rate'] = $out['tasks_total'] > 0 ? (int) round($out['tasks_done'] * 100 / $out['tasks_total']) : 0;
        $out['projects'] = (int) DB::val('SELECT COUNT(*) FROM projects');
        $out['support_open'] = (int) DB::val('SELECT COUNT(*) FROM conversations WHERE type = \'support\' AND status <> \'closed\'');
        return $out;
    }

    public static function support(int $uid): array
    {
        $r = DB::one(
            'SELECT COALESCE(SUM(status = \'open\'),0) AS open_count, COALESCE(SUM(status = \'pending\'),0) AS pending_count,
                COALESCE(SUM(status = \'closed\'),0) AS closed_count,
                COALESCE(SUM(status <> \'closed\' AND assigned_to IS NULL),0) AS unassigned,
                COALESCE(SUM(status <> \'closed\' AND assigned_to = ?),0) AS mine
             FROM conversations WHERE type = \'support\'',
            [$uid]
        );
        return array_map('intval', $r);
    }

    public static function recentSupport(int $limit = 6): array
    {
        [$rows] = Conversation::supportQueue([], 1, $limit);
        return $rows;
    }

    public static function recentUsers(int $limit = 6): array
    {
        return DB::all('SELECT id, full_name, username, role, status, created_at FROM users ORDER BY id DESC LIMIT ' . (int) $limit);
    }

    // ------------------------------------------------------------------ biểu đồ
    /** @return array{labels:array, dates:array} danh sách ngày liên tục cho trục X */
    private static function days(int $range): array
    {
        $dates = [];
        for ($i = $range - 1; $i >= 0; $i--) {
            $dates[] = date('Y-m-d', strtotime("-$i day"));
        }
        return $dates;
    }

    private static function series(string $sql, array $params, array $dates): array
    {
        $map = [];
        foreach (DB::all($sql, $params) as $r) {
            $map[$r['d']] = (int) $r['c'];
        }
        return array_map(fn($d) => $map[$d] ?? 0, $dates);
    }

    private static function distribution(string $sql, array $params, array $keys): array
    {
        $map = [];
        foreach (DB::all($sql, $params) as $r) {
            $map[$r['k']] = (int) $r['c'];
        }
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = $map[$k] ?? 0;
        }
        return $out;
    }

    public static function charts(string $scope, int $range, int $uid): array
    {
        $dates = self::days($range);
        $start = $dates[0];
        $base = ['range' => $range, 'dates' => $dates];

        if ($scope === 'admin') {
            return $base + [
                'scope'     => 'admin',
                'created'   => self::series('SELECT DATE(created_at) d, COUNT(*) c FROM tasks WHERE created_at >= ? GROUP BY d', [$start], $dates),
                'completed' => self::series('SELECT DATE(completed_at) d, COUNT(*) c FROM tasks WHERE completed_at >= ? GROUP BY d', [$start], $dates),
                'users'     => self::series('SELECT DATE(created_at) d, COUNT(*) c FROM users WHERE created_at >= ? GROUP BY d', [$start], $dates),
                'status'    => self::distribution('SELECT status k, COUNT(*) c FROM tasks GROUP BY status', [], TASK_STATUSES),
                'categories' => self::categoryBreakdown(),
            ];
        }
        if ($scope === 'support') {
            return $base + [
                'scope'  => 'support',
                'opened' => self::series('SELECT DATE(created_at) d, COUNT(*) c FROM conversations WHERE type = \'support\' AND created_at >= ? GROUP BY d', [$start], $dates),
                'messages' => self::series('SELECT DATE(m.created_at) d, COUNT(*) c FROM messages m JOIN conversations c ON c.id = m.conversation_id WHERE c.type = \'support\' AND m.created_at >= ? GROUP BY d', [$start], $dates),
                'status' => self::distribution('SELECT status k, COUNT(*) c FROM conversations WHERE type = \'support\' GROUP BY status', [], ['open', 'pending', 'closed']),
            ];
        }
        return $base + [
            'scope'     => 'personal',
            'created'   => self::series('SELECT DATE(created_at) d, COUNT(*) c FROM tasks WHERE assignee_id = ? AND created_at >= ? GROUP BY d', [$uid, $start], $dates),
            'completed' => self::series('SELECT DATE(completed_at) d, COUNT(*) c FROM tasks WHERE assignee_id = ? AND completed_at >= ? GROUP BY d', [$uid, $start], $dates),
            'status'    => self::distribution('SELECT status k, COUNT(*) c FROM tasks WHERE assignee_id = ? GROUP BY status', [$uid], TASK_STATUSES),
            'priority'  => self::distribution('SELECT priority k, COUNT(*) c FROM tasks WHERE assignee_id = ? AND status <> \'done\' GROUP BY priority', [$uid], TASK_PRIORITIES),
        ];
    }

    private static function categoryBreakdown(): array
    {
        $rows = DB::all(
            'SELECT c.id, c.color, COALESCE(
                (SELECT name FROM category_translations WHERE category_id = c.id AND lang = :lang),
                (SELECT name FROM category_translations WHERE category_id = c.id AND lang = \'vi\'),
                (SELECT name FROM category_translations WHERE category_id = c.id LIMIT 1)) AS name,
                (SELECT COUNT(*) FROM tasks t WHERE t.category_id = c.id) AS cnt
             FROM categories c ORDER BY cnt DESC, c.sort_order LIMIT 6',
            ['lang' => Lang::current()]
        );
        return array_map(fn($r) => ['name' => $r['name'], 'color' => $r['color'], 'count' => (int) $r['cnt']], $rows);
    }
}
