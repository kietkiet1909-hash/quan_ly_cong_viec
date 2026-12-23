<div class="auth-wrap">
  <?php partial('auth/_side'); ?>
  <div class="card auth-card">
    <h1><?= e(__('auth.login_title')) ?></h1>
    <p class="muted"><?= e(__('auth.login_sub')) ?></p>
    <form method="post" action="<?= e(url('/login')) ?>" novalidate data-auth-form>
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="login" class="required"><?= e(__('field.login')) ?></label>
        <input class="input<?= isset(errors_bag()['login']) ? ' is-invalid' : '' ?>" id="login" name="login" value="<?= e(old('login')) ?>" required autocomplete="username" autofocus maxlength="190">
        <?= field_error('login') ?>
      </div>
      <div class="form-group">
        <label for="password" class="required"><?= e(__('field.password')) ?></label>
        <div class="input-group">
          <input class="input<?= isset(errors_bag()['password']) ? ' is-invalid' : '' ?>" type="password" id="password" name="password" required autocomplete="current-password" maxlength="200">
          <button type="button" class="btn btn-ghost btn-icon toggle-pass" data-toggle-pass="#password" aria-label="<?= e(__('auth.show_password')) ?>"><?= icon('eye') ?></button>
        </div>
        <?= field_error('password') ?>
      </div>
      <div class="flex justify-between items-center mb-3">
        <span></span>
        <a href="<?= e(url('/forgot-password')) ?>" class="text-sm"><?= e(__('auth.forgot_link')) ?></a>
      </div>
      <button class="btn btn-primary btn-block btn-lg" type="submit"><?= e(__('auth.login')) ?></button>
    </form>
    <p class="auth-links"><?= e(__('auth.no_account')) ?> <a href="<?= e(url('/register')) ?>"><?= e(__('auth.register')) ?></a></p>
    <?php if (config('app.env') === 'local'): ?>
      <div class="auth-demo"><b><?= e(__('auth.demo_title')) ?></b><br>
        <code>admin</code> · <code>support</code> · <code>an.nguyen</code> / <code>Admin@123</code>
      </div>
    <?php endif; ?>
  </div>
</div>
