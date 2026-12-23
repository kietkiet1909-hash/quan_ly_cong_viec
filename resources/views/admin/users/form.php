<?php $val = fn(string $k, $d = '') => old($k, $target[$k] ?? $d); $editing = (bool) $target['id']; ?>
<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="<?= e(url('/admin/users')) ?>"><?= e(__('admin.users')) ?></a> / <span><?= e($title) ?></span></div>
    <h1><?= e($title) ?></h1>
  </div>
</div>
<div class="card form-card">
  <form class="card-body" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group">
        <label for="full_name" class="required"><?= e(__('field.full_name')) ?></label>
        <input class="input<?= isset(errors_bag()['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($val('full_name')) ?>" required maxlength="100" autofocus>
        <?= field_error('full_name') ?>
      </div>
      <div class="form-group">
        <label for="username" class="required"><?= e(__('field.username')) ?></label>
        <input class="input<?= isset(errors_bag()['username']) ? ' is-invalid' : '' ?>" id="username" name="username" value="<?= e($val('username')) ?>" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_.]+" data-format-msg="<?= e(__('auth.username_invalid')) ?>">
        <p class="field-hint"><?= e(__('auth.username_hint')) ?></p>
        <?= field_error('username') ?>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="email" class="required"><?= e(__('field.email')) ?></label>
        <input class="input<?= isset(errors_bag()['email']) ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e($val('email')) ?>" required maxlength="190">
        <?= field_error('email') ?>
      </div>
      <div class="form-group">
        <label for="phone"><?= e(__('field.phone')) ?></label>
        <input class="input<?= isset(errors_bag()['phone']) ? ' is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($val('phone')) ?>" maxlength="30">
        <?= field_error('phone') ?>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="role" class="required"><?= e(__('field.role')) ?></label>
        <select class="input" id="role" name="role">
          <?php foreach (['user', 'support', 'admin'] as $r): ?><option value="<?= e($r) ?>"<?= selected($val('role', 'user'), $r) ?>><?= e(__('role.' . $r)) ?></option><?php endforeach; ?>
        </select>
        <?= field_error('role') ?>
      </div>
      <div class="form-group">
        <label for="status" class="required"><?= e(__('field.status')) ?></label>
        <select class="input" id="status" name="status">
          <option value="active"<?= selected($val('status', 'active'), 'active') ?>><?= e(__('admin.status_active')) ?></option>
          <option value="locked"<?= selected($val('status', 'active'), 'locked') ?>><?= e(__('admin.status_locked')) ?></option>
        </select>
      </div>
      <div class="form-group">
        <label for="language" class="required"><?= e(__('common.language')) ?></label>
        <select class="input" id="language" name="language">
          <?php foreach (\App\Core\Lang::available() as $code => $l): ?><option value="<?= e($code) ?>"<?= selected($val('language', 'vi'), $code) ?>><?= e($l['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label for="password"<?= $editing ? '' : ' class="required"' ?>><?= e(__('field.password')) ?></label>
      <div class="input-group">
        <input class="input<?= isset(errors_bag()['password']) ? ' is-invalid' : '' ?>" type="password" id="password" name="password" <?= $editing ? '' : 'required' ?> minlength="8" maxlength="200" autocomplete="new-password">
        <button type="button" class="btn btn-ghost btn-icon toggle-pass" data-toggle-pass="#password" aria-label="<?= e(__('auth.show_password')) ?>"><?= icon('eye') ?></button>
      </div>
      <p class="field-hint"><?= e($editing ? __('admin.password_keep') : __('auth.password_hint')) ?></p>
      <?= field_error('password') ?>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= e(__('common.save')) ?></button>
      <a class="btn" href="<?= e(url('/admin/users')) ?>"><?= e(__('common.cancel')) ?></a>
    </div>
  </form>
</div>
