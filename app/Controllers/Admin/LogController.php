<?php
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Models\ActivityLog;

class LogController extends Controller
{
    public function index(Request $r): void
    {
        $f = ['q' => $r->str('q'), 'action' => $r->str('action')];
        $per = 20;
        $page = $this->pageNo($r);
        [$rows, $total] = ActivityLog::paginate($f, $page, $per);
        $this->view('admin/logs/index', ['title' => __('admin.logs'), 'rows' => $rows, 'filters' => $f, 'pg' => $this->pagination($total, $page, $per)]);
    }
}
