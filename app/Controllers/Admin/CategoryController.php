<?php
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Category;
use App\Services\ActivityService;

class CategoryController extends Controller
{
    public function index(Request $r): void
    {
        $this->view('admin/categories/index', ['title' => __('admin.categories'), 'rows' => Category::all()]);
    }

    public function create(Request $r): void
    {
        $this->view('admin/categories/form', [
            'title' => __('admin.category_create'),
            'cat' => ['id' => null, 'color' => '#4f46e5', 'sort_order' => 0, 'is_active' => 1, 'names' => []],
            'action' => url('/admin/categories'),
        ]);
    }

    private function parse(Request $r): array
    {
        $in = ['color' => $r->str('color'), 'sort_order' => $r->str('sort_order', '0')];
        $errors = Validator::validate($in, ['color' => 'required|regex:/^#[0-9a-fA-F]{6}$/', 'sort_order' => 'required|int']);
        $names = [];
        foreach (array_keys(Lang::available()) as $code) {
            $n = $r->str('name_' . $code);
            if (mb_strlen($n) > 80) {
                $errors['name_' . $code] = __('validation.max', ['field' => __('field.name'), 'max' => 80]);
            }
            $names[$code] = $n;
        }
        if ($names[Lang::default()] === '') {
            $errors['name_' . Lang::default()] = __('validation.required', ['field' => __('field.name')]);
        }
        $data = ['color' => $in['color'], 'sort_order' => (int) $in['sort_order'], 'is_active' => $r->int('is_active') === 1 ? 1 : 0];
        return [$errors, $data, $names];
    }

    public function store(Request $r): void
    {
        [$errors, $data, $names] = $this->parse($r);
        if ($errors) {
            $this->backWithErrors($r, $errors, '/admin/categories/create');
        }
        $id = Category::save(null, $data, $names);
        ActivityService::log('category.create', 'category', $id, ['name' => $names[Lang::default()]]);
        $this->flash('success', __('admin.category_saved'));
        $this->redirect('/admin/categories');
    }

    private function find(int $id): array
    {
        $c = Category::find($id);
        if (!$c) {
            $this->abort(404);
        }
        return $c;
    }

    public function edit(Request $r, int $id): void
    {
        $this->view('admin/categories/form', ['title' => __('admin.category_edit'), 'cat' => $this->find($id), 'action' => url('/admin/categories/' . $id . '/update')]);
    }

    public function update(Request $r, int $id): void
    {
        $this->find($id);
        [$errors, $data, $names] = $this->parse($r);
        if ($errors) {
            $this->backWithErrors($r, $errors, '/admin/categories/' . $id . '/edit');
        }
        Category::save($id, $data, $names);
        ActivityService::log('category.update', 'category', $id, ['name' => $names[Lang::default()]]);
        $this->flash('success', __('admin.category_saved'));
        $this->redirect('/admin/categories');
    }

    public function destroy(Request $r, int $id): void
    {
        $c = $this->find($id);
        Category::delete($id);
        ActivityService::log('category.delete', 'category', $id, ['name' => $c['names'][Lang::default()] ?? '#' . $id]);
        $this->flash('success', __('admin.category_deleted'));
        $this->redirect('/admin/categories');
    }
}
