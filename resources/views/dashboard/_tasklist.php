<?php /** @var array $tasks */ ?>
<?php if (!$tasks): ?>
  <?php partial('components/empty', ['icon' => 'check-square', 'title' => __('task.empty_title'), 'text' => __('task.empty_text')]); ?>
<?php else: ?>
  <ul class="mini-list">
    <?php foreach ($tasks as $t):
      $overdue = $t['due_date'] && $t['status'] !== 'done' && $t['due_date'] < date('Y-m-d');
      $today = $t['due_date'] === date('Y-m-d'); ?>
      <li>
        <span class="color-dot" style="background:<?= e($t['project_color'] ?? $t['category_color'] ?? '#94a3b8') ?>"></span>
        <div class="grow">
          <a href="<?= e(url('/tasks/' . $t['id'])) ?>" class="truncate d-block"><?= e($t['title']) ?></a>
          <div class="text-xs muted">
            <?= $t['project_name'] ? e($t['project_name']) : e(__('task.personal')) ?>
            · <span class="<?= $overdue ? 'due-overdue' : ($today ? 'due-today' : '') ?>"><?= icon('calendar') ?><?= e(fmt_date($t['due_date']) === '—' ? __('task.no_due') : fmt_date($t['due_date'])) ?></span>
          </div>
        </div>
        <?= priority_badge($t['priority']) ?>
        <?= status_badge($t['status']) ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
