<?php
namespace App\Services;

use App\Core\Validator;
use App\Models\Project;
use App\Models\User;

class ProjectService
{
    public static function canView(array $project, array $user): bool
    {
        return $user['role'] === 'admin' || Project::isMember((int) $project['id'], (int) $user['id']);
    }

    public static function canManage(array $project, array $user): bool
    {
        return $user['role'] === 'admin' || (int) $project['owner_id'] === (int) $user['id'];
    }

    public static function normalize(array $in): array
    {
        $errors = Validator::validate($in, [
            'name'        => 'required|max:120',
            'description' => 'nullable|max:2000',
            'color'       => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'status'      => 'nullable|in:active,archived',
        ]);
        $data = [
            'name'        => trim((string) ($in['name'] ?? '')),
            'description' => ($d = trim((string) ($in['description'] ?? ''))) === '' ? null : $d,
            'color'       => $in['color'] ?? '#4f46e5',
            'status'      => in_array($in['status'] ?? 'active', ['active', 'archived'], true) ? ($in['status'] ?? 'active') : 'active',
        ];
        return [$errors, $data];
    }

    /** @return string|null mã lỗi (not_found|already|null nếu thành công) */
    public static function addMember(array $project, string $login, array $actor): ?string
    {
        $user = User::findByLogin(trim($login));
        if (!$user) {
            return 'not_found';
        }
        if (!Project::addMember((int) $project['id'], (int) $user['id'])) {
            return 'already';
        }
        ActivityService::log('project.member_add', 'project', (int) $project['id'], ['name' => $project['name'], 'username' => $user['username']]);
        NotificationService::notify((int) $user['id'], (int) $actor['id'], 'project_added', ['project' => $project['name'], 'user' => $actor['full_name']], '/projects/' . $project['id']);
        return null;
    }
}
