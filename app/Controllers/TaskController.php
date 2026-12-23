<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskService;

class TaskController extends Controller
{
    private function loadTask(int $id): array
    {
        $task = Task::find($id);
        // 404 cho cả trường hợp không có quyền để không lộ sự tồn tại của công việc
        if (!$task || !TaskService::canView($task, $this->user())) {
            $this->abort(404);
        }
        return $task;
    }

    public function index(Request $r): void
    {
        $u = $this->user();
        $scope = $r->str('scope', 'all');
        if (!in_array($scope, ['all', 'assigned', 'created'], true) && !($scope === 'everyone' && $u['role'] === 'admin')) {
            $scope = 'all';
        }
        $filters = [
            'q'           => $r->str('q'),
            'status'      => $r->str('status'),
            'priority'    => $r->str('priority'),
            'category_id' => $r->int('category_id'),
            'project_id'  => $r->int('project_id'),
            'due'         => $r->str('due'),
            'sort'        => $r->str('sort', 'due'),
            'scope'       => $scope,
        ];
        $view = $r->str('view', 'list') === 'board' ? 'board' : 'list';
        $per = $view === 'board' ? 200 : (int) config('app.per_page', 10);
        $page = $view === 'board' ? 1 : $this->pageNo($r);
        [$tasks, $total] = Task::search($filters, $u, $page, $per);

        $this->view('tasks/index', [
            'title'      => __('nav.tasks'),
            'tasks'      => $tasks,
            'filters'    => $filters,
            'viewMode'   => $view,
            'pg'         => $this->pagination($total, $page, $per),
            'categories' => Category::all(true),
            'projects'   => Project::selectable($u),
            'canEveryone' => $u['role'] === 'admin',
        ]);
    }

    private function formData(array $u, array $task, ?int $projectId): array
    {
        return [
            'task'       => $task,
            'projects'   => Project::selectable($u),
            'categories' => Category::all(true),
            'assignees'  => TaskService::assigneeOptions($u, $projectId),
        ];
    }

    public function create(Request $r): void
    {
        $u = $this->user();
        $projectId = $r->int('project_id') ?: null;
        if ($projectId && !Project::isMember($projectId, (int) $u['id']) && $u['role'] !== 'admin') {
            $projectId = null;
        }
        $status = in_array($r->str('status'), TASK_STATUSES, true) ? $r->str('status') : 'todo';
        $task = ['id' => null, 'title' => '', 'description' => '', 'status' => $status, 'priority' => 'medium', 'due_date' => '',
                 'project_id' => $projectId, 'category_id' => null, 'assignee_id' => $u['id']];
        $this->view('tasks/form', $this->formData($u, $task, $projectId) + ['title' => __('task.create'), 'action' => url('/tasks')]);
    }

    public function store(Request $r): void
    {
        $u = $this->user();
        [$errors, $data] = TaskService::normalize($r->all(), $u);
        if ($errors) {
            $this->backWithErrors($r, $errors, '/tasks/create' . ($r->int('project_id') ? '?project_id=' . $r->int('project_id') : ''));
        }
        $id = TaskService::create($data, $u);
        $this->flash('success', __('task.created'));
        $this->redirect('/tasks/' . $id);
    }

    public function show(Request $r, int $id): void
    {
        $u = $this->user();
        $task = $this->loadTask($id);
        $this->view('tasks/show', [
            'title'       => $task['title'],
            'task'        => $task,
            'checklist'   => Task::checklist($id),
            'comments'    => Task::comments($id),
            'canEdit'     => TaskService::canEdit($task, $u),
            'canProgress' => TaskService::canUpdateProgress($task, $u),
        ]);
    }

    public function edit(Request $r, int $id): void
    {
        $u = $this->user();
        $task = $this->loadTask($id);
        if (!TaskService::canEdit($task, $u)) {
            $this->abort(403, __('error.forbidden'));
        }
        $this->view('tasks/form', $this->formData($u, $task, $task['project_id'] ? (int) $task['project_id'] : null) + [
            'title' => __('task.edit'), 'action' => url('/tasks/' . $id . '/update'),
        ]);
    }

