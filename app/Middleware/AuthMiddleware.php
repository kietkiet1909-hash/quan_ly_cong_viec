<?php
namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;

class AuthMiddleware
{
    public static function handle(Request $req, array $args = []): void
    {
        if (AuthService::user()) {
            return;
        }
        if ($req->isApi()) {
            Response::fail(__('error.unauthenticated'), 401);
        }
        if ($req->method === 'GET') {
            Session::put('intended', $req->path . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''));
        }
        Session::flash('warning', __('auth.login_required'));
        Response::redirect('/login');
    }
}
