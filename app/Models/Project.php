<?php
namespace App\Models;

use App\Core\DB;

class Project
{
    public static function find(int $id): ?array
    {
        return DB::one('SELECT p.*, u.full_name AS owner_name FROM projects p JOIN users u ON u.id = p.owner_id WHERE p.id = ?', [$id]);
    }

    public static function isMember(int $projectId, int $userId): bool
    {
        return (bool) DB::val('SELECT 1 FROM project_members WHERE project_id = ? AND user_id = ?', [$projectId, $userId]);
    }

    public static function members(int $projectId): array
    {
        return DB::all(
            'SELECT u.id, u.full_name, u.username, u.email, pm.role
             FROM project_members pm JOIN users u ON u.id = pm.user_id
             WHERE pm.project_id = ? ORDER BY pm.role = \'owner\' DESC, u.full_name',
            [$projectId]
        );
    }

    /** Danh sách dự án người dùng được xem (admin xem tất cả). */
    public static function listFor(array $user, string $q, string $status): array
    {
        $where = ['1=1'];
        $p = [];
        if ($user['role'] !== 'admin') {
            $where[] = 'EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id AND pm.user_id = :uid)';
            $p['uid'] = $user['id'];
        }
        if ($q !== '') {
            $where[] = '(p.name LIKE :q OR p.description LIKE :q)';
            $p['q'] = DB::like($q);
        }
        if (in_array($status, ['active', 'archived'], true)) {
            $where[] = 'p.status = :st';
            $p['st'] = $status;
        }
        return DB::all(
            'SELECT p.*, u.full_name AS owner_name,
                (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS task_total,
                (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = \'done\') AS task_done,
                (SELECT COUNT(*) FROM project_members m WHERE m.project_id = p.id) AS member_count
             FROM projects p JOIN users u ON u.id = p.owner_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY p.status = \'active\' DESC, p.updated_at DESC',
            $p
        );
    }

    /** Dự án đang hoạt động mà người dùng có thể gắn công việc vào. */
    public static function selectable(array $user): array
    {
        if ($user['role'] === 'admin') {
            return DB::all('SELECT id, name FROM projects WHERE status = \'active\' ORDER BY name');
        }
        return DB::all(
            'SELECT p.id, p.name FROM projects p JOIN project_members pm ON pm.project_id = p.id
             WHERE pm.user_id = ? AND p.status = \'active\' ORDER BY p.name',
            [$user['id']]
        );
    }

    public static function create(int $ownerId, array $d): int
    {
        return DB::tx(function () use ($ownerId, $d) {
            $id = DB::insert('INSERT INTO projects (owner_id,name,description,color) VALUES (?,?,?,?)', [$ownerId, $d['name'], $d['description'], $d['color']]);
            DB::exec('INSERT INTO project_members (project_id,user_id,role) VALUES (?,?,\'owner\')', [$id, $ownerId]);
            return $id;
        });
    }

    public static function update(int $id, array $d): void
    {
        DB::exec('UPDATE projects SET name = ?, description = ?, color = ?, status = ? WHERE id = ?', [$d['name'], $d['description'], $d['color'], $d['status'], $id]);
    }

    public static function delete(int $id): void
    {
        DB::exec('DELETE FROM projects WHERE id = ?', [$id]);
    }

    public static function addMember(int $projectId, int $userId): bool
    {
        return DB::exec('INSERT IGNORE INTO project_members (project_id,user_id,role) VALUES (?,?,\'member\')', [$projectId, $userId]) > 0;
    }

    public static function removeMember(int $projectId, int $userId): void
    {
        DB::tx(function () use ($projectId, $userId) {
            DB::exec('DELETE FROM project_members WHERE project_id = ? AND user_id = ? AND role <> \'owner\'', [$projectId, $userId]);
            // Công việc đang giao cho thành viên này trong dự án sẽ bỏ phân công
            DB::exec('UPDATE tasks SET assignee_id = NULL WHERE project_id = ? AND assignee_id = ?', [$projectId, $userId]);
        });
    }
}