    public function update(Request $r, int $id): void
    {
        $u = $this->user();
        $task = $this->loadTask($id);
        if (!TaskService::canEdit($task, $u)) {
            $this->abort(403, __('error.forbidden'));
        }
        [$errors, $data] = TaskService::normalize($r->all(), $u, $task);
        if ($errors) {
            $this->backWithErrors($r, $errors, '/tasks/' . $id . '/edit');
        }
        TaskService::update($task, $data, $u);
        $this->flash('success', __('task.updated'));
        $this->redirect('/tasks/' . $id);
    }

    public function destroy(Request $r, int $id): void
    {
        $u = $this->user();
        $task = $this->loadTask($id);
        if (!TaskService::canEdit($task, $u)) {
            $this->abort(403, __('error.forbidden'));
        }
        TaskService::delete($task);
        $this->flash('success', __('task.deleted'));
        $this->redirect('/tasks');
    }

    /** POST /tasks/{id}/status (JSON) */
    public function status(Request $r, int $id): void
    {
        $u = $this->user();
        $task = $this->loadTask($id);
        $status = $r->str('status');
        if (!in_array($status, TASK_STATUSES, true)) {
            Response::fail(__('error.invalid'), 422);
        }
        if (!TaskService::canUpdateProgress($task, $u)) {
            Response::fail(__('error.forbidden'), 403);
        }
        if ($task['status'] !== $status) {
            TaskService::changeStatus($task, $status, $u);
        }
        Response::ok(['status' => $status, 'label' => __('status.' . $status), 'message' => __('task.status_changed')]);
    }

    public function addComment(Request $r, int $id): void
    {
        $u = $this->user();
        $task = $this->loadTask($id);
        $body = $r->str('body');
        $errors = Validator::validate(['body' => $body], ['body' => 'required|max:2000']);
        if ($errors) {
            Session::flash('error', $errors['body']);
            $this->redirect('/tasks/' . $id . '#comments');
        }
        TaskService::addComment($task, $u, $body);
        $this->flash('success', __('task.comment_added'));
        $this->redirect('/tasks/' . $id . '#comments');
    }

    public function deleteComment(Request $r, int $id, int $cid): void
    {
        $u = $this->user();
        $task = $this->loadTask($id);
        $c = Task::findComment($cid);
        if (!$c || (int) $c['task_id'] !== $id) {
            $this->abort(404);
        }
        if ((int) $c['user_id'] !== (int) $u['id'] && !TaskService::canEdit($task, $u)) {
            $this->abort(403, __('error.forbidden'));
        }
        Task::deleteComment($cid);
        $this->flash('success', __('task.comment_deleted'));
        $this->redirect('/tasks/' . $id . '#comments');
    }

    // ---- Checklist (JSON) ----
    private function checklistTask(int $id): array
    {
        $task = $this->loadTask($id);
        if (!TaskService::canUpdateProgress($task, $this->user())) {
            Response::fail(__('error.forbidden'), 403);
        }
        return $task;
    }

    public function checklistAdd(Request $r, int $id): void
    {
        $this->checklistTask($id);
        $content = $r->str('content');
        $errors = Validator::validate(['content' => $content], ['content' => 'required|max:255']);
        if ($errors) {
            Response::fail($errors['content'], 422, $errors);
        }
        Task::addChecklistItem($id, $content);
        Response::ok(['items' => Task::checklist($id)]);
    }

    public function checklistToggle(Request $r, int $id, int $iid): void
    {
        $this->checklistTask($id);
        Task::toggleChecklistItem($id, $iid);
        Response::ok(['items' => Task::checklist($id)]);
    }

    public function checklistDelete(Request $r, int $id, int $iid): void
    {
        $this->checklistTask($id);
        Task::deleteChecklistItem($id, $iid);
        Response::ok(['items' => Task::checklist($id)]);
    }
}
