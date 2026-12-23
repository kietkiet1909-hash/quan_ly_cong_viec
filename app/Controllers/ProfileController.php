<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\User;
use App\Services\ActivityService;
use App\Services\AuthService;

class ProfileController extends Controller
{
    public function show(Request $r): void
    {
        $this->view('profile/index', ['title' => __('nav.profile')]);
    }

    public function update(Request $r): void
    {
        $u = $this->user();
        $in = ['full_name' => $r->str('full_name'), 'email' => mb_strtolower($r->str('email')), 'phone' => $r->str('phone')];
        $errors = Validator::validate($in, ['full_name' => 'required|max:100', 'email' => 'required|email|max:190', 'phone' => 'nullable|max:30|regex:/^[0-9+().\s-]+$/']);
        if (!isset($errors['email']) && User::exists('email', $in['email'], (int) $u['id'])) {
            $errors['email'] = __('validation.unique', ['field' => __('field.email')]);
        }
        if ($errors) {
            $this->backWithErrors($r, $errors, '/profile');
        }
        User::update((int) $u['id'], ['full_name' => $in['full_name'], 'email' => $in['email'], 'phone' => $in['phone'] === '' ? null : $in['phone']]);
        ActivityService::log('profile.update', 'user', (int) $u['id']);
        $this->flash('success', __('profile.updated'));
        $this->redirect('/profile');
    }

    public function password(Request $r): void
    {
        $u = $this->user();
        $in = [
            'current_password'      => (string) $r->input('current_password', ''),
            'password'              => (string) $r->input('password', ''),
            'password_confirmation' => (string) $r->input('password_confirmation', ''),
        ];
        $errors = Validator::validate($in, ['current_password' => 'required|max:200', 'password' => 'required|password|max:200|confirmed']);
        if (!$errors && !AuthService::changePassword($u, $in['current_password'], $in['password'])) {
            $errors['current_password'] = __('profile.current_wrong');
        }
        if ($errors) {
            $this->backWithErrors($r, $errors, '/profile#security');
        }
        ActivityService::log('password.change', 'user', (int) $u['id']);
        $this->flash('success', __('profile.password_changed'));
        $this->redirect('/profile');
    }

    /** POST /api/preferences : theme, chat_sound, language (JSON). */
    public function preferences(Request $r): void
    {
        $u = $this->user();
        $fields = [];
        $theme = $r->str('theme');
        if (in_array($theme, ['light', 'dark'], true)) {
            $fields['theme'] = $theme;
            setcookie('qlcv_theme', $theme, ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'secure' => is_https()]);
        }
        if ($r->input('chat_sound') !== null && $r->input('chat_sound') !== '') {
            $fields['chat_sound'] = filter_var($r->input('chat_sound'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        $lang = $r->str('language');
        if ($lang !== '' && Lang::isValid($lang)) {
            Lang::choose($lang);
        }
        if ($fields) {
            User::update((int) $u['id'], $fields);
        }
        Response::ok();
    }
}
