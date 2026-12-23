<?php
namespace App\Services;

use App\Core\DB;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;

class TaskService
{
    public static function canView(array $task, array $user): bool
    {
        if ($user['role'] === 'admin') {
            return true;
        }
        $uid = (int) $user['id'];
        if ((int) $task['creator_id'] === $uid || (int) ($task['assignee_id'] ?? 0) === $uid) {
            return true;
        }
        return $task['project_id'] && Project::isMember((int) $task['project_id'], $uid);
    }

    /** Sửa toàn bộ / xóa: admin, người tạo, hoặc chủ dự án. */
    public static function canEdit(array $task, array $user): bool
    {
        if ($user['role'] === 'admin' || (int) $task['creator_id'] === (int) $user['id']) {
            return true;
        }
        return $task['project_id'] && (int) $task['project_owner_id'] === (int) $user['id'];
    }

    /** Đổi trạng thái / checklist: người được sửa + người được giao. */
    public static function canUpdateProgress(array $task, array $user): bool
    {
        return self::canEdit($task, $user) || (int) ($task['assignee_id'] ?? 0) === (int) $user['id'];
    }

    /** Dự án -> thành viên có thể được giao việc. */
    public static function assigneeOptions(array $user, ?int $projectId): array
    {
        if ($projectId) {
            return Project::members($projectId);
        }
        return [['id' => $user['id'], 'full_name' => $user['full_name'], 'username' => $user['username']]];
    }

    /**
     * Kiểm tra & chuẩn hóa dữ liệu form công việc.
     * @return array [errors, data]
     */
    public static function normalize(array $in, array $user, ?array $existing = null): array
    {
        $errors = Validator::validate($in, [
            'title'       => 'required|max:200',
            'description' => 'nullable|max:5000',
            'status'      => 'required|in:' . implode(',', TASK_STATUSES),
            'priority'    => 'required|in:' . implode(',', TASK_PRIORITIES),
            'due_date'    => 'nullable|date',
            'project_id'  => 'nullable|int',
            'category_id' => 'nullable|int',
            'assignee_id' => 'nullable|int',
        ]);

        $projectId = ($in['project_id'] ?? '') !== '' ? (int) $in['project_id'] : null;
        $categoryId = ($in['category_id'] ?? '') !== '' ? (int) $in['category_id'] : null;
        $assigneeId = ($in['assignee_id'] ?? '') !== '' ? (int) $in['assignee_id'] : null;

        if (!isset($errors['project_id']) && $projectId) {
            $unchanged = $existing && (int) $existing['project_id'] === $projectId;
            $project = Project::find($projectId);
            $allowed = $project && ($unchanged || $user['role'] === 'admin' || ($project['status'] === 'active' && Project::isMember($projectId, (int) $user['id'])));
            if (!$allowed) {
                $errors['project_id'] = __('validation.invalid', ['field' => __('field.project_id')]);
            }
        }
        if (!isset($errors['category_id']) && $categoryId) {
            $cat = Category::find($categoryId);
            $unchanged = $existing && (int) $existing['category_id'] === $categoryId;
            if (!$cat || (!$cat['is_active'] && !$unchanged)) {
                $errors['category_id'] = __('validation.invalid', ['field' => __('field.category_id')]);
            }
        }
        if (!isset($errors['assignee_id']) && $assigneeId && !isset($errors['project_id'])) {
            $ok = false;
            if ($projectId) {
                $ok = Project::isMember($projectId, $assigneeId);
            } elseif ($user['role'] === 'admin') {
                $target = User::find($assigneeId);
                $ok = $target && $target['status'] === 'active';
            } else {
                $ok = $assigneeId === (int) $user['id'];
            }
            if (!$ok) {
                $errors['assignee_id'] = __('task.assignee_invalid');
            }
        }

        $data = [
            'title'       => trim((string) ($in['title'] ?? '')),
            'description' => ($d = trim((string) ($in['description'] ?? ''))) === '' ? null : $d,
            'status'      => $in['status'] ?? 'todo',
            'priority'    => $in['priority'] ?? 'medium',
            'due_date'    => ($in['due_date'] ?? '') !== '' ? $in['due_date'] : null,
            'project_id'  => $projectId,
            'category_id' => $categoryId,
            'assignee_id' => $assigneeId,
        ];
        return [$errors, $data];
    }

    public static function create(array $data, array $user): int
    {
        $data['creator_id'] = (int) $user['id'];
        $id = Task::create($data);
        ActivityService::log('task.create', 'task', $id, ['title' => $data['title']]);
        if ($data['assignee_id']) {
            NotificationService::notify((int) $data['assignee_id'], (int) $user['id'], 'task_assigned', ['task' => $data['title'], 'user' => $user['full_name']], '/tasks/' . $id);
        }
        return $id;
    }

    public static function update(array $task, array $data, array $user): void
    {
        Task::update((int) $task['id'], $data);
        ActivityService::log('task.update', 'task', (int) $task['id'], ['title' => $data['title']]);
        $actor = (int) $user['id'];
        $link = '/tasks/' . $task['id'];
        if ($data['assignee_id'] && (int) $data['assignee_id'] !== (int) ($task['assignee_id'] ?? 0)) {
            NotificationService::notify((int) $data['assignee_id'], $actor, 'task_assigned', ['task' => $data['title'], 'user' => $user['full_name']], $link);
        }
        if ($data['status'] !== $task['status']) {
            self::notifyStatus($task, $data['status'], $data['title'], $user);
        }
    }

    public static function changeStatus(array $task, string $status, array $user): void
    {
        Task::setStatus((int) $task['id'], $status);
        ActivityService::log('task.status', 'task', (int) $task['id'], ['title' => $task['title'], 'status' => $status]);
        self::notifyStatus($task, $status, $task['title'], $user);
    }

    private static function notifyStatus(array $task, string $status, string $title, array $user): void
    {
        $payload = ['task' => $title, 'user' => $user['full_name'], 'status' => $status];
        foreach (array_unique(array_filter([(int) $task['creator_id'], (int) ($task['assignee_id'] ?? 0)])) as $uid) {
            NotificationService::notify($uid, (int) $user['id'], 'task_status', $payload, '/tasks/' . $task['id']);
        }
    }

    public static function addComment(array $task, array $user, string $body): void
    {
        $id = Task::addComment((int) $task['id'], (int) $user['id'], $body);
        ActivityService::log('task.comment', 'task', (int) $task['id'], ['title' => $task['title']]);
        foreach (array_unique(array_filter([(int) $task['creator_id'], (int) ($task['assignee_id'] ?? 0)])) as $uid) {
            NotificationService::notify($uid, (int) $user['id'], 'task_comment', ['task' => $task['title'], 'user' => $user['full_name']], '/tasks/' . $task['id'] . '#comment-' . $id);
        }
    }

    public static function delete(array $task): void
    {
        Task::delete((int) $task['id']);
        ActivityService::log('task.delete', 'task', (int) $task['id'], ['title' => $task['title']]);
    }
}
