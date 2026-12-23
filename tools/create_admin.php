<?php
/**
 * Tạo (hoặc nâng quyền) tài khoản quản trị an toàn từ dòng lệnh, KHÔNG dùng mật khẩu mẫu.
 *
 * Cách dùng (XAMPP, PowerShell):
 *   C:\xampp\php\php.exe tools\create_admin.php --username=quantri --email=ban@example.com --name="Quản Trị" --password="MatKhauManh#2025"
 * Hoặc không truyền --password để nhập khi chạy (mật khẩu sẽ hiện trên màn hình, hãy dùng ở nơi riêng tư).
 *
 * Mật khẩu được băm bằng bcrypt trước khi lưu; không ghi mật khẩu ra file nào.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BASE_PATH', dirname(__DIR__));
spl_autoload_register(function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $f = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($f)) require $f;
    }
});
require BASE_PATH . '/app/Helpers/functions.php';
load_env(BASE_PATH . '/.env');

use App\Core\DB;
use App\Core\Validator;

$opt = getopt('', ['username:', 'email:', 'name:', 'password:', 'help']);
if (isset($opt['help'])) {
    echo "Dùng: php tools/create_admin.php --username=... --email=... --name=\"...\" [--password=...]\n";
    exit(0);
}
$ask = function (string $label, ?string $val): string {
    if ($val !== null && $val !== '') return $val;
    echo $label . ': ';
    return trim((string) fgets(STDIN));
};
$username = $ask('Tên đăng nhập (3-30 ký tự a-z0-9._)', $opt['username'] ?? null);
$email = $ask('Email', $opt['email'] ?? null);
$name = $ask('Họ và tên', $opt['name'] ?? null);
$password = $ask('Mật khẩu (>= 8 ký tự, có chữ hoa, chữ thường, số)', $opt['password'] ?? (getenv('QLCV_ADMIN_PASSWORD') ?: null));

if (!preg_match('/^[a-zA-Z0-9._]{3,30}$/', $username)) { fwrite(STDERR, "Tên đăng nhập không hợp lệ.\n"); exit(1); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Email không hợp lệ.\n"); exit(1); }
if ($name === '' || mb_strlen($name) > 100) { fwrite(STDERR, "Họ tên không hợp lệ.\n"); exit(1); }
if (strlen($password) < 8 || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
    fwrite(STDERR, "Mật khẩu chưa đủ mạnh (>= 8 ký tự, có chữ hoa, chữ thường và số).\n");
    exit(1);
}

try {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $existing = DB::one('SELECT id FROM users WHERE username = ? OR email = ?', [$username, $email]);
    if ($existing) {
        DB::exec("UPDATE users SET password_hash = ?, role = 'admin', status = 'active', full_name = ? WHERE id = ?", [$hash, $name, $existing['id']]);
        echo "Đã cập nhật tài khoản #{$existing['id']} thành quản trị viên (đặt lại mật khẩu).\n";
    } else {
        $id = DB::insert(
            "INSERT INTO users (username,email,password_hash,full_name,role,status,language) VALUES (?,?,?,?, 'admin','active','vi')",
            [$username, $email, $hash, $name]
        );
        echo "Đã tạo quản trị viên #$id: $username\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Lỗi: ' . $e->getMessage() . "\n");
    exit(1);
}
