<?php
namespace App\Models;

use App\Core\DB;
use App\Core\Lang;

class Category
{
    /** Danh sách kèm tên theo ngôn ngữ hiện tại (fallback: tiếng Việt -> bản dịch bất kỳ). */
    public static function all(bool $onlyActive = false): array
    {
        $lang = Lang::current();
        $sql = 'SELECT c.*, COALESCE(
                    (SELECT name FROM category_translations WHERE category_id = c.id AND lang = :lang),
                    (SELECT name FROM category_translations WHERE category_id = c.id AND lang = \'vi\'),
                    (SELECT name FROM category_translations WHERE category_id = c.id LIMIT 1)
                ) AS name,
                (SELECT COUNT(*) FROM tasks t WHERE t.category_id = c.id) AS task_count
                FROM categories c' . ($onlyActive ? ' WHERE c.is_active = 1' : '') . ' ORDER BY c.sort_order, c.id';
        return DB::all($sql, ['lang' => $lang]);
    }

    public static function find(int $id): ?array
    {
        $c = DB::one('SELECT * FROM categories WHERE id = ?', [$id]);
        if (!$c) {
            return null;
        }
        $c['names'] = [];
        foreach (DB::all('SELECT lang, name FROM category_translations WHERE category_id = ?', [$id]) as $r) {
            $c['names'][$r['lang']] = $r['name'];
        }
        return $c;
    }

    public static function save(?int $id, array $d, array $names): int
    {
        return DB::tx(function () use ($id, $d, $names) {
            if ($id) {
                DB::exec('UPDATE categories SET color = ?, sort_order = ?, is_active = ? WHERE id = ?', [$d['color'], $d['sort_order'], $d['is_active'], $id]);
            } else {
                $id = DB::insert('INSERT INTO categories (color, sort_order, is_active) VALUES (?,?,?)', [$d['color'], $d['sort_order'], $d['is_active']]);
            }
            DB::exec('DELETE FROM category_translations WHERE category_id = ?', [$id]);
            foreach ($names as $lang => $name) {
                if ($name !== '') {
                    DB::exec('INSERT INTO category_translations (category_id, lang, name) VALUES (?,?,?)', [$id, $lang, $name]);
                }
            }
            return $id;
        });
    }

    public static function delete(int $id): void
    {
        DB::exec('DELETE FROM categories WHERE id = ?', [$id]);
    }
}
