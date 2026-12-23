<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Lang;

class Task
{
    private const SELECT = 'SELECT t.*,
            p.name AS project_name, p.color AS project_color, p.owner_id AS project_owner_id,
            a.full_name AS assignee_name, cr.full_name AS creator_name,
            c.color AS category_color,
            COALESCE(
                (SELECT name FROM category_translations WHERE category_id = t.category_id AND lang = :lang),
                (SELECT name FROM category_translations WHERE category_id = t.category_id AND lang = \'vi\'),
                (SELECT name FROM category_translations WHERE category_id = t.category_id LIMIT 1)
            ) AS category_name,
            (SELECT COUNT(*) FROM task_checklist_items i WHERE i.task_id = t.id) AS checklist_total,
            (SELECT COUNT(*) FROM task_checklist_items i WHERE i.task_id = t.id AND i.is_done = 1) AS checklist_done
        FROM tasks t
        LEFT JOIN projects p ON p.id = t.project_id
        LEFT JOIN users a ON a.id = t.assignee_id
        JOIN users cr ON cr.id = t.creator_id
        LEFT JOIN categories c ON c.id = t.category_id';

    public static function find(int $id): ?array
    {
        return DB::one(self::SELECT . ' WHERE t.id = :id', ['lang' => Lang::current(), 'id' => $id]);
    }

    /**
     * Tìm kiếm / lọc / phân trang công việc mà người dùng được phép xem.
     * @return array [rows, total]
     */
    public static function search(array $f, array $user, int $page, int $per): array
    {
        $where = [];
        $p = ['lang' => Lang::current()];
        $scope = $f['scope'] ?? 'all';

        if ($scope === 'everyone' && $user['role'] === 'admin') {
            // Admin xem toàn bộ công việc trong hệ thống
        } elseif ($scope === 'assigned') {
            $where[] = 't.assignee_id = :uid';
            $p['uid'] = $user['id'];
        } elseif ($scope === 'created') {
            $where[] = 't.creator_id = :uid';
            $p['uid'] = $user['id'];
        } else {
            $where[] = self::visibleClause();
            $p['uid'] = $user['id'];
        }

        if (($f['q'] ?? '') !== '') {
            $where[] = '(t.title LIKE :q OR t.description LIKE :q)';
            $p['q'] = DB::like($f['q']);
        }
        if (in_array($f['status'] ?? '', TASK_STATUSES, true)) {
            $where[] = 't.status = :status';
            $p['status'] = $f['status'];
        }
        if (in_array($f['priority'] ?? '', TASK_PRIORITIES, true)) {
            $where[] = 't.priority = :priority';
            $p['priority'] = $f['priority'];
        }
        if (!empty($f['category_id'])) {
            $where[] = 't.category_id = :cat';
            $p['cat'] = (int) $f['category_id'];
        }
        if (!empty($f['project_id'])) {
            $where[] = 't.project_id = :proj';
            $p['proj'] = (int) $f['project_id'];
        }
        switch ($f['due'] ?? '') {
            case 'overdue': $where[] = "t.due_date < CURDATE() AND t.status <> 'done'"; break;
            case 'today':   $where[] = 't.due_date = CURDATE()'; break;
            case 'week':    $where[] = 't.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)'; break;
            case 'none':    $where[] = 't.due_date IS NULL'; break;
        }

        $order = match ($f['sort'] ?? 'due') {
            'created'  => 't.created_at DESC',
            'updated'  => 't.updated_at DESC',
            'priority' => "FIELD(t.priority,'urgent','high','medium','low'), t.due_date IS NULL, t.due_date",
            default    => 't.due_date IS NULL, t.due_date ASC, t.id DESC',
        };

        $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $countP = $p;
        unset($countP['lang']);
        $total = (int) DB::val('SELECT COUNT(*) FROM tasks t' . $w, $countP);
        $offset = max(0, ($page - 1) * $per);
        $rows = DB::all(self::SELECT . $w . ' ORDER BY ' . $order . ' LIMIT ' . (int) $per . ' OFFSET ' . (int) $offset, $p);
        return [$rows, $total];
    }

    /** Điều kiện "người dùng được xem công việc" (tạo / được giao / thành viên dự án). Tham số :uid. */
    public static function visibleClause(): string
    {
        return '(t.creator_id = :uid OR t.assignee_id = :uid OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = t.project_id AND pm.user_id = :uid))';
    }

    public static function create(array $d): int
    {
        return DB::insert(
            'INSERT INTO tasks (project_id,category_id,creator_id,assignee_id,title,description,status,priority,due_date,completed_at)
             VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$d['project_id'], $d['category_id'], $d['creator_id'], $d['assignee_id'], $d['title'], $d['description'], $d['status'], $d['priority'], $d['due_date'],
             $d['status'] === 'done' ? date('Y-m-d H:i:s') : null]
        );
    }

