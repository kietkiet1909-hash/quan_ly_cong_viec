<div class="page-header">
  <div><h1><?= e(__('nav.projects')) ?></h1><p><?= e(__('project.subtitle')) ?></p></div>
  <div class="page-actions"><a class="btn btn-primary" href="<?= e(url('/projects/create')) ?>"><?= icon('plus') ?> <?= e(__('project.create')) ?></a></div>
</div>

<form class="card filter-bar mb-4" method="get" action="<?= e(url('/projects')) ?>" data-autosubmit role="search">
  <div class="f grow"><label for="pq"><?= e(__('common.search')) ?></label><input class="input" id="pq" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('project.search_ph')) ?>" maxlength="100"></div>
  <div class="f"><label for="pst"><?= e(__('field.status')) ?></label>
    <select class="input" id="pst" name="status"><option value=""><?= e(__('common.all')) ?></option>
      <option value="active"<?= selected($status, 'active') ?>><?= e(__('project.status_active')) ?></option>
      <option value="archived"<?= selected($status, 'archived') ?>><?= e(__('project.status_archived')) ?></option></select></div>
  <div class="f"><button class="btn btn-primary" type="submit"><?= icon('search') ?> <?= e(__('common.filter')) ?></button></div>
</form>

<?php if (!$projects): ?>
  <div class="card"><?php partial('components/empty', ['icon' => 'folder', 'title' => __('project.empty_title'), 'text' => __('project.empty_text'), 'actionUrl' => url('/projects/create'), 'actionLabel' => __('project.create')]); ?></div>
<?php else: ?>
  <div class="grid grid-3">
    <?php foreach ($projects as $p): $pct = $p['task_total'] > 0 ? (int) round($p['task_done'] * 100 / $p['task_total']) : 0; ?>
      <a class="card project-card card-body" href="<?= e(url('/projects/' . $p['id'])) ?>">
        <div class="flex items-center gap-3 mb-3">
          <span class="color-dot lg" style="background:<?= e($p['color']) ?>"></span>
          <h3 class="mb-0 grow truncate"><?= e($p['name']) ?></h3>
          <?php if ($p['status'] === 'archived'): ?><span class="badge"><?= e(__('project.status_archived')) ?></span><?php endif; ?>
        </div>
        <p class="muted text-sm min-h-desc"><?= e(str_limit((string) $p['description'], 90) ?: __('project.no_description')) ?></p>
        <div class="progress mb-3" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?= $pct ?>%"></span></div>
        <div class="task-meta justify-between">
          <span><?= icon('check-square') ?><?= (int) $p['task_done'] ?>/<?= (int) $p['task_total'] ?></span>
          <span><?= icon('users') ?><?= (int) $p['member_count'] ?></span>
          <span class="truncate"><?= e($p['owner_name']) ?></span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
