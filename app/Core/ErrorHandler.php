<?php
namespace App\Core;

use Throwable;

class ErrorHandler
{
    public static function handle(Throwable $e, Request $req): void
    {
        if ($e instanceof HttpException) {
            $status = $e->status;
            $message = $e->getMessage();
        } else {
            $status = 500;
            app_log(get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            $message = Config::get('app.debug') ? $e->getMessage() : '';
        }
        if ($message === '') {
            $message = __('error.' . $status) !== 'error.' . $status ? __('error.' . $status) : __('error.500');
        }
        if (headers_sent()) {
            return;
        }
        if ($req->isApi()) {
            Response::fail($message, $status, $e instanceof HttpException ? $e->errors : []);
        }
        Response::status($status);
        try {
            View::render('errors/error', ['title' => (string) $status, 'status' => $status, 'message' => $message], 'public');
        } catch (Throwable $inner) {
            echo '<!DOCTYPE html><meta charset="utf-8"><title>' . (int) $status . '</title><h1>' . (int) $status . '</h1><p>' . e($message) . '</p>';
        }
    }
}
