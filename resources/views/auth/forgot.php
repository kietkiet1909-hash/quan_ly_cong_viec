<div class="auth-wrap">
  <?php partial('auth/_side'); ?>
  <div class="card auth-card">
    <h1><?= e(__('auth.forgot_title')) ?></h1>
    <p class="muted"><?= e(__('auth.forgot_sub')) ?></p>
    <?php if (!empty($devLink)): ?>
      <div class="alert alert-warning dev-box">
        <b><?= e(__('auth.dev_notice')) ?></b><br>
        <a href="<?= e($devLink) ?>"><?= e($devLink) ?></a>
      </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/forgot-password')) ?>" novalidate data-auth-form>
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="email" class="required"><?= e(__('field.email')) ?></label>
        <input class="input<?= isset(errors_bag()['email']) ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required maxlength="190" autocomplete="email" autofocus>
        <?= field_error('email') ?>
      </div>
      <button class="btn btn-primary btn-block btn-lg" type="submit"><?= e(__('auth.send_reset')) ?></button>
    </form>
    <p class="auth-links"><a href="<?= e(url('/login')) ?>"><?= icon('chevron-left') ?> <?= e(__('auth.back_login')) ?></a></p>
  </div>
</div>
