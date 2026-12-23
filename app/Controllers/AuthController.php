<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;
use App\Services\ActivityService;
use App\Services\AuthService;

class AuthController extends Controller
{
    public function showLogin(Request $r): void
    {
        $this->view('auth/login', ['title' => __('auth.login')], 'public');
    }

    public function login(Request $r): void
    {
        $login = $r->str('login');
        $password = (string) $r->input('password', '');
        $errors = Validator::validate(['login' => $login, 'password' => $password], ['login' => 'required|max:190', 'password' => 'required|max:200']);
        if ($errors) {
            $this->backWithErrors($r, $errors, '/login');
        }
        $res = AuthService::attempt($login, $password, $r->ip());
        if (!$res['ok']) {
            Session::flashInput(['login' => $login]);
            $msg = match ($res['reason']) {
                'throttled' => __('auth.throttled', ['minutes' => config('app.security.login_window_minutes')]),
                'locked'    => __('auth.locked'),
                default     => __('auth.invalid'),
            };
            Session::flash('error', $msg);
            $this->redirect('/login');
        }
        AuthService::login($res['user']);
        ActivityService::log('login', 'user', (int) $res['user']['id'], null, (int) $res['user']['id']);
        $next = Session::pull('intended');
        Session::flash('success', __('auth.welcome_back', ['name' => $res['user']['full_name']]));
        $this->redirect(self::safeNext(is_string($next) ? $next : null));
    }

    public function showRegister(Request $r): void
    {
        $this->view('auth/register', ['title' => __('auth.register')], 'public');
    }

    public function register(Request $r): void
    {
        $in = [
            'full_name'             => $r->str('full_name'),
            'username'              => $r->str('username'),
            'email'                 => mb_strtolower($r->str('email')),
            'password'              => (string) $r->input('password', ''),
            'password_confirmation' => (string) $r->input('password_confirmation', ''),
        ];
        $errors = Validator::validate($in, [
            'full_name' => 'required|max:100',
            'username'  => 'required|min:3|max:30|regex:/^[A-Za-z0-9_.]+$/',
            'email'     => 'required|email|max:190',
            'password'  => 'required|password|max:200|confirmed',
        ]);
        if (!isset($errors['username']) && User::exists('username', $in['username'])) {
            $errors['username'] = __('validation.unique', ['field' => __('field.username')]);
        }
        if (!isset($errors['email']) && User::exists('email', $in['email'])) {
            $errors['email'] = __('validation.unique', ['field' => __('field.email')]);
        }
        if ($errors) {
            $this->backWithErrors($r, $errors, '/register');
        }
        $id = AuthService::register($in);
        $user = User::find($id);
        AuthService::login($user);
        ActivityService::log('register', 'user', $id, ['username' => $in['username']], $id);
        Session::flash('success', __('auth.registered'));
        $this->redirect('/dashboard');
    }

    public function showForgot(Request $r): void
    {
        $this->view('auth/forgot', ['title' => __('auth.forgot_title'), 'devLink' => Session::pull('dev_reset_link')], 'public');
    }

    public function forgot(Request $r): void
    {
        $email = $r->str('email');
        $errors = Validator::validate(['email' => $email], ['email' => 'required|email|max:190']);
        if ($errors) {
            $this->backWithErrors($r, $errors, '/forgot-password');
        }
        $link = AuthService::requestReset($email);
        if ($link) {
            Session::put('dev_reset_link', $link); // chỉ khi APP_ENV=local và chưa cấu hình SMTP
        }
        // Luôn trả cùng một thông báo để không tiết lộ email có tồn tại hay không
        Session::flash('success', __('auth.reset_sent'));
        $this->redirect('/forgot-password');
    }

    public function showReset(Request $r, string $token): void
    {
        $valid = AuthService::findValidReset($token) !== null;
        $this->view('auth/reset', ['title' => __('auth.reset_title'), 'token' => $token, 'valid' => $valid], 'public');
    }

    public function reset(Request $r, string $token): void
    {
        $in = ['password' => (string) $r->input('password', ''), 'password_confirmation' => (string) $r->input('password_confirmation', '')];
        $errors = Validator::validate($in, ['password' => 'required|password|max:200|confirmed']);
        if ($errors) {
            $this->backWithErrors($r, $errors, '/reset-password/' . $token);
        }
        if (!AuthService::resetPassword($token, $in['password'])) {
            Session::flash('error', __('auth.reset_invalid'));
            $this->redirect('/forgot-password');
        }
        Session::flash('success', __('auth.reset_done'));
        $this->redirect('/login');
    }

    public function logout(Request $r): void
    {
        ActivityService::log('logout', 'user', AuthService::id());
        AuthService::logout();
        Session::start();
        Session::flash('success', __('auth.logged_out'));
        $this->redirect('/login');
    }
}
