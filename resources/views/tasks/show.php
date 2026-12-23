<?php
/** @var array $task @var array $checklist @var array $comments @var bool $canEdit @var bool $canProgress */
$u = auth();
$today = date('Y-m-d');
$overdue = $task['due_date'] && $task['status'] !== 'done' && $task['due_date'] < $today;
$done = count(array_filter($checklist, fn($i) => $i['is_done']));
$pct = $checklist ? (int) round($done * 100 / count($checklist)) : 0;
?>
<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="<?= e(url('/tasks')) ?>"><?= e(__('nav.tasks')) ?></a>
      <?php if ($task['project_id']): ?> / <a href="<?= e(url('/projects/' . $task['project_id'])) ?>"><?= e($task['project_name']) ?></a><?php endif; ?></div>
    <h1><?= e($task['title']) ?></h1>
    <div class="task-meta"><?= status_badge($task['status']) ?> <?= priority_badge($task['priority']) ?>
      <?php if ($task['category_name']): ?><span class="cat-chip"><span class="color-dot" style="background:<?= e($task['category_color']) ?>"></span><?= e($task['category_name']) ?></span><?php endif; ?></div>
  </div>
  <div class="page-actions">
    <?php if ($canEdit): ?>
      <a class="btn" href="<?= e(url('/tasks/' . $task['id'] . '/edit')) ?>"><?= icon('edit') ?> <?= e(__('common.edit')) ?></a>
      <form class="inline-form" method="post" action="<?= e(url('/tasks/' . $task['id'] . '/delete')) ?>" data-confirm="<?= e(__('task.confirm_delete', ['title' => $task['title']])) ?>"><?= csrf_field() ?>
        <button class="btn btn-danger" type="submit"><?= icon('trash') ?> <?= e(__('common.delete')) ?></button></form>
    <?php endif; ?>
  </div>
</div>