    public static function update(int $id, array $d): void
    {
        DB::exec(
            'UPDATE tasks SET project_id = ?, category_id = ?, assignee_id = ?, title = ?, description = ?, status = ?, priority = ?, due_date = ?,
                completed_at = CASE WHEN ? = \'done\' THEN COALESCE(completed_at, NOW()) ELSE NULL END
             WHERE id = ?',
            [$d['project_id'], $d['category_id'], $d['assignee_id'], $d['title'], $d['description'], $d['status'], $d['priority'], $d['due_date'], $d['status'], $id]
        );
    }

    public static function setStatus(int $id, string $status): void
    {
        DB::exec(
            'UPDATE tasks SET status = ?, completed_at = CASE WHEN ? = \'done\' THEN COALESCE(completed_at, NOW()) ELSE NULL END WHERE id = ?',
            [$status, $status, $id]
        );
    }

    public static function delete(int $id): void
    {
        DB::exec('DELETE FROM tasks WHERE id = ?', [$id]);
    }

    // ---- Checklist ----
    public static function checklist(int $taskId): array
    {
        return DB::all('SELECT id, content, is_done FROM task_checklist_items WHERE task_id = ? ORDER BY sort_order, id', [$taskId]);
    }

    public static function addChecklistItem(int $taskId, string $content): int
    {
        $next = (int) DB::val('SELECT COALESCE(MAX(sort_order),0)+1 FROM task_checklist_items WHERE task_id = ?', [$taskId]);
        return DB::insert('INSERT INTO task_checklist_items (task_id, content, sort_order) VALUES (?,?,?)', [$taskId, $content, $next]);
    }

    public static function toggleChecklistItem(int $taskId, int $itemId): void
    {
        DB::exec('UPDATE task_checklist_items SET is_done = 1 - is_done WHERE id = ? AND task_id = ?', [$itemId, $taskId]);
    }

    public static function deleteChecklistItem(int $taskId, int $itemId): void
    {
        DB::exec('DELETE FROM task_checklist_items WHERE id = ? AND task_id = ?', [$itemId, $taskId]);
    }

    // ---- Bình luận ----
    public static function comments(int $taskId): array
    {
        return DB::all(
            'SELECT c.id, c.user_id, c.body, c.created_at, u.full_name FROM task_comments c JOIN users u ON u.id = c.user_id
             WHERE c.task_id = ? ORDER BY c.id',
            [$taskId]
        );
    }

    public static function addComment(int $taskId, int $userId, string $body): int
    {
        return DB::insert('INSERT INTO task_comments (task_id, user_id, body) VALUES (?,?,?)', [$taskId, $userId, $body]);
    }

    public static function findComment(int $id): ?array
    {
        return DB::one('SELECT * FROM task_comments WHERE id = ?', [$id]);
    }

    public static function deleteComment(int $id): void
    {
        DB::exec('DELETE FROM task_comments WHERE id = ?', [$id]);
    }
}
