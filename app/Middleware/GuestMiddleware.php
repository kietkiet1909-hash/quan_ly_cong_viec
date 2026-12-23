<?php
namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;

class GuestMiddleware
{
    public static function handle(Request $req, array $args = []): void
    {
        if (AuthService::user()) {
            Response::redirect('/dashboard');
        }
    }
}
