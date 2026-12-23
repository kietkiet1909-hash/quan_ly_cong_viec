<?php /** @var array $queue */ ?>
<?php if (!$queue): ?>
  <?php partial('components/empty', ['icon' => 'headphones', 'title' => __('support.empty_title'), 'text' => __('support.empty_text')]); ?>
<?php else: ?>
  <ul class="mini-list">
    <?php foreach ($queue as $q): ?>
      <li>
        <?= avatar_html($q['creator_name']) ?>
        <div class="grow">
          <a href="<?= e(url('/chat?c=' . $q['id'])) ?>"><?= e($q['subject']) ?></a>
          <div class="text-xs muted"><?= e($q['creator_name']) ?> · <?= e(time_ago($q['last_message_at'] ?? $q['created_at'])) ?></div>
        </div>
        <span class="badge conv-<?= e($q['status']) ?>"><?= e(__('conv.status.' . $q['status'])) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
