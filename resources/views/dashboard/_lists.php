<?php
/** Danh sách dùng chung: hoạt động gần đây + hội thoại gần đây */
use App\Services\ActivityService;
/** @var array $activity @var array $chats */
?>
<div class="grid grid-2 dash-section">
  <section class="card">
    <div class="card-header"><h2><?= e(__('dash.recent_activity')) ?></h2></div>
    <?php if (!$activity): ?>
      <?php partial('components/empty', ['icon' => 'activity', 'title' => __('dash.no_activity')]); ?>
    <?php else: foreach ($activity as $a): ?>
      <div class="activity-item"><span class="activity-dot"></span>
        <div class="grow">
          <div><b><?= e($a['full_name'] ?? __('common.system')) ?></b> — <?= e(ActivityService::describe($a)) ?></div>
          <div class="text-xs faint" title="<?= e(fmt_datetime($a['created_at'])) ?>"><?= e(time_ago($a['created_at'])) ?></div>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </section>
  <section class="card">
    <div class="card-header"><h2><?= e(__('dash.recent_chats')) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('/chat')) ?>"><?= e(__('common.view_all')) ?></a></div>
    <?php if (!$chats): ?>
      <?php partial('components/empty', ['icon' => 'message', 'title' => __('dash.no_chats'), 'text' => __('dash.no_chats_text')]); ?>
    <?php else: ?>
      <ul class="mini-list">
        <?php foreach ($chats as $c): ?>
          <li>
            <?= avatar_html($c['title']) ?>
            <div class="grow">
              <a href="<?= e(url('/chat?c=' . $c['id'])) ?>"><?= e($c['title']) ?></a>
              <div class="text-xs muted truncate"><?= e($c['preview'] ?: __('chat.no_messages')) ?></div>
            </div>
            <?php if ($c['unread'] > 0): ?><span class="chat-unread"><?= (int) $c['unread'] ?></span><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
