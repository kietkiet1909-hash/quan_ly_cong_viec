<?php
/** @var array $task @var array $projects @var array $categories @var array $assignees @var string $action */
$val = fn(string $k, $d = '') => old($k, $task[$k] ?? $d);
$curAssignee = (string) $val('assignee_id');
?>
<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="<?= e(url('/tasks')) ?>"><?= e(__('nav.tasks')) ?></a> / <span><?= e($title) ?></span></div>
    <h1><?= e($title) ?></h1>
  </div>
</div>

<div class="card form-card">
  <form class="card-body" method="post" action="<?= e($action) ?>" novalidate data-task-form>
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="title" class="required"><?= e(__('field.title')) ?></label>
      <input class="input<?= isset(errors_bag()['title']) ? ' is-invalid' : '' ?>" id="title" name="title" value="<?= e($val('title')) ?>" required maxlength="200" autofocus>
      <?= field_error('title') ?>
    </div>
    <div class="form-group">
      <label for="description"><?= e(__('field.description')) ?></label>
      <textarea class="input" id="description" name="description" maxlength="5000" rows="5"><?= e($val('description')) ?></textarea>
      <?= field_error('description') ?>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="status" class="required"><?= e(__('field.status')) ?></label>
        <select class="input" id="status" name="status">
          <?php foreach (TASK_STATUSES as $s): ?><option value="<?= e($s) ?>"<?= selected($val('status', 'todo'), $s) ?>><?= e(__('status.' . $s)) ?></option><?php endforeach; ?>
        </select>
        <?= field_error('status') ?>
      </div>
      <div class="form-group">
        <label for="priority" class="required"><?= e(__('field.priority')) ?></label>
        <select class="input" id="priority" name="priority">
          <?php foreach (TASK_PRIORITIES as $p): ?><option value="<?= e($p) ?>"<?= selected($val('priority', 'medium'), $p) ?>><?= e(__('priority.' . $p)) ?></option><?php endforeach; ?>
        </select>
        <?= field_error('priority') ?>
      </div>
      <div class="form-group">
        <label for="due_date"><?= e(__('field.due_date')) ?></label>
        <input class="input<?= isset(errors_bag()['due_date']) ? ' is-invalid' : '' ?>" type="date" id="due_date" name="due_date" value="<?= e($val('due_date')) ?>">
        <?= field_error('due_date') ?>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="project_id"><?= e(__('field.project_id')) ?></label>
        <select class="input" id="project_id" name="project_id" data-project-select>
          <option value=""><?= e(__('task.personal')) ?></option>
          <?php foreach ($projects as $p): ?><option value="<?= (int) $p['id'] ?>"<?= selected($val('project_id'), $p['id']) ?>><?= e($p['name']) ?></option><?php endforeach; ?>
        </select>
        <?= field_error('project_id') ?>
      </div>
      <div class="form-group">
        <label for="assignee_id"><?= e(__('field.assignee_id')) ?></label>
        <select class="input" id="assignee_id" name="assignee_id" data-assignee-select>
          <option value=""><?= e(__('task.unassigned')) ?></option>
          <?php foreach ($assignees as $a): ?><option value="<?= (int) $a['id'] ?>"<?= selected($curAssignee, $a['id']) ?>><?= e($a['full_name']) ?></option><?php endforeach; ?>
        </select>
        <?= field_error('assignee_id') ?>
      </div>
      <div class="form-group">
        <label for="category_id"><?= e(__('field.category_id')) ?></label>
        <select class="input" id="category_id" name="category_id">
          <option value=""><?= e(__('common.none')) ?></option>
          <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($val('category_id'), $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <?= field_error('category_id') ?>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= e(__('common.save')) ?></button>
      <a class="btn" href="<?= e($task['id'] ? url('/tasks/' . $task['id']) : url('/tasks')) ?>"><?= e(__('common.cancel')) ?></a>
    </div>
  </form>
</div>
