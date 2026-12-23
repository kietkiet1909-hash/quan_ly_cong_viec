<?php
$total = count($tasks);
$done = count(array_filter($tasks, fn($t) => $t['status'] === 'done'));
$pct = $total ? (int) round($done * 100 / $total) : 0;
?>
<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="<?= e(url('/projects')) ?>"><?= e(__('nav.projects')) ?></a> / <span><?= e($project['name']) ?></span></div>
    <h1><span class="color-dot xl" style="background:<?= e($project['color']) ?>"></span> <?= e($project['name']) ?>
      <?php if ($project['status'] === 'archived'): ?><span class="badge"><?= e(__('project.status_archived')) ?></span><?php endif; ?></h1>
    <p><?= e($project['description'] ?: __('project.no_description')) ?></p>
  </div>
  <div class="page-actions">
    <a class="btn" href="<?= e(url('/tasks?view=board&project_id=' . $project['id'] . '&scope=' . (auth()['role'] === 'admin' ? 'everyone' : 'all'))) ?>"><?= icon('columns') ?> <?= e(__('task.view_board')) ?></a>
    <a class="btn btn-primary" href="<?= e(url('/tasks/create?project_id=' . $project['id'])) ?>"><?= icon('plus') ?> <?= e(__('task.create')) ?></a>
    <?php if ($canManage): ?>
      <a class="btn" href="<?= e(url('/projects/' . $project['id'] . '/edit')) ?>"><?= icon('edit') ?> <?= e(__('common.edit')) ?></a>
      <form class="inline-form" method="post" action="<?= e(url('/projects/' . $project['id'] . '/delete')) ?>" data-confirm="<?= e(__('project.confirm_delete', ['name' => $project['name']])) ?>"><?= csrf_field() ?>
        <button class="btn btn-danger" type="submit"><?= icon('trash') ?> <?= e(__('common.delete')) ?></button></form>
    <?php endif; ?>
  </div>
</div>

<div class="grid grid-main">
  <section class="card">
    <div class="card-header"><h2><?= e(__('nav.tasks')) ?> (<?= $total ?>)</h2><span class="text-sm muted"><?= e(__('project.progress', ['p' => $pct])) ?></span></div>
    <?php if (!$tasks): ?>
      <?php partial('components/empty', ['icon' => 'check-square', 'title' => __('task.empty_title'), 'text' => __('project.no_tasks'), 'actionUrl' => url('/tasks/create?project_id=' . $project['id']), 'actionLabel' => __('task.create')]); ?>
    <?php else: ?>
      <?php partial('dashboard/_tasklist', ['tasks' => $tasks]); ?>
    <?php endif; ?>
  </section>

  <aside>
    <section class="card">
      <div class="card-header"><h2><?= e(__('project.members')) ?> (<?= count($members) ?>)</h2></div>
      <ul class="mini-list">
        <?php foreach ($members as $m): ?>
          <li>
            <?= avatar_html($m['full_name']) ?>
            <div class="grow"><b><?= e($m['full_name']) ?></b><div class="text-xs muted">@<?= e($m['username']) ?></div></div>
            <?php if ($m['role'] === 'owner'): ?><span class="badge badge-primary"><?= e(__('project.owner')) ?></span>
            <?php elseif ($canManage): ?>
              <form class="inline-form" method="post" action="<?= e(url('/projects/' . $project['id'] . '/members/' . $m['id'] . '/remove')) ?>" data-confirm="<?= e(__('project.confirm_remove', ['name' => $m['full_name']])) ?>"><?= csrf_field() ?>
                <button class="btn btn-ghost btn-icon" type="submit" aria-label="<?= e(__('common.remove')) ?>"><?= icon('x') ?></button></form>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($canManage): ?>
        <form class="card-footer" method="post" action="<?= e(url('/projects/' . $project['id'] . '/members')) ?>">
          <?= csrf_field() ?>
          <label for="login"><?= e(__('project.add_member')) ?></label>
          <div class="flex gap-2">
            <input class="input" id="login" name="login" placeholder="<?= e(__('project.add_member_ph')) ?>" required maxlength="190">
            <button class="btn btn-primary" type="submit"><?= icon('user-plus') ?></button>
          </div>
        </form>
      <?php endif; ?>
    </section>
  </aside>
</div>
