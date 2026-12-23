<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\ActivityLog;
use App\Services\ChatService;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function index(Request $r): void
    {
        $u = $this->user();
        $range = DashboardService::normalizeRange($r->input('range', 30));
        $data = [
            'title'    => __('nav.dashboard'),
            'range'    => $range,
            'asOf'     => date('Y-m-d H:i:s'),
            'personal' => DashboardService::personal((int) $u['id']),
            'activity' => ActivityLog::recent($u['role'] === 'admin' ? null : (int) $u['id'], 8),
            'chats'    => array_slice(ChatService::conversations($u), 0, 5),
        ];
        if ($u['role'] === 'admin') {
            $data += [
                'admin'       => DashboardService::admin($range),
                'recentUsers' => DashboardService::recentUsers(6),
                'support'     => DashboardService::support((int) $u['id']),
                'queue'       => DashboardService::recentSupport(5),
                'scope'       => 'admin',
            ];
            $this->view('dashboard/admin', $data);
            return;
        }
        if ($u['role'] === 'support') {
            $data += [
                'support'  => DashboardService::support((int) $u['id']),
                'queue'    => DashboardService::recentSupport(6),
                'upcoming' => DashboardService::upcoming((int) $u['id']),
                'scope'    => 'support',
            ];
            $this->view('dashboard/support', $data);
            return;
        }
        $data += [
            'upcoming' => DashboardService::upcoming((int) $u['id']),
            'recent'   => DashboardService::recentTasks($u, 6),
            'scope'    => 'personal',
        ];
        $this->view('dashboard/user', $data);
    }

    /** GET /api/dashboard/charts?scope=personal|admin|support&range=7|30|90 */
    public function charts(Request $r): void
    {
        $u = $this->user();
        $scope = $r->str('scope', 'personal');
        $allowed = match ($scope) {
            'admin'   => $u['role'] === 'admin',
            'support' => in_array($u['role'], ['admin', 'support'], true),
            'personal' => true,
            default   => false,
        };
        if (!$allowed) {
            Response::fail(__('error.forbidden'), 403);
        }
        $range = DashboardService::normalizeRange($r->input('range', 30));
        Response::ok(['data' => DashboardService::charts($scope, $range, (int) $u['id'])]);
    }
}
