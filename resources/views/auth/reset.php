<div class="auth-wrap">
  <?php partial('auth/_side'); ?>
  <div class="card auth-card">
    <h1><?= e(__('auth.reset_title')) ?></h1>
    <?php if (!$valid): ?>
      <div class="alert alert-danger"><?= e(__('auth.reset_invalid')) ?></div>
      <a class="btn btn-primary btn-block" href="<?= e(url('/forgot-password')) ?>"><?= e(__('auth.send_reset')) ?></a>
    <?php else: ?>
      <p class="muted"><?= e(__('auth.reset_sub')) ?></p>
      <form method="post" action="<?= e(url('/reset-password/' . $token)) ?>" novalidate data-auth-form>
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="password" class="required"><?= e(__('field.new_password')) ?></label>
          <div class="input-group">
            <input class="input<?= isset(errors_bag()['password']) ? ' is-invalid' : '' ?>" type="password" id="password" name="password" required minlength="8" maxlength="200" autocomplete="new-password" data-password-meter autofocus>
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
        <button class="btn btn-primary btn-block btn-lg" type="submit"><?= e(__('auth.reset_submit')) ?></button>
      </form>
    <?php endif; ?>
  </div>
</div>
