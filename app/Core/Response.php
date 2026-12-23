<?php
namespace App\Core;

class Response
{
    /** Đặt mã HTTP. Apache đổi mã không chuẩn (419) thành 500 nếu thiếu câu mô tả, nên gửi cả dòng trạng thái. */
    public static function status(int $status): void
    {
        if ($status === 419) {
            header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 419 Page Expired', true, 419);
            return;
        }
        http_response_code($status);
    }

    /** Trả JSON theo cấu trúc thống nhất: {ok:true, ...data} hoặc {ok:false, message, errors}. */
    public static function json(array $data, int $status = 200): void
    {
        self::status($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public static function ok(array $data = []): void
    {
        self::json(['ok' => true] + $data);
    }

    public static function fail(string $message, int $status = 422, array $errors = []): void
    {
        self::json(['ok' => false, 'message' => $message, 'errors' => (object) $errors], $status);
    }

    public static function redirect(string $to, int $status = 302): void
    {
        if (!preg_match('#^https?://#i', $to)) {
            $to = url($to);
        }
        header('Location: ' . $to, true, $status);
        exit;
    }
}
