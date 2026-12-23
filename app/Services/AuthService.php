<?php
namespace App\Services;

use App\Core\Config;
use App\Core\DB;
use App\Core\Lang;
use App\Core\Mailer;
use App\Core\Session;
use App\Models\User;

class AuthService
{
    private static ?array $user = null;
    private static bool $loaded = false;

    /** Người dùng đang đăng nhập (đọc từ DB mỗi request, nên khóa tài khoản có hiệu lực ngay). */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = $_SESSION['uid'] ?? null;
        if (!$id) {
            return null;
        }
        $u = User::find((int) $id);
        if (!$u || $u['status'] !== 'active') {
            unset($_SESSION['uid']);
            return null;
        }
        if (time() - (int) ($_SESSION['seen_at'] ?? 0) > 60) {
            User::touchLastSeen((int) $u['id']);
            $_SESSION['seen_at'] = time();
        }
        return self::$user = $u;
    }

    public static function refresh(): void
    {
        self::$loaded = false;
        self::$user = null;
        self::user();
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    // ---------------------------------------------------------------- đăng nhập
    private static function identifier(string $login): string
    {
        return substr(mb_strtolower(trim($login)), 0, 190);
    }

    public static function isThrottled(string $login, string $ip): bool
    {
        $c = Config::get('app.security');
        $window = (int) $c['login_window_minutes'];
        $byId = (int) DB::val(
            'SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL ' . $window . ' MINUTE)',
            [self::identifier($login)]
        );
        $byIp = (int) DB::val(
            'SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL ' . $window . ' MINUTE)',
            [$ip]
        );
        return $byId >= (int) $c['login_max_attempts'] || $byIp >= (int) $c['login_max_attempts'] * 4;
    }

    /** @return array{ok:bool, reason?:string, user?:array} reason: throttled|invalid|locked */
    public static function attempt(string $login, string $password, string $ip): array
    {
        if (self::isThrottled($login, $ip)) {
            return ['ok' => false, 'reason' => 'throttled'];
        }
        $row = User::findForAuth(trim($login));
        // So khớp với hash giả khi không có tài khoản để thời gian phản hồi không tiết lộ tài khoản có tồn tại
        $hash = $row['password_hash'] ?? '$2y$10$6zGmY3fHc5Qtbtwvh37r5.fZo9AAvzRHlbu82soy7sj3jNqzqWU.i';
        $valid = password_verify($password, $hash) && $row;
        if (!$valid) {
            DB::exec('INSERT INTO login_attempts (identifier, ip_address) VALUES (?,?)', [self::identifier($login), $ip]);
            return ['ok' => false, 'reason' => 'invalid'];
        }
        if ($row['status'] !== 'active') {
            return ['ok' => false, 'reason' => 'locked'];
        }
        DB::exec('DELETE FROM login_attempts WHERE identifier = ?', [self::identifier($login)]);
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            User::update((int) $row['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        return ['ok' => true, 'user' => $row];
    }

    public static function login(array $user): void
    {
        Session::regenerate(); // chống Session Fixation
        $_SESSION['uid'] = (int) $user['id'];
        $_SESSION['seen_at'] = 0;
        self::refresh();
        // Nếu người dùng đã chủ động chọn ngôn ngữ trên thiết bị này thì ghi vào tài khoản
        $cookie = $_COOKIE[Lang::COOKIE] ?? '';
        if (Lang::isValid($cookie) && $cookie !== $user['language']) {
            User::update((int) $user['id'], ['language' => $cookie]);
            self::refresh();
        }
        Lang::boot();
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
        self::$loaded = true;
    }

    // ---------------------------------------------------------------- đăng ký
    public static function register(array $d): int
    {
        return User::create([
            'username'      => $d['username'],
            'email'         => mb_strtolower($d['email']),
            'password_hash' => password_hash($d['password'], PASSWORD_DEFAULT),
            'full_name'     => $d['full_name'],
            'role'          => 'user', // đăng ký công khai luôn là "user", không thể tự nâng quyền
            'language'      => Lang::current(),
        ]);
    }

    // ---------------------------------------------------------------- đặt lại mật khẩu
    /** Trả về liên kết đặt lại (chỉ dùng để hiển thị ở môi trường local khi chưa có SMTP). */
    public static function requestReset(string $email): ?string
    {
        $user = User::findByEmail(mb_strtolower(trim($email)));
        if (!$user || $user['status'] !== 'active') {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        $minutes = (int) Config::get('app.security.reset_token_minutes', 60);
        DB::exec('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$user['id']]);
        DB::exec(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL ' . $minutes . ' MINUTE))',
            [$user['id'], hash('sha256', $token)]
        );
        $link = abs_url('/reset-password/' . $token);
        $sent = Mailer::send(
            $user['email'],
            __('mail.reset_subject'),
            __('mail.reset_body', ['name' => $user['full_name'], 'link' => $link, 'minutes' => $minutes])
        );
        ActivityService::log('password.reset_request', 'user', (int) $user['id'], null, (int) $user['id']);
        return (!$sent && Config::get('app.env') === 'local') ? $link : null;
    }

    public static function findValidReset(string $token): ?array
    {
        return DB::one(
            'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
            [hash('sha256', $token)]
        );
    }

    public static function resetPassword(string $token, string $newPassword): bool
    {
        $row = self::findValidReset($token);
        if (!$row) {
            return false;
        }
        DB::tx(function () use ($row, $newPassword) {
            User::update((int) $row['user_id'], ['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT)]);
            DB::exec('UPDATE password_resets SET used_at = NOW() WHERE id = ?', [$row['id']]); // chỉ dùng một lần
            DB::exec('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$row['user_id']]);
            DB::exec('DELETE FROM login_attempts');
        });
        ActivityService::log('password.reset', 'user', (int) $row['user_id'], null, (int) $row['user_id']);
        return true;
    }

    public static function changePassword(array $user, string $current, string $new): bool
    {
        $row = DB::one('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        if (!$row || !password_verify($current, $row['password_hash'])) {
            return false;
        }
        User::update((int) $user['id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);
        Session::regenerate();
        return true;
    }
}
