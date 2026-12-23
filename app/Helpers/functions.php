<?php
/**
 * Hàm trợ giúp dùng toàn ứng dụng.
 */

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Lang;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;

const TASK_STATUSES = ['todo', 'in_progress', 'review', 'done'];
const TASK_PRIORITIES = ['low', 'medium', 'high', 'urgent'];

function load_env(string $file): void
{
    if (!is_file($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $v = trim($v);
        if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
            $v = substr($v, 1, -1);
        }
        $_ENV[trim($k)] = $v;
    }
}

function env(string $key, $default = null)
{
    $v = $_ENV[$key] ?? getenv($key);
    if ($v === false || $v === null) {
        return $default;
    }
    return match (strtolower((string) $v)) {
        'true'  => true,
        'false' => false,
        default => $v,
    };
}

function config(string $key, $default = null)
{
    return Config::get($key, $default);
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Chuỗi dịch (thuần văn bản). Dùng trong view qua _e() để tự escape. */
function __(string $key, array $params = []): string
{
    return Lang::get($key, $params);
}

function _e(string $key, array $params = []): void
{
    echo e(Lang::get($key, $params));
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

/** Đường dẫn gốc của ứng dụng (vd "/QLCV"), tự nhận diện hoặc lấy từ APP_URL. */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $conf = (string) config('app.url', '');
    if ($conf !== '') {
        return $base = rtrim((string) (parse_url($conf, PHP_URL_PATH) ?: ''), '/');
    }
    // Máy chủ php -S dùng router có thể đặt SCRIPT_NAME = đường dẫn yêu cầu (không có đuôi .php): coi như không có thư mục con.
    if (!str_ends_with(strtolower((string) ($_SERVER['SCRIPT_NAME'] ?? '')), '.php')) {
        return $base = '';
    }
    $script = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if ($script === '' || $script === '.') {
        return $base = '';
    }
    $uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if ($uri === $script || str_starts_with($uri, $script . '/')) {
        return $base = $script;
    }
    // Được rewrite từ thư mục cha (.htaccess gốc -> public/)
    $parent = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return $base = ($parent === '.' ? '' : $parent);
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function abs_url(string $path = ''): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) {
        $host = 'localhost';
    }
    return (is_https() ? 'https://' : 'http://') . $host . url($path);
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('assets/' . ltrim($path, '/')) . $v;
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function old(string $key, $default = '')
{
    static $old = null;
    if ($old === null) {
        $old = Session::pull('_old', []);
    }
    $v = $old[$key] ?? $default;
    return is_scalar($v) || $v === null ? $v : $default;
}

function errors_bag(): array
{
    static $errors = null;
    if ($errors === null) {
        $errors = Session::pull('_errors', []);
    }
    return $errors;
}

function field_error(string $name): string
{
    $errs = errors_bag();
    return isset($errs[$name]) ? '<p class="field-error" role="alert">' . e($errs[$name]) . '</p>' : '';
}

function auth(): ?array
{
    return AuthService::user();
}

function is_role(string ...$roles): bool
{
    $u = AuthService::user();
    return $u && in_array($u['role'], $roles, true);
}

function current_theme(): string
{
    $c = $_COOKIE['qlcv_theme'] ?? '';
    if (in_array($c, ['light', 'dark'], true)) {
        return $c;
    }
    $u = AuthService::user();
    return in_array($u['theme'] ?? '', ['light', 'dark'], true) ? $u['theme'] : 'light';
}

function partial(string $view, array $data = []): void
{
    echo View::capture($view, $data);
}

function selected($a, $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function checked($cond): string
{
    return $cond ? ' checked' : '';
}

/** Định dạng ngày/giờ theo ngôn ngữ hiện tại. */
function fmt_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date(__('fmt.date'), $ts) : '—';
}

function fmt_datetime(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date(__('fmt.datetime'), $ts) : '—';
}

function iso_date(?string $date): string
{
    $ts = $date ? strtotime($date) : false;
    return $ts ? date('c', $ts) : '';
}

function time_ago(?string $date): string
{
    $ts = $date ? strtotime($date) : false;
    if (!$ts) {
        return '—';
    }
    $diff = time() - $ts;
    if ($diff < 60) return __('time.now');
    if ($diff < 3600) return __('time.minutes', ['n' => (int) ($diff / 60)]);
    if ($diff < 86400) return __('time.hours', ['n' => (int) ($diff / 3600)]);
    if ($diff < 86400 * 7) return __('time.days', ['n' => (int) ($diff / 86400)]);
    return fmt_date($date);
}

function initials(string $name): string
{
    // Bỏ phần chú thích trong ngoặc, vd. "Quản trị viên (mẫu)"
    $name = trim((string) preg_replace('/\([^)]*\)/u', '', $name));
    if ($name === '') return '?';
    $parts = preg_split('/\s+/u', $name);
    $first = mb_substr($parts[0], 0, 1);
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
}

function avatar_color(string $seed): string
{
    $palette = ['#4f46e5', '#0891b2', '#059669', '#d97706', '#dc2626', '#7c3aed', '#db2777', '#0d9488'];
    return $palette[crc32($seed) % count($palette)];
}

function str_limit(string $s, int $n = 80): string
{
    return mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s;
}

/** URL hiện tại (đường dẫn + query) để quay lại sau khi đổi ngôn ngữ. */
function current_uri(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $base = base_url();
    $path = parse_url($uri, PHP_URL_PATH) ?: '/';
    $query = parse_url($uri, PHP_URL_QUERY);
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    if ($query) {
        parse_str($query, $q);
        unset($q['lang']);
        $query = http_build_query($q);
    }
    return '/' . ltrim($path, '/') . ($query ? '?' . $query : '');
}

/** Giữ lại tham số query hiện tại, ghi đè bằng $override. */
function query_with(array $override): string
{
    $q = array_merge($_GET, $override);
    foreach ($q as $k => $v) {
        if ($v === null || $v === '') unset($q[$k]);
    }
    unset($q['lang']);
    return '?' . http_build_query($q);
}

function json_attr($data): string
{
    return e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP));
}

