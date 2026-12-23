<?php $u = auth(); ?>
<div id="dash" data-scope="personal" data-range="<?= (int) $range ?>">
  <div class="dash-hello">
    <div>
      <h1><?= e(__('dash.hello', ['name' => $u['full_name']])) ?></h1>
      <div class="as-of"><?= e(__('dash.as_of', ['time' => fmt_datetime($asOf)])) ?></div>
    </div>
    <div class="page-actions">
      <?php partial('dashboard/_range', ['range' => $range]); ?>
      <a class="btn btn-primary" href="<?= e(url('/tasks/create')) ?>"><?= icon('plus') ?> <?= e(__('task.create')) ?></a>
    </div>
  </div>

  <?php partial('dashboard/_personal', ['personal' => $personal]); ?>

  <div class="grid grid-main">
    <section class="card chart-box">
      <h2><?= e(__('dash.chart_flow')) ?></h2>
      <div class="chart-area" data-chart="line" data-series="created:dash.created,completed:dash.completed" data-colors="#4f46e5,#16a34a"></div>
    </section>
    <section class="card chart-box">
      <h2><?= e(__('dash.chart_status')) ?></h2>
      <div class="chart-area" data-chart="donut" data-source="status" data-prefix="status." data-colors="#64748b,#2563eb,#d97706,#16a34a"></div>
    </section>
  </div>

  <div class="grid grid-2 dash-section">
    <section class="card chart-box">
      <h2><?= e(__('dash.chart_priority')) ?></h2>
      <div class="chart-area" data-chart="cbar" data-source="priority" data-prefix="priority." data-colors="#64748b,#2563eb,#ea580c,#dc2626"></div>
    </section>
    <section class="card">
      <div class="card-header"><h2><?= e(__('dash.upcoming')) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('/tasks?scope=assigned')) ?>"><?= e(__('common.view_all')) ?></a></div>
      <?php partial('dashboard/_tasklist', ['tasks' => $upcoming]); ?>
    </section>
  </div>

  <section class="card dash-section">
    <div class="card-header"><h2><?= e(__('dash.recent_tasks')) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('/tasks')) ?>"><?= e(__('common.view_all')) ?></a></div>
    <?php partial('dashboard/_tasklist', ['tasks' => $recent]); ?>
  </section>

  <?php partial('dashboard/_lists', ['activity' => $activity, 'chats' => $chats]); ?>
</div>
