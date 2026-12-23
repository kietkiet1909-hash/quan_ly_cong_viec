<?php
namespace App\Core;

use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\RoleMiddleware;

class Router
{
    private array $routes = [];

    private const MIDDLEWARE = [
        'auth'  => AuthMiddleware::class,
        'guest' => GuestMiddleware::class,
        'role'  => RoleMiddleware::class,
    ];

    public function get(string $p, array $h, array $mw = []): void  { $this->add('GET', $p, $h, $mw); }
    public function post(string $p, array $h, array $mw = []): void { $this->add('POST', $p, $h, $mw); }

    private function add(string $method, string $pattern, array $handler, array $mw): void
    {
        $regex = preg_replace_callback('#\{(\w+)\}#', function ($m) {
            $name = $m[1];
            $re = match ($name) {
                'token' => '[A-Za-z0-9_-]+',
                'code'  => '[A-Za-z-]+',
                default => '\d+',
            };
            return '(?P<' . $name . '>' . $re . ')';
        }, $pattern);
        $this->routes[] = [$method, '#^' . $regex . '$#', $handler, $mw];
    }

    public function dispatch(Request $req): void
    {
        $pathMatched = false;
        foreach ($this->routes as [$method, $regex, $handler, $mw]) {
            if (!preg_match($regex, $req->path, $m)) {
                continue;
            }
            $pathMatched = true;
            if ($method !== $req->method) {
                continue;
            }
            // CSRF cho mọi request thay đổi dữ liệu
            if ($req->method !== 'GET') {
                $token = $req->header('X-CSRF-Token') ?? ($req->body['_token'] ?? null);
                if (!Csrf::validate(is_string($token) ? $token : null)) {
                    throw new HttpException(419, __('error.csrf'));
                }
            }
            foreach ($mw as $spec) {
                [$name, $args] = array_pad(explode(':', $spec, 2), 2, '');
                $class = self::MIDDLEWARE[$name] ?? null;
                if ($class) {
                    $class::handle($req, $args === '' ? [] : explode(',', $args));
                }
            }
            $params = [];
            foreach ($m as $k => $v) {
                if (is_string($k)) {
                    $params[] = ctype_digit($v) ? (int) $v : $v;
                }
            }
            [$class, $action] = $handler;
            (new $class())->$action($req, ...$params);
            return;
        }
        throw new HttpException($pathMatched ? 405 : 404);
    }
}
