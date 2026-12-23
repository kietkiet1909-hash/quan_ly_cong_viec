<?php $u = auth(); ?>
<div id="dash" data-scope="support" data-range="<?= (int) $range ?>">
  <div class="dash-hello">
    <div>
      <h1><?= e(__('dash.support_title', ['name' => $u['full_name']])) ?></h1>
      <div class="as-of"><?= e(__('dash.as_of', ['time' => fmt_datetime($asOf)])) ?></div>
    </div>
    <div class="page-actions">
      <?php partial('dashboard/_range', ['range' => $range]); ?>
      <a class="btn btn-primary" href="<?= e(url('/support')) ?>"><?= icon('headphones') ?> <?= e(__('nav.support')) ?></a>
    </div>
  </div>

  <div class="stat-grid">
    <?php
    partial('dashboard/_stat', ['icon' => 'inbox', 'tone' => 'warning', 'label' => __('dash.sup_open'), 'value' => $support['open_count'], 'desc' => __('dash.sup_open_desc'), 'href' => url('/support?status=open')]);
    partial('dashboard/_stat', ['icon' => 'clock', 'tone' => 'info', 'label' => __('dash.sup_pending'), 'value' => $support['pending_count'], 'desc' => __('dash.sup_pending_desc'), 'href' => url('/support?status=pending')]);
    partial('dashboard/_stat', ['icon' => 'alert', 'tone' => 'danger', 'label' => __('dash.sup_unassigned'), 'value' => $support['unassigned'], 'desc' => __('dash.sup_unassigned_desc'), 'href' => url('/support?assigned=none')]);
    partial('dashboard/_stat', ['icon' => 'user', 'label' => __('dash.sup_mine'), 'value' => $support['mine'], 'desc' => __('dash.sup_mine_desc'), 'href' => url('/support?assigned=me')]);
    partial('dashboard/_stat', ['icon' => 'check', 'tone' => 'success', 'label' => __('dash.sup_closed'), 'value' => $support['closed_count'], 'href' => url('/support?status=closed')]);
    ?>
  </div>

  <div class="grid grid-main">
    <section class="card chart-box">
      <h2><?= e(__('dash.chart_support')) ?></h2>
      <div class="chart-area" data-chart="line" data-series="opened:dash.sup_opened,messages:dash.sup_messages" data-colors="#4f46e5,#0ea5a4"></div>
    </section>
    <section class="card chart-box">
      <h2><?= e(__('dash.chart_support_status')) ?></h2>
      <div class="chart-area" data-chart="donut" data-source="status" data-prefix="conv.status." data-colors="#16a34a,#d97706,#64748b"></div>
    </section>
  </div>

  <div class="grid grid-2 dash-section">
    <section class="card">
      <div class="card-header"><h2><?= e(__('dash.support_queue')) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('/support')) ?>"><?= e(__('common.view_all')) ?></a></div>
      <?php partial('dashboard/_queue', ['queue' => $queue]); ?>
    </section>
    <section class="card">
      <div class="card-header"><h2><?= e(__('dash.my_tasks')) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('/tasks?scope=assigned')) ?>"><?= e(__('common.view_all')) ?></a></div>
      <div class="stat-desc stat-desc-pad"><?= e(__('dash.my_tasks_sum', ['open' => $personal['open_tasks'], 'overdue' => $personal['overdue']])) ?></div>
      <?php partial('dashboard/_tasklist', ['tasks' => $upcoming]); ?>
    </section>
  </div>

  <?php partial('dashboard/_lists', ['activity' => $activity, 'chats' => $chats]); ?>
</div>
