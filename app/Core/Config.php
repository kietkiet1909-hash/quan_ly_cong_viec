<?php
namespace App\Core;

class Config
{
    private static array $items = [];

    /** Đọc cấu hình dạng "file.khoa.con" (file nằm trong /config). */
    public static function get(string $key, $default = null)
    {
        $parts = explode('.', $key);
        $file = array_shift($parts);
        if (!preg_match('/^[a-z_]+$/', $file)) {
            return $default;
        }
        if (!isset(self::$items[$file])) {
            $path = BASE_PATH . '/config/' . $file . '.php';
            self::$items[$file] = is_file($path) ? require $path : [];
        }
        $value = self::$items[$file];
        foreach ($parts as $seg) {
            if (!is_array($value) || !array_key_exists($seg, $value)) {
                return $default;
            }
            $value = $value[$seg];
        }
        return $value;
    }
}
