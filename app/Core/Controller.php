<?php
namespace App\Core;

use App\Services\AuthService;

abstract class Controller
{
    protected function user(): array
    {
        return AuthService::user() ?? [];
    }

    protected function view(string $view, array $data = [], ?string $layout = 'app'): void
    {
        View::render($view, $data, $layout);
    }

    protected function redirect(string $to): void
    {
        Response::redirect($to);
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }

    /** Quay lại form kèm lỗi và dữ liệu đã nhập. */
    protected function backWithErrors(Request $r, array $errors, string $to): void
    {
        Session::flashInput($r->all());
        Session::flashErrors($errors);
        Session::flash('error', __('validation.summary'));
        Response::redirect($to);
    }

    protected function abort(int $status, string $message = ''): never
    {
        throw new HttpException($status, $message);
    }

    protected function pageNo(Request $r): int
    {
        return max(1, $r->int('page', 1));
    }

    /** Tham số đường dẫn quay lại (chống open redirect: chỉ nhận đường dẫn nội bộ). */
    public static function safeNext(?string $next, string $default = '/dashboard'): string
    {
        if (!$next || $next[0] !== '/' || str_starts_with($next, '//') || str_contains($next, '\\') || preg_match('/[\r\n]/', $next)) {
            return $default;
        }
        return $next;
    }

    protected function pagination(int $total, int $page, int $per): array
    {
        return ['total' => $total, 'page' => $page, 'per' => $per, 'pages' => max(1, (int) ceil($total / $per))];
    }
}
