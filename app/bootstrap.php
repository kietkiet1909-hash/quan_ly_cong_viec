<?php
/**
 * Khởi tạo ứng dụng: autoload, .env, cấu hình, session, ngôn ngữ.
 */
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

spl_autoload_register(function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/icons.php';

load_env(BASE_PATH . '/.env');
date_default_timezone_set((string) config('app.timezone', 'Asia/Ho_Chi_Minh'));

ini_set('display_errors', config('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
error_reporting(E_ALL);

App\Core\Session::start();

// ?lang=xx : đổi ngôn ngữ ở bất kỳ trang nào (dùng cho hreflang & liên kết nhanh)
if (isset($_GET['lang']) && is_string($_GET['lang']) && App\Core\Lang::isValid($_GET['lang'])) {
    App\Core\Lang::choose($_GET['lang']);
}
App\Core\Lang::boot();