<div class="grid grid-main">
  <div>
    <section class="card mb-4">
      <div class="card-header"><h2><?= e(__('field.description')) ?></h2></div>
      <div class="card-body"><?php if ($task['description']): ?><p class="pre-wrap"><?= e($task['description']) ?></p><?php else: ?><span class="muted"><?= e(__('task.no_description')) ?></span><?php endif; ?></div>
    </section>

    <section class="card mb-4" id="checklist" data-task="<?= (int) $task['id'] ?>" data-can="<?= $canProgress ? '1' : '0' ?>">
      <div class="card-header"><h2><?= e(__('task.checklist')) ?></h2><span class="text-sm muted" id="ck-summary"><?= $done ?>/<?= count($checklist) ?></span></div>
      <div class="card-body">
        <div class="progress mb-3"><span id="ck-progress" style="width:<?= $pct ?>%"></span></div>
        <ul class="checklist" id="ck-list">
          <?php foreach ($checklist as $i): ?>
            <li class="<?= $i['is_done'] ? 'done' : '' ?>" data-id="<?= (int) $i['id'] ?>">
              <input type="checkbox" class="ck-toggle" <?= checked($i['is_done']) ?><?= $canProgress ? '' : ' disabled' ?> aria-label="<?= e($i['content']) ?>">
              <span class="ck-text"><?= e($i['content']) ?></span>
              <?php if ($canProgress): ?><button type="button" class="btn btn-ghost btn-icon ck-del" aria-label="<?= e(__('common.delete')) ?>"><?= icon('x') ?></button><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <p class="muted text-sm" id="ck-empty"<?= $checklist ? ' hidden' : '' ?>><?= e(__('task.checklist_empty')) ?></p>
        <?php if ($canProgress): ?>
          <form class="flex gap-2 mt-3" id="ck-form">
            <input class="input" id="ck-input" maxlength="255" placeholder="<?= e(__('task.checklist_add_ph')) ?>" aria-label="<?= e(__('task.checklist_add_ph')) ?>">
            <button class="btn btn-primary" type="submit"><?= icon('plus') ?> <?= e(__('common.add')) ?></button>
          </form>
        <?php endif; ?>
      </div>
    </section>

    <section class="card" id="comments">
      <div class="card-header"><h2><?= e(__('task.comments')) ?> (<?= count($comments) ?>)</h2></div>
      <div class="card-body">
        <?php if (!$comments): ?><p class="muted"><?= e(__('task.comments_empty')) ?></p><?php endif; ?>
        <?php foreach ($comments as $c): ?>
          <div class="comment" id="comment-<?= (int) $c['id'] ?>">
            <?= avatar_html($c['full_name']) ?>
            <div class="comment-body">
              <div class="flex items-center gap-2"><b><?= e($c['full_name']) ?></b><span class="text-xs faint" title="<?= e(fmt_datetime($c['created_at'])) ?>"><?= e(time_ago($c['created_at'])) ?></span>
                <?php if ((int) $c['user_id'] === (int) $u['id'] || $canEdit): ?>
                  <form class="inline-form" method="post" action="<?= e(url('/tasks/' . $task['id'] . '/comments/' . $c['id'] . '/delete')) ?>" data-confirm="<?= e(__('task.confirm_delete_comment')) ?>"><?= csrf_field() ?>
                    <button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash') ?></button></form>
                <?php endif; ?>
              </div>
              <p class="comment-text"><?= e($c['body']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
        <form method="post" action="<?= e(url('/tasks/' . $task['id'] . '/comments')) ?>" class="mt-4">
          <?= csrf_field() ?>
          <label for="body" class="sr-only"><?= e(__('task.write_comment')) ?></label>
          <textarea class="input" id="body" name="body" required maxlength="2000" rows="3" placeholder="<?= e(__('task.write_comment')) ?>"></textarea>
          <button class="btn btn-primary mt-3" type="submit"><?= icon('send') ?> <?= e(__('task.post_comment')) ?></button>
        </form>
      </div>
    </section>
  </div>

  <aside>
    <section class="card mb-4">
      <div class="card-header"><h2><?= e(__('task.details')) ?></h2></div>
      <div class="card-body">
        <dl class="detail-list">
          <dt><?= e(__('field.status')) ?></dt>
          <dd><?php if ($canProgress): ?>
            <select class="input status-select" data-status-select data-task="<?= (int) $task['id'] ?>" aria-label="<?= e(__('field.status')) ?>">
              <?php foreach (TASK_STATUSES as $s): ?><option value="<?= e($s) ?>"<?= selected($task['status'], $s) ?>><?= e(__('status.' . $s)) ?></option><?php endforeach; ?>
            </select><?php else: echo status_badge($task['status']); endif; ?></dd>
          <dt><?= e(__('field.priority')) ?></dt><dd><?= priority_badge($task['priority']) ?></dd>
          <dt><?= e(__('field.due_date')) ?></dt><dd class="<?= $overdue ? 'due-overdue' : '' ?>"><?= e($task['due_date'] ? fmt_date($task['due_date']) : '—') ?><?= $overdue ? ' · ' . e(__('task.overdue')) : '' ?></dd>
          <dt><?= e(__('field.assignee_id')) ?></dt>
          <dd><?php if ($task['assignee_name']): ?><span class="user-cell"><?= avatar_html($task['assignee_name'], 'sm') ?><?= e($task['assignee_name']) ?></span><?php else: ?>—<?php endif; ?></dd>
          <dt><?= e(__('task.creator')) ?></dt><dd><span class="user-cell"><?= avatar_html($task['creator_name'], 'sm') ?><?= e($task['creator_name']) ?></span></dd>
          <dt><?= e(__('field.project_id')) ?></dt>
          <dd><?php if ($task['project_id']): ?><a href="<?= e(url('/projects/' . $task['project_id'])) ?>"><?= e($task['project_name']) ?></a><?php else: ?><?= e(__('task.personal')) ?><?php endif; ?></dd>
          <dt><?= e(__('common.created_at')) ?></dt><dd><?= e(fmt_datetime($task['created_at'])) ?></dd>
          <dt><?= e(__('common.updated_at')) ?></dt><dd><?= e(fmt_datetime($task['updated_at'])) ?></dd>
          <?php if ($task['completed_at']): ?><dt><?= e(__('task.completed_at')) ?></dt><dd><?= e(fmt_datetime($task['completed_at'])) ?></dd><?php endif; ?>
        </dl>
      </div>
    </section>
  </aside>
</div>
