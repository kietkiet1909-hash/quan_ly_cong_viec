<?php
use App\Services\TaskService;

$u = auth();
$today = date('Y-m-d');
$f = $filters;
$hasFilter = $f['q'] !== '' || $f['status'] !== '' || $f['priority'] !== '' || $f['category_id'] || $f['project_id'] || $f['due'] !== '' || $f['scope'] !== 'all';
?>
<div class="page-header">
  <div>
    <h1><?= e(__('nav.tasks')) ?></h1>
    <p><?= e(__('task.subtitle')) ?></p>
  </div>
  <div class="page-actions">
    <div class="segmented" role="group" aria-label="<?= e(__('task.view_mode')) ?>">
      <a href="<?= e(query_with(['view' => 'list', 'page' => null])) ?>" class="<?= $viewMode === 'list' ? 'active' : '' ?>"><?= icon('list') ?> <?= e(__('task.view_list')) ?></a>
      <a href="<?= e(query_with(['view' => 'board', 'page' => null])) ?>" class="<?= $viewMode === 'board' ? 'active' : '' ?>"><?= icon('columns') ?> <?= e(__('task.view_board')) ?></a>
    </div>
    <a class="btn btn-primary" href="<?= e(url('/tasks/create')) ?>"><?= icon('plus') ?> <?= e(__('task.create')) ?></a>
  </div>
</div>

