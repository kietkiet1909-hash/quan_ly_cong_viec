<?php use App\Services\ActivityService; $f = $filters; ?>
<div class="page-header">
  <div><h1><?= e(__('admin.logs')) ?></h1><p><?= e(__('admin.logs_sub')) ?></p></div>
</div>
<div class="card">
  <form class="filter-bar" method="get" action="<?= e(url('/admin/logs')) ?>" data-autosubmit role="search">
    <div class="f grow"><label for="lq"><?= e(__('common.search')) ?></label><input class="input" id="lq" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(__('admin.logs_search_ph')) ?>" maxlength="100"></div>
    <div class="f"><label for="la"><?= e(__('admin.action')) ?></label>
      <select class="input" id="la" name="action"><option value=""><?= e(__('common.all')) ?></option>
        <?php foreach (['login', 'register', 'task.', 'project.', 'user.', 'category.', 'chat.', 'password.'] as $a): ?><option value="<?= e($a) ?>"<?= selected($f['action'], $a) ?>><?= e(rtrim($a, '.')) ?></option><?php endforeach; ?></select></div>
    <div class="f"><button class="btn btn-primary" type="submit"><?= icon('search') ?> <?= e(__('common.filter')) ?></button></div>
  </form>
  <?php if (!$rows): ?>
    <?php partial('components/empty', ['icon' => 'activity', 'title' => __('admin.logs_empty')]); ?>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table responsive">
      <thead><tr><th><?= e(__('admin.time')) ?></th><th><?= e(__('admin.user')) ?></th><th><?= e(__('admin.action')) ?></th><th><?= e(__('admin.ip')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="<?= e(__('admin.time')) ?>" class="nowrap"><?= e(fmt_datetime($r['created_at'])) ?></td>
          <td data-label="<?= e(__('admin.user')) ?>"><?= $r['full_name'] ? e($r['full_name']) . ' <span class="muted text-xs">@' . e($r['username']) . '</span>' : '<span class="faint">' . e(__('common.system')) . '</span>' ?></td>
          <td data-label="<?= e(__('admin.action')) ?>"><span class="badge"><?= e($r['action']) ?></span> <span class="log-details"><?= e(ActivityService::describe($r)) ?></span></td>
          <td data-label="<?= e(__('admin.ip')) ?>" class="nowrap muted"><?= e($r['ip_address'] ?: '—') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php partial('components/pagination', ['pg' => $pg]); ?>
  <?php endif; ?>
</div>
