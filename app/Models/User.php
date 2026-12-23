<?php
namespace App\Models;

use App\Core\DB;

class User
{
    public const COLS = 'id,username,email,full_name,phone,role,status,language,theme,chat_sound,last_seen_at,created_at,updated_at';
    private const UPDATABLE = ['username', 'email', 'full_name', 'phone', 'role', 'status', 'language', 'theme', 'chat_sound', 'password_hash', 'last_seen_at'];

    public static function find(int $id): ?array
    {
        return DB::one('SELECT ' . self::COLS . ' FROM users WHERE id = ?', [$id]);
    }

    /** Tìm theo tên đăng nhập hoặc email (kèm password_hash, chỉ dùng cho xác thực). */
    public static function findForAuth(string $login): ?array
    {
        return DB::one('SELECT * FROM users WHERE username = :l OR email = :l LIMIT 1', ['l' => $login]);
    }

    public static function findByEmail(string $email): ?array
    {
        return DB::one('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public static function findByLogin(string $login): ?array
    {
        return DB::one('SELECT ' . self::COLS . ' FROM users WHERE (username = :l OR email = :l) AND status = \'active\' LIMIT 1', ['l' => $login]);
    }

    public static function exists(string $field, string $value, ?int $exceptId = null): bool
    {
        if (!in_array($field, ['username', 'email'], true)) {
            return false;
        }
        return (bool) DB::val("SELECT 1 FROM users WHERE $field = ? AND id <> ? LIMIT 1", [$value, $exceptId ?? 0]);
    }

    public static function create(array $d): int
    {
        return DB::insert(
            'INSERT INTO users (username,email,password_hash,full_name,phone,role,status,language) VALUES (?,?,?,?,?,?,?,?)',
            [$d['username'], $d['email'], $d['password_hash'], $d['full_name'], $d['phone'] ?? null, $d['role'] ?? 'user', $d['status'] ?? 'active', $d['language'] ?? 'vi']
        );
    }

    public static function update(int $id, array $fields): void
    {
        $sets = [];
        $params = [];
        foreach ($fields as $k => $v) {
            if (in_array($k, self::UPDATABLE, true)) {
                $sets[] = "`$k` = ?";
                $params[] = $v;
            }
        }
        if (!$sets) {
            return;
        }
        $params[] = $id;
        DB::exec('UPDATE users SET ' . implode(',', $sets) . ' WHERE id = ?', $params);
    }

    public static function paginate(array $f, int $page, int $per): array
    {
        $where = ['1=1'];
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $where[] = '(username LIKE :q OR email LIKE :q OR full_name LIKE :q)';
            $p['q'] = DB::like($f['q']);
        }
        if (in_array($f['role'] ?? '', ['admin', 'support', 'user'], true)) {
            $where[] = 'role = :role';
            $p['role'] = $f['role'];
        }
        if (in_array($f['status'] ?? '', ['active', 'locked'], true)) {
            $where[] = 'status = :status';
            $p['status'] = $f['status'];
        }
        $w = implode(' AND ', $where);
        $total = (int) DB::val("SELECT COUNT(*) FROM users WHERE $w", $p);
        $offset = max(0, ($page - 1) * $per);
        $rows = DB::all('SELECT ' . self::COLS . " FROM users WHERE $w ORDER BY id DESC LIMIT " . (int) $per . ' OFFSET ' . (int) $offset, $p);
        return [$rows, $total];
    }

    /** Danh bạ người dùng có thể liên lạc (dùng cho chat). */
    public static function contactable(array $me, string $q, int $limit = 15): array
    {
        $staff = in_array($me['role'], ['admin', 'support'], true);
        $sql = 'SELECT u.id,u.username,u.full_name,u.role,u.last_seen_at FROM users u WHERE u.status = \'active\' AND u.id <> :me';
        $p = ['me' => $me['id']];
        if (!$staff) {
            $sql .= ' AND (u.role IN (\'admin\',\'support\') OR EXISTS (
                        SELECT 1 FROM project_members a JOIN project_members b ON a.project_id = b.project_id
                        WHERE a.user_id = :me AND b.user_id = u.id))';
        }
        if ($q !== '') {
            $sql .= ' AND (u.full_name LIKE :q OR u.username LIKE :q)';
            $p['q'] = DB::like($q);
        }
        $sql .= ' ORDER BY u.full_name LIMIT ' . (int) $limit;
        return DB::all($sql, $p);
    }

    public static function touchLastSeen(int $id): void
    {
        DB::exec('UPDATE users SET last_seen_at = NOW() WHERE id = ?', [$id]);
    }

    public static function activeOptions(): array
    {
        return DB::all('SELECT id, full_name, username FROM users WHERE status = \'active\' ORDER BY full_name');
    }
}
