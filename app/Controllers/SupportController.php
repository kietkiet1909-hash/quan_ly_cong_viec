<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Conversation;
use App\Services\DashboardService;

/** Hàng đợi hỗ trợ dành cho Support/Admin. */
class SupportController extends Controller
{
    public function index(Request $r): void
    {
        $u = $this->user();
        $filters = ['status' => $r->str('status'), 'assigned' => $r->str('assigned'), 'q' => $r->str('q'), 'me' => (int) $u['id']];
        $per = 12;
        $page = $this->pageNo($r);
        [$rows, $total] = Conversation::supportQueue($filters, $page, $per);
        $this->view('support/index', [
            'title'   => __('nav.support'),
            'rows'    => $rows,
            'filters' => $filters,
            'pg'      => $this->pagination($total, $page, $per),
            'stats'   => DashboardService::support((int) $u['id']),
        ]);
    }
}