<div class="card">
  <form class="filter-bar" method="get" action="<?= e(url('/tasks')) ?>" data-autosubmit role="search">
    <input type="hidden" name="view" value="<?= e($viewMode) ?>">
    <div class="f grow"><label for="f-q"><?= e(__('common.search')) ?></label>
      <input class="input" type="search" id="f-q" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(__('task.search_ph')) ?>" maxlength="100"></div>
    <div class="f"><label for="f-scope"><?= e(__('task.scope')) ?></label>
      <select class="input" id="f-scope" name="scope">
        <option value="all"<?= selected($f['scope'], 'all') ?>><?= e(__('task.scope_all')) ?></option>
        <option value="assigned"<?= selected($f['scope'], 'assigned') ?>><?= e(__('task.scope_assigned')) ?></option>
        <option value="created"<?= selected($f['scope'], 'created') ?>><?= e(__('task.scope_created')) ?></option>
        <?php if ($canEveryone): ?><option value="everyone"<?= selected($f['scope'], 'everyone') ?>><?= e(__('task.scope_everyone')) ?></option><?php endif; ?>
      </select></div>
    <div class="f"><label for="f-status"><?= e(__('field.status')) ?></label>
      <select class="input" id="f-status" name="status"><option value=""><?= e(__('common.all')) ?></option>
        <?php foreach (TASK_STATUSES as $s): ?><option value="<?= e($s) ?>"<?= selected($f['status'], $s) ?>><?= e(__('status.' . $s)) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="f-prio"><?= e(__('field.priority')) ?></label>
      <select class="input" id="f-prio" name="priority"><option value=""><?= e(__('common.all')) ?></option>
        <?php foreach (TASK_PRIORITIES as $p): ?><option value="<?= e($p) ?>"<?= selected($f['priority'], $p) ?>><?= e(__('priority.' . $p)) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="f-cat"><?= e(__('field.category_id')) ?></label>
      <select class="input" id="f-cat" name="category_id"><option value=""><?= e(__('common.all')) ?></option>
        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($f['category_id'], $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="f-proj"><?= e(__('field.project_id')) ?></label>
      <select class="input" id="f-proj" name="project_id"><option value=""><?= e(__('common.all')) ?></option>
        <?php foreach ($projects as $p): ?><option value="<?= (int) $p['id'] ?>"<?= selected($f['project_id'], $p['id']) ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="f-due"><?= e(__('field.due_date')) ?></label>
      <select class="input" id="f-due" name="due"><option value=""><?= e(__('common.all')) ?></option>
        <?php foreach (['overdue', 'today', 'week', 'none'] as $d): ?><option value="<?= e($d) ?>"<?= selected($f['due'], $d) ?>><?= e(__('task.due_' . $d)) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="f-sort"><?= e(__('task.sort')) ?></label>
      <select class="input" id="f-sort" name="sort">
        <?php foreach (['due', 'priority', 'created', 'updated'] as $s): ?><option value="<?= e($s) ?>"<?= selected($f['sort'], $s) ?>><?= e(__('task.sort_' . $s)) ?></option><?php endforeach; ?></select></div>
    <div class="f"><button class="btn btn-primary" type="submit"><?= icon('search') ?> <?= e(__('common.filter')) ?></button></div>
    <?php if ($hasFilter): ?><div class="f"><a class="btn btn-ghost" href="<?= e(url('/tasks?view=' . $viewMode)) ?>"><?= e(__('common.reset')) ?></a></div><?php endif; ?>
  </form>

  <?php if (!$tasks): ?>
    <?php partial('components/empty', ['icon' => 'check-square', 'title' => $hasFilter ? __('task.no_results') : __('task.empty_title'), 'text' => $hasFilter ? __('task.no_results_text') : __('task.empty_text'), 'actionUrl' => url('/tasks/create'), 'actionLabel' => __('task.create')]); ?>
  <?php elseif ($viewMode === 'list'): ?>
    <div class="table-wrap">
      <table class="table responsive">
        <thead><tr>
          <th><?= e(__('field.title')) ?></th><th><?= e(__('field.assignee_id')) ?></th><th><?= e(__('field.status')) ?></th>
          <th><?= e(__('field.priority')) ?></th><th><?= e(__('field.due_date')) ?></th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($tasks as $t):
          $overdue = $t['due_date'] && $t['status'] !== 'done' && $t['due_date'] < $today;
          $isToday = $t['due_date'] === $today;
          $canProg = TaskService::canUpdateProgress($t, $u);
          $canEdit = TaskService::canEdit($t, $u); ?>
          <tr>
            <td data-label="<?= e(__('field.title')) ?>">
              <a class="task-title-link" href="<?= e(url('/tasks/' . $t['id'])) ?>"><?= e($t['title']) ?></a>
              <div class="task-meta mt-2">
                <?php if ($t['project_name']): ?><span><span class="color-dot" style="background:<?= e($t['project_color']) ?>"></span> <?= e($t['project_name']) ?></span><?php endif; ?>
                <?php if ($t['category_name']): ?><span class="cat-chip"><span class="color-dot" style="background:<?= e($t['category_color']) ?>"></span><?= e($t['category_name']) ?></span><?php endif; ?>
                <?php if ($t['checklist_total'] > 0): ?><span><?= icon('check-square') ?><?= (int) $t['checklist_done'] ?>/<?= (int) $t['checklist_total'] ?></span><?php endif; ?>
              </div>
            </td>
            <td data-label="<?= e(__('field.assignee_id')) ?>"><?php if ($t['assignee_name']): ?><span class="user-cell"><?= avatar_html($t['assignee_name'], 'sm') ?><span class="truncate"><?= e($t['assignee_name']) ?></span></span><?php else: ?><span class="faint">—</span><?php endif; ?></td>
            <td data-label="<?= e(__('field.status')) ?>">
              <?php if ($canProg): ?>
                <select class="input status-select" data-status-select data-task="<?= (int) $t['id'] ?>" aria-label="<?= e(__('field.status')) ?>">
                  <?php foreach (TASK_STATUSES as $s): ?><option value="<?= e($s) ?>"<?= selected($t['status'], $s) ?>><?= e(__('status.' . $s)) ?></option><?php endforeach; ?>
                </select>
              <?php else: echo status_badge($t['status']); endif; ?>
            </td>
            <td data-label="<?= e(__('field.priority')) ?>"><?= priority_badge($t['priority']) ?></td>
            <td data-label="<?= e(__('field.due_date')) ?>" class="nowrap"><span class="<?= $overdue ? 'due-overdue' : ($isToday ? 'due-today' : '') ?>"><?= e($t['due_date'] ? fmt_date($t['due_date']) : '—') ?></span></td>
            <td class="cell-actions">
              <a class="btn btn-ghost btn-icon" href="<?= e(url('/tasks/' . $t['id'])) ?>" aria-label="<?= e(__('common.view')) ?>" data-tooltip="<?= e(__('common.view')) ?>"><?= icon('eye') ?></a>
              <?php if ($canEdit): ?>
                <a class="btn btn-ghost btn-icon" href="<?= e(url('/tasks/' . $t['id'] . '/edit')) ?>" aria-label="<?= e(__('common.edit')) ?>" data-tooltip="<?= e(__('common.edit')) ?>"><?= icon('edit') ?></a>
                <form class="inline-form" method="post" action="<?= e(url('/tasks/' . $t['id'] . '/delete')) ?>" data-confirm="<?= e(__('task.confirm_delete', ['title' => $t['title']])) ?>"><?= csrf_field() ?>
                  <button class="btn btn-ghost btn-icon" type="submit" aria-label="<?= e(__('common.delete')) ?>" data-tooltip="<?= e(__('common.delete')) ?>"><?= icon('trash') ?></button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php partial('components/pagination', ['pg' => $pg]); ?>
  <?php else: ?>
    <?php
    $cols = array_fill_keys(TASK_STATUSES, []);
    foreach ($tasks as $t) { $cols[$t['status']][] = $t; }
    ?>
    <div class="card-body">
      <p class="field-hint mb-3"><?= e(__('task.board_hint')) ?></p>
      <div class="board" id="board">
        <?php foreach (TASK_STATUSES as $s): ?>
          <section class="board-col" data-status="<?= e($s) ?>" aria-label="<?= e(__('status.' . $s)) ?>">
            <div class="board-col-head"><span><span class="dot" style="background:var(--st-<?= e($s) ?>)"></span> <?= e(__('status.' . $s)) ?></span><span class="count"><?= count($cols[$s]) ?></span></div>
            <?php foreach ($cols[$s] as $t):
              $overdue = $t['due_date'] && $t['status'] !== 'done' && $t['due_date'] < $today;
              $canProg = TaskService::canUpdateProgress($t, $u); ?>
              <article class="board-card" data-task="<?= (int) $t['id'] ?>" draggable="<?= $canProg ? 'true' : 'false' ?>" data-movable="<?= $canProg ? '1' : '0' ?>">
                <a class="title" href="<?= e(url('/tasks/' . $t['id'])) ?>"><?= e($t['title']) ?></a>
                <div class="task-meta">
                  <?= priority_badge($t['priority']) ?>
                  <?php if ($t['category_name']): ?><span class="cat-chip"><span class="color-dot" style="background:<?= e($t['category_color']) ?>"></span><?= e($t['category_name']) ?></span><?php endif; ?>
                </div>
                <div class="foot">
                  <span class="text-xs <?= $overdue ? 'due-overdue' : 'muted' ?>"><?= icon('calendar') ?><?= e($t['due_date'] ? fmt_date($t['due_date']) : '—') ?></span>
                  <?php if ($t['checklist_total'] > 0): ?><span class="text-xs muted"><?= icon('check-square') ?><?= (int) $t['checklist_done'] ?>/<?= (int) $t['checklist_total'] ?></span><?php endif; ?>
                  <?php if ($t['assignee_name']): ?><span data-tooltip="<?= e($t['assignee_name']) ?>"><?= avatar_html($t['assignee_name'], 'sm') ?></span><?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
            <a class="board-add" href="<?= e(url('/tasks/create?status=' . $s . ($f['project_id'] ? '&project_id=' . (int) $f['project_id'] : ''))) ?>"><?= icon('plus') ?> <?= e(__('task.add_here')) ?></a>
          </section>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
