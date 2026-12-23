<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Project;
use App\Models\Task;
use App\Services\ActivityService;
use App\Services\ProjectService;

class ProjectController extends Controller
{
    private function load(int $id, bool $manage = false): array
    {
        $p = Project::find($id);
        $u = $this->user();
        if (!$p || !ProjectService::canView($p, $u)) {
            $this->abort(404);
        }
        if ($manage && !ProjectService::canManage($p, $u)) {
            $this->abort(403, __('error.forbidden'));
        }
        return $p;
    }

    public function index(Request $r): void
    {
        $this->view('projects/index', [
            'title'    => __('nav.projects'),
            'projects' => Project::listFor($this->user(), $r->str('q'), $r->str('status')),
            'q'        => $r->str('q'),
            'status'   => $r->str('status'),
        ]);
    }

    public function create(Request $r): void
    {
        $this->view('projects/form', [
            'title'   => __('project.create'),
            'project' => ['id' => null, 'name' => '', 'description' => '', 'color' => '#4f46e5', 'status' => 'active'],
            'action'  => url('/projects'),
        ]);
    }

    public function store(Request $r): void
    {
        [$errors, $data] = ProjectService::normalize($r->all());
        if ($errors) {
            $this->backWithErrors($r, $errors, '/projects/create');
        }
        $id = Project::create((int) $this->user()['id'], $data);
        ActivityService::log('project.create', 'project', $id, ['name' => $data['name']]);
        $this->flash('success', __('project.created'));
        $this->redirect('/projects/' . $id);
    }

    public function show(Request $r, int $id): void
    {
        $u = $this->user();
        $project = $this->load($id);
        [$tasks] = Task::search(['scope' => $u['role'] === 'admin' ? 'everyone' : 'all', 'project_id' => $id, 'sort' => 'due'], $u, 1, 100);
        $this->view('projects/show', [
            'title'     => $project['name'],
            'project'   => $project,
            'members'   => Project::members($id),
            'tasks'     => $tasks,
            'canManage' => ProjectService::canManage($project, $u),
        ]);
    }

    public function edit(Request $r, int $id): void
    {
        $project = $this->load($id, true);
        $this->view('projects/form', ['title' => __('project.edit'), 'project' => $project, 'action' => url('/projects/' . $id . '/update')]);
    }

    public function update(Request $r, int $id): void
    {
        $project = $this->load($id, true);
        [$errors, $data] = ProjectService::normalize($r->all());
        if ($errors) {
            $this->backWithErrors($r, $errors, '/projects/' . $id . '/edit');
        }
        Project::update($id, $data);
        ActivityService::log('project.update', 'project', $id, ['name' => $data['name']]);
        $this->flash('success', __('project.updated'));
        $this->redirect('/projects/' . $id);
    }

    public function destroy(Request $r, int $id): void
    {
        $project = $this->load($id, true);
        Project::delete($id);
        ActivityService::log('project.delete', 'project', $id, ['name' => $project['name']]);
        $this->flash('success', __('project.deleted'));
        $this->redirect('/projects');
    }

    public function addMember(Request $r, int $id): void
    {
        $project = $this->load($id, true);
        $login = $r->str('login');
        $res = $login === '' ? 'not_found' : ProjectService::addMember($project, $login, $this->user());
        if ($res === null) {
            $this->flash('success', __('project.member_added'));
        } else {
            $this->flash('error', $res === 'already' ? __('project.member_exists') : __('project.member_not_found'));
        }
        $this->redirect('/projects/' . $id);
    }

    public function removeMember(Request $r, int $id, int $uid): void
    {
        $project = $this->load($id, true);
        if ($uid === (int) $project['owner_id']) {
            $this->flash('error', __('project.cannot_remove_owner'));
        } else {
            Project::removeMember($id, $uid);
            ActivityService::log('project.member_remove', 'project', $id, ['name' => $project['name']]);
            $this->flash('success', __('project.member_removed'));
        }
        $this->redirect('/projects/' . $id);
    }

    /** GET /api/projects/{id}/members : thành viên có thể được giao việc (dùng trong form công việc). */
    public function membersApi(Request $r, int $id): void
    {
        $project = Project::find($id);
        $u = $this->user();
        if (!$project || !ProjectService::canView($project, $u)) {
            Response::fail(__('error.not_found'), 404);
        }
        $items = array_map(fn($m) => ['id' => (int) $m['id'], 'name' => $m['full_name']], Project::members($id));
        Response::ok(['members' => $items]);
    }
}
