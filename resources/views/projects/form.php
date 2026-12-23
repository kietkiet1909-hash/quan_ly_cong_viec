<?php $val = fn(string $k, $d = '') => old($k, $project[$k] ?? $d); ?>
<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="<?= e(url('/projects')) ?>"><?= e(__('nav.projects')) ?></a> / <span><?= e($title) ?></span></div>
    <h1><?= e($title) ?></h1>
  </div>
</div>
<div class="card form-card">
  <form class="card-body" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="name" class="required"><?= e(__('field.name')) ?></label>
      <input class="input<?= isset(errors_bag()['name']) ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= e($val('name')) ?>" required maxlength="120" autofocus>
      <?= field_error('name') ?>
    </div>
    <div class="form-group">
      <label for="description"><?= e(__('field.description')) ?></label>
      <textarea class="input" id="description" name="description" maxlength="2000" rows="4"><?= e($val('description')) ?></textarea>
      <?= field_error('description') ?>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="color"><?= e(__('field.color')) ?></label>
        <input class="input" type="color" id="color" name="color" value="<?= e($val('color', '#4f46e5')) ?>">
        <?= field_error('color') ?>
      </div>
      <?php if ($project['id']): ?>
        <div class="form-group">
          <label for="status"><?= e(__('field.status')) ?></label>
          <select class="input" id="status" name="status">
            <option value="active"<?= selected($val('status', 'active'), 'active') ?>><?= e(__('project.status_active')) ?></option>
            <option value="archived"<?= selected($val('status', 'active'), 'archived') ?>><?= e(__('project.status_archived')) ?></option>
          </select>
        </div>
      <?php endif; ?>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= e(__('common.save')) ?></button>
      <a class="btn" href="<?= e($project['id'] ? url('/projects/' . $project['id']) : url('/projects')) ?>"><?= e(__('common.cancel')) ?></a>
    </div>
  </form>
</div>