function json_script($data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
}

function app_log(string $message): void
{
    $dir = BASE_PATH . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @file_put_contents($dir . '/app.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . "\n", FILE_APPEND | LOCK_EX);
}

function status_badge(string $status): string
{
    return '<span class="badge badge-status-' . e($status) . '">' . e(__('status.' . $status)) . '</span>';
}

function priority_badge(string $p): string
{
    return '<span class="badge badge-prio-' . e($p) . '">' . e(__('priority.' . $p)) . '</span>';
}

function avatar_html(string $name, string $size = ''): string
{
    return '<span class="avatar ' . e($size) . '" style="background:' . e(avatar_color($name)) . '" aria-hidden="true">' . e(initials($name)) . '</span>';
}

/** Menu đang được chọn? So khớp theo tiền tố đường dẫn. */
function nav_active(string $prefix): bool
{
    $path = parse_url(current_uri(), PHP_URL_PATH) ?: '/';
    return $path === $prefix || str_starts_with($path, rtrim($prefix, '/') . '/');
}

/** Số liệu cho huy hiệu trên thanh điều hướng (tin chưa đọc, thông báo chưa đọc). */
function badge_counts(): array
{
    static $c = null;
    if ($c === null) {
        $u = AuthService::user();
        $c = ['chat' => 0, 'notif' => 0];
        if ($u) {
            try {
                $c['chat'] = \App\Models\Conversation::unreadTotal((int) $u['id']);
                $c['notif'] = \App\Models\Notification::unreadCount((int) $u['id']);
            } catch (\Throwable $e) {
                app_log('badge_counts: ' . $e->getMessage());
            }
        }
    }
    return $c;
}
