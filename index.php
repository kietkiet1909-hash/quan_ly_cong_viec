<?php
/**
 * Front controller: mọi request động đi qua file này (xem .htaccess).
 * File tĩnh (css, js, ảnh) nằm trong thư mục public/ và được .htaccess ánh xạ tới.
 */

// Chỉ dùng khi chạy thử bằng máy chủ tích hợp của PHP (php -S): tự phục vụ file tĩnh trong public/.
if (PHP_SAPI === 'cli-server') {
    $p = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $f = realpath(__DIR__ . '/public' . $p);
    if ($p !== '/' && $f !== false && is_file($f) && str_starts_with($f, realpath(__DIR__ . '/public') . DIRECTORY_SEPARATOR)) {
        $mime = ['css' => 'text/css', 'js' => 'application/javascript', 'svg' => 'image/svg+xml', 'png' => 'image/png',
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'ico' => 'image/x-icon',
            'txt' => 'text/plain', 'woff2' => 'font/woff2'][strtolower(pathinfo($f, PATHINFO_EXTENSION))] ?? null;
        if ($mime !== null) {
            header('Content-Type: ' . $mime);
            readfile($f);
            return;
        }
    }
}

define('BASE_PATH', __DIR__);

use App\Core\ErrorHandler;
use App\Core\Request;
use App\Core\Router;

try {
    require BASE_PATH . '/app/bootstrap.php';

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');

    $request = Request::capture();
    $router = new Router();
    require BASE_PATH . '/routes/web.php';
    $router->dispatch($request);
} catch (Throwable $e) {
    try {
        if (!isset($request)) {
            $request = Request::capture();
        }
        ErrorHandler::handle($e, $request);
    } catch (Throwable $inner) {
        if (!headers_sent()) {
            http_response_code(500);
        }
        echo '<!DOCTYPE html><meta charset="utf-8"><title>500</title><h1>500</h1><p>Hệ thống gặp sự cố. Vui lòng thử lại sau.</p>';
    }
}
