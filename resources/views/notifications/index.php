<?php use App\Services\NotificationService; ?>
<div class="page-header">
  <div><h1><?= e(__('nav.notifications')) ?></h1><p><?= e(__('notif.subtitle')) ?></p></div>
  <div class="page-actions">
    <form class="inline-form" method="post" action="<?= e(url('/notifications/read-all')) ?>"><?= csrf_field() ?>
      <button class="btn" type="submit"><?= icon('check') ?> <?= e(__('notif.mark_all')) ?></button></form>
  </div>
</div>
<div class="card">
  <?php if (!$items): ?>
    <?php partial('components/empty', ['icon' => 'bell', 'title' => __('notif.empty_title'), 'text' => __('notif.empty_text')]); ?>
  <?php else: ?>
    <ul class="mini-list">
      <?php foreach ($items as $n): ?>
        <li>
          <span class="stat-icon sm <?= $n['read_at'] ? '' : 'info' ?>"><?= icon($n['type'] === 'task_comment' ? 'message' : ($n['type'] === 'project_added' ? 'folder' : 'check-square')) ?></span>
          <div class="grow">
            <form class="inline-form" method="post" action="<?= e(url('/notifications/' . $n['id'] . '/read')) ?>"><?= csrf_field() ?>
              <button type="submit" class="btn-plain<?= $n['read_at'] ? '' : ' is-unread' ?>"><?= e(NotificationService::text($n)) ?></button>
            </form>
            <div class="text-xs muted" title="<?= e(fmt_datetime($n['created_at'])) ?>"><?= e(time_ago($n['created_at'])) ?></div>
          </div>
          <?php if (!$n['read_at']): ?><span class="badge badge-primary"><?= e(__('notif.new')) ?></span><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php partial('components/pagination', ['pg' => $pg]); ?>
  <?php endif; ?>
</div>
