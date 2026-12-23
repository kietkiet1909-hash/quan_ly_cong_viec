<?php
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Validator;
use App\Models\User;
use App\Services\ActivityService;

class UserController extends Controller
{
    public function index(Request $r): void
    {
        $f = ['q' => $r->str('q'), 'role' => $r->str('role'), 'status' => $r->str('status')];
        $per = 10;
        $page = $this->pageNo($r);
        [$rows, $total] = User::paginate($f, $page, $per);
        $this->view('admin/users/index', ['title' => __('admin.users'), 'rows' => $rows, 'filters' => $f, 'pg' => $this->pagination($total, $page, $per)]);
    }

    public function create(Request $r): void
    {
        $this->view('admin/users/form', [
            'title' => __('admin.user_create'),
            'target' => ['id' => null, 'full_name' => '', 'username' => '', 'email' => '', 'phone' => '', 'role' => 'user', 'status' => 'active', 'language' => 'vi'],
            'action' => url('/admin/users'),
        ]);
    }

    private function rules(bool $creating): array
    {
        $rules = [
            'full_name' => 'required|max:100',
            'username'  => 'required|min:3|max:30|regex:/^[A-Za-z0-9_.]+$/',
            'email'     => 'required|email|max:190',
            'phone'     => 'nullable|max:30|regex:/^[0-9+().\s-]+$/',
            'role'      => 'required|in:admin,support,user',
            'status'    => 'required|in:active,locked',
            'language'  => 'required|in:' . implode(',', array_keys(Lang::available())),
        ];
        $rules['password'] = $creating ? 'required|password|max:200' : 'nullable|password|max:200';
        return $rules;
    }

    private function input(Request $r): array
    {
        return [
            'full_name' => $r->str('full_name'), 'username' => $r->str('username'), 'email' => mb_strtolower($r->str('email')),
            'phone' => $r->str('phone'), 'role' => $r->str('role'), 'status' => $r->str('status'),
            'language' => $r->str('language'), 'password' => (string) $r->input('password', ''),
        ];
    }

    public function store(Request $r): void
    {
        $in = $this->input($r);
        $errors = Validator::validate($in, $this->rules(true));
        if (!isset($errors['username']) && User::exists('username', $in['username'])) $errors['username'] = __('validation.unique', ['field' => __('field.username')]);
        if (!isset($errors['email']) && User::exists('email', $in['email'])) $errors['email'] = __('validation.unique', ['field' => __('field.email')]);
        if ($errors) {
            $this->backWithErrors($r, $errors, '/admin/users/create');
        }
        $id = User::create($in + ['password_hash' => password_hash($in['password'], PASSWORD_DEFAULT)]);
        ActivityService::log('user.create', 'user', $id, ['username' => $in['username']]);
        $this->flash('success', __('admin.user_created'));
        $this->redirect('/admin/users');
    }

    private function target(int $id): array
    {
        $t = User::find($id);
        if (!$t) {
            $this->abort(404);
        }
        return $t;
    }

    public function edit(Request $r, int $id): void
    {
        $this->view('admin/users/form', ['title' => __('admin.user_edit'), 'target' => $this->target($id), 'action' => url('/admin/users/' . $id . '/update')]);
    }

    public function update(Request $r, int $id): void
    {
        $me = $this->user();
        $target = $this->target($id);
        $in = $this->input($r);
        $errors = Validator::validate($in, $this->rules(false));
        if (!isset($errors['username']) && User::exists('username', $in['username'], $id)) $errors['username'] = __('validation.unique', ['field' => __('field.username')]);
        if (!isset($errors['email']) && User::exists('email', $in['email'], $id)) $errors['email'] = __('validation.unique', ['field' => __('field.email')]);
        // Không cho tự hạ quyền / tự khóa chính mình
        if ($id === (int) $me['id'] && ($in['role'] !== 'admin' || $in['status'] !== 'active')) {
            $errors['role'] = __('admin.cannot_self');
        }
        if ($errors) {
            $this->backWithErrors($r, $errors, '/admin/users/' . $id . '/edit');
        }
        $fields = array_intersect_key($in, array_flip(['full_name', 'username', 'email', 'role', 'status', 'language']));
        $fields['phone'] = $in['phone'] === '' ? null : $in['phone'];
        if ($in['password'] !== '') {
            $fields['password_hash'] = password_hash($in['password'], PASSWORD_DEFAULT);
        }
        User::update($id, $fields);
        ActivityService::log('user.update', 'user', $id, ['username' => $in['username'], 'role' => $in['role']]);
        $this->flash('success', __('admin.user_updated'));
        $this->redirect('/admin/users');
    }

    public function toggleLock(Request $r, int $id): void
    {
        $me = $this->user();
        $target = $this->target($id);
        if ($id === (int) $me['id']) {
            $this->flash('error', __('admin.cannot_self'));
            $this->redirect('/admin/users');
        }
        $new = $target['status'] === 'active' ? 'locked' : 'active';
        User::update($id, ['status' => $new]);
        ActivityService::log($new === 'locked' ? 'user.lock' : 'user.unlock', 'user', $id, ['username' => $target['username']]);
        $this->flash('success', $new === 'locked' ? __('admin.user_locked') : __('admin.user_unlocked'));
        $this->redirect('/admin/users');
    }
}
