<?php $u = auth(); ?>
<div id="dash" data-scope="admin" data-range="<?= (int) $range ?>">
  <div class="dash-hello">
    <div>
      <h1><?= e(__('dash.admin_title')) ?></h1>
      <div class="as-of"><?= e(__('dash.as_of', ['time' => fmt_datetime($asOf)])) ?></div>
    </div>
    <div class="page-actions">
      <?php partial('dashboard/_range', ['range' => $range]); ?>
      <a class="btn btn-primary" href="<?= e(url('/admin/users/create')) ?>"><?= icon('user-plus') ?> <?= e(__('admin.user_create')) ?></a>
    </div>
  </div>

  <div class="stat-grid">
    <?php
    partial('dashboard/_stat', ['icon' => 'users', 'label' => __('dash.users_total'), 'value' => $admin['users_total'], 'desc' => __('dash.users_active_desc', ['n' => $admin['users_active'], 'l' => $admin['users_locked']]), 'href' => url('/admin/users')]);
    partial('dashboard/_stat', ['icon' => 'zap', 'tone' => 'success', 'label' => __('dash.users_online'), 'value' => $admin['users_online'], 'desc' => __('dash.users_online_desc')]);
    partial('dashboard/_stat', ['icon' => 'user-plus', 'tone' => 'info', 'label' => __('dash.users_new'), 'value' => $admin['users_new'], 'desc' => __('dash.in_range', ['n' => $range])]);
    partial('dashboard/_stat', ['icon' => 'check-square', 'label' => __('dash.tasks_total'), 'value' => $admin['tasks_total'], 'desc' => __('dash.tasks_new_desc', ['n' => $admin['tasks_new'], 'd' => $range]), 'href' => url('/tasks?scope=everyone')]);
    partial('dashboard/_stat', ['icon' => 'bar-chart', 'tone' => 'success', 'label' => __('dash.completion_rate'), 'value' => $admin['rate'] . '%', 'desc' => __('dash.completion_desc', ['done' => $admin['tasks_done'], 'total' => $admin['tasks_total']])]);
    partial('dashboard/_stat', ['icon' => 'alert', 'tone' => 'danger', 'label' => __('dash.overdue_all'), 'value' => $admin['tasks_overdue'], 'desc' => __('dash.overdue_all_desc'), 'href' => url('/tasks?scope=everyone&due=overdue')]);
    partial('dashboard/_stat', ['icon' => 'folder', 'tone' => 'info', 'label' => __('dash.projects_all'), 'value' => $admin['projects'], 'href' => url('/projects')]);
    partial('dashboard/_stat', ['icon' => 'headphones', 'tone' => 'warning', 'label' => __('dash.support_open'), 'value' => $admin['support_open'], 'desc' => __('dash.support_open_desc'), 'href' => url('/support?status=open')]);
    ?>
  </div>

  <div class="grid grid-main">
    <section class="card chart-box">
      <h2><?= e(__('dash.chart_flow_all')) ?></h2>
      <div class="chart-area" data-chart="line" data-series="created:dash.created,completed:dash.completed" data-colors="#4f46e5,#16a34a"></div>
    </section>
    <section class="card chart-box">
      <h2><?= e(__('dash.chart_status_all')) ?></h2>
      <div class="chart-area" data-chart="donut" data-source="status" data-prefix="status." data-colors="#64748b,#2563eb,#d97706,#16a34a"></div>
    </section>
  </div>
  <div class="grid grid-2 dash-section">
    <section class="card chart-box">
      <h2><?= e(__('dash.chart_users')) ?></h2>
      <div class="chart-area" data-chart="bar" data-series="users:dash.new_users" data-colors="#0ea5a4"></div>
    </section>
    <section class="card chart-box">
      <h2><?= e(__('dash.chart_categories')) ?></h2>
      <div class="chart-area" data-chart="hbar" data-source="categories"></div>
    </section>
  </div>

  <div class="grid grid-2 dash-section">
    <section class="card">
      <div class="card-header"><h2><?= e(__('dash.new_users_list')) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/users')) ?>"><?= e(__('common.view_all')) ?></a></div>
      <ul class="mini-list">
        <?php foreach ($recentUsers as $ru): ?>
          <li><?= avatar_html($ru['full_name']) ?>
            <div class="grow"><a href="<?= e(url('/admin/users/' . $ru['id'] . '/edit')) ?>"><?= e($ru['full_name']) ?></a><div class="text-xs muted">@<?= e($ru['username']) ?> · <?= e(time_ago($ru['created_at'])) ?></div></div>
            <span class="badge role-<?= e($ru['role']) ?>"><?= e(__('role.' . $ru['role'])) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <section class="card">
      <div class="card-header"><h2><?= e(__('dash.support_queue')) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('/support')) ?>"><?= e(__('common.view_all')) ?></a></div>
      <?php partial('dashboard/_queue', ['queue' => $queue]); ?>
    </section>
  </div>

  <?php partial('dashboard/_lists', ['activity' => $activity, 'chats' => $chats]); ?>
</div>
