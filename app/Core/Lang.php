<?php
namespace App\Core;

use App\Models\User;
use App\Services\AuthService;

/**
 * Hệ thống đa ngôn ngữ. Từ điển nằm trong /languages/<mã>.php (mảng phẳng "khóa" => "chuỗi").
 * Thứ tự ưu tiên: lựa chọn chủ động trên thiết bị (cookie) > ngôn ngữ trong tài khoản
 * > ngôn ngữ trình duyệt > mặc định (vi).
 */
class Lang
{
    public const COOKIE = 'qlcv_lang';

    private static string $current = 'vi';
    private static array $dict = [];
    private static array $fallback = [];

    public static function available(): array
    {
        return Config::get('app.languages', []);
    }

    public static function isValid($code): bool
    {
        return is_string($code) && isset(self::available()[$code]);
    }

    public static function default(): string
    {
        return (string) Config::get('app.default_language', 'vi');
    }

    public static function current(): string
    {
        return self::$current;
    }

    public static function locale(): string
    {
        return self::available()[self::$current]['locale'] ?? 'vi-VN';
    }

    public static function boot(): void
    {
        self::$current = self::resolve();
        self::$dict = self::load(self::$current);
        self::$fallback = self::$current === self::default() ? self::$dict : self::load(self::default());
    }

    private static function resolve(): string
    {
        $cookie = $_COOKIE[self::COOKIE] ?? '';
        if (self::isValid($cookie)) {
            return $cookie;
        }
        $user = AuthService::user();
        if ($user && self::isValid($user['language'] ?? null)) {
            return $user['language'];
        }
        $accept = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
        foreach (explode(',', $accept) as $part) {
            $code = strtolower(substr(trim(explode(';', $part)[0]), 0, 2));
            if (self::isValid($code)) {
                return $code;
            }
        }
        return self::default();
    }

    private static function load(string $code): array
    {
        // $code đã được whitelist qua isValid(); không bao giờ lấy trực tiếp từ URL.
        if (!self::isValid($code)) {
            $code = self::default();
        }
        $file = BASE_PATH . '/languages/' . $code . '.php';
        return is_file($file) ? (require $file) : [];
    }

    /** Người dùng chủ động chọn ngôn ngữ: lưu cookie (+ tài khoản nếu đã đăng nhập). */
    public static function choose(string $code): void
    {
        if (!self::isValid($code)) {
            return;
        }
        if (!headers_sent()) {
            setcookie(self::COOKIE, $code, [
                'expires'  => time() + 365 * 86400,
                'path'     => '/',
                'secure'   => is_https(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        $_COOKIE[self::COOKIE] = $code;
        $user = AuthService::user();
        if ($user && ($user['language'] ?? '') !== $code) {
            User::update((int) $user['id'], ['language' => $code]);
            AuthService::refresh();
        }
        self::$current = $code;
        self::$dict = self::load($code);
        self::$fallback = $code === self::default() ? self::$dict : self::load(self::default());
    }

    public static function has(string $key): bool
    {
        return isset(self::$dict[$key]) || isset(self::$fallback[$key]);
    }

    /** Trả về chuỗi dịch (văn bản thuần, chưa escape). Thiếu bản dịch => dùng tiếng Việt => dùng khóa. */
    public static function get(string $key, array $params = []): string
    {
        $text = self::$dict[$key] ?? self::$fallback[$key] ?? $key;
        if ($params) {
            $map = [];
            foreach ($params as $k => $v) {
                $map[':' . $k] = (string) $v;
            }
            $text = strtr($text, $map);
        }
        return $text;
    }

    /** Từ điển gửi xuống JavaScript (chỉ các nhóm khóa dành cho giao diện, không có dữ liệu nhạy cảm). */
    public static function jsDictionary(): array
    {
        $prefixes = ['common.', 'js.', 'chat.', 'status.', 'priority.', 'dash.', 'conv.', 'time.', 'role.'];
        $out = [];
        foreach (array_merge(self::$fallback, self::$dict) as $k => $v) {
            foreach ($prefixes as $p) {
                if (str_starts_with($k, $p)) {
                    $out[$k] = $v;
                    break;
                }
            }
        }
        return $out;
    }
}
