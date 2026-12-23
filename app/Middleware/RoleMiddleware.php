<?php
namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Services\AuthService;

/** Kiểm tra vai trò ở phía server, ví dụ 'role:admin' hoặc 'role:admin,support'. */
class RoleMiddleware
{
    public static function handle(Request $req, array $roles = []): void
    {
        $user = AuthService::user();
        if (!$user || !in_array($user['role'], $roles, true)) {
            throw new HttpException(403, __('error.forbidden'));
        }
    }
}
