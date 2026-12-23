<div class="auth-wrap">
  <?php partial('auth/_side'); ?>
  <div class="card auth-card">
    <h1><?= e(__('auth.register_title')) ?></h1>
    <p class="muted"><?= e(__('auth.register_sub')) ?></p>
    <form method="post" action="<?= e(url('/register')) ?>" novalidate data-auth-form>
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="full_name" class="required"><?= e(__('field.full_name')) ?></label>
        <input class="input<?= isset(errors_bag()['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e(old('full_name')) ?>" required maxlength="100" autocomplete="name" autofocus>
        <?= field_error('full_name') ?>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="username" class="required"><?= e(__('field.username')) ?></label>
          <input class="input<?= isset(errors_bag()['username']) ? ' is-invalid' : '' ?>" id="username" name="username" value="<?= e(old('username')) ?>" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_.]+" data-format-msg="<?= e(__('auth.username_invalid')) ?>" autocomplete="username">
          <p class="field-hint"><?= e(__('auth.username_hint')) ?></p>
          <?= field_error('username') ?>
        </div>
        <div class="form-group">
          <label for="email" class="required"><?= e(__('field.email')) ?></label>
          <input class="input<?= isset(errors_bag()['email']) ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required maxlength="190" autocomplete="email">
          <?= field_error('email') ?>
        </div>
      </div>
      <div class="form-group">
        <label for="password" class="required"><?= e(__('field.password')) ?></label>
        <div class="input-group">
          <input class="input<?= isset(errors_bag()['password']) ? ' is-invalid' : '' ?>" type="password" id="password" name="password" required minlength="8" maxlength="200" autocomplete="new-password" data-password-meter>
          <button type="button" class="btn btn-ghost btn-icon toggle-pass" data-toggle-pass="#password" aria-label="<?= e(__('auth.show_password')) ?>"><?= icon('eye') ?></button>
        </div>
        <div class="password-meter" aria-hidden="true"><span></span></div>
        <p class="field-hint"><?= e(__('auth.password_hint')) ?></p>
        <?= field_error('password') ?>
      </div>
      <div class="form-group">
        <label for="password_confirmation" class="required"><?= e(__('field.password_confirmation')) ?></label>
        <input class="input" type="password" id="password_confirmation" name="password_confirmation" required maxlength="200" autocomplete="new-password">
      </div>
      <button class="btn btn-primary btn-block btn-lg" type="submit"><?= e(__('auth.register')) ?></button>
    </form>
    <p class="auth-links"><?= e(__('auth.have_account')) ?> <a href="<?= e(url('/login')) ?>"><?= e(__('auth.login')) ?></a></p>
  </div>
</div>
