<?php $u = auth(); $val = fn(string $k) => old($k, $u[$k] ?? ''); ?>
<div class="page-header">
  <div><h1><?= e(__('nav.profile')) ?></h1><p><?= e(__('profile.subtitle')) ?></p></div>
</div>
<div class="grid grid-2">
  <section class="card">
    <div class="card-header"><h2><?= e(__('profile.info')) ?></h2></div>
    <form class="card-body" method="post" action="<?= e(url('/profile')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="flex items-center gap-4 mb-4">
        <?= avatar_html($u['full_name'], 'lg') ?>
        <div><b><?= e($u['full_name']) ?></b><div class="muted text-sm">@<?= e($u['username']) ?> · <span class="badge role-<?= e($u['role']) ?>"><?= e(__('role.' . $u['role'])) ?></span></div>
          <div class="text-xs faint"><?= e(__('profile.member_since', ['date' => fmt_date($u['created_at'])])) ?></div></div>
      </div>
      <div class="form-group">
        <label for="full_name" class="required"><?= e(__('field.full_name')) ?></label>
        <input class="input<?= isset(errors_bag()['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($val('full_name')) ?>" required maxlength="100">
        <?= field_error('full_name') ?>
      </div>
      <div class="form-group">
        <label for="email" class="required"><?= e(__('field.email')) ?></label>
        <input class="input<?= isset(errors_bag()['email']) ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e($val('email')) ?>" required maxlength="190">
        <?= field_error('email') ?>
      </div>
      <div class="form-group">
        <label for="phone"><?= e(__('field.phone')) ?></label>
        <input class="input<?= isset(errors_bag()['phone']) ? ' is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($val('phone')) ?>" maxlength="30" inputmode="tel">
        <?= field_error('phone') ?>
      </div>
      <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= e(__('common.save')) ?></button>
    </form>
  </section>

  <div>
    <section class="card mb-4" id="security">
      <div class="card-header"><h2><?= e(__('profile.change_password')) ?></h2></div>
      <form class="card-body" method="post" action="<?= e(url('/profile/password')) ?>" novalidate data-auth-form>
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="current_password" class="required"><?= e(__('field.current_password')) ?></label>
          <input class="input<?= isset(errors_bag()['current_password']) ? ' is-invalid' : '' ?>" type="password" id="current_password" name="current_password" required maxlength="200" autocomplete="current-password">
          <?= field_error('current_password') ?>
        </div>
        <div class="form-group">
          <label for="password" class="required"><?= e(__('field.new_password')) ?></label>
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
        <button class="btn btn-primary" type="submit"><?= icon('lock') ?> <?= e(__('profile.change_password')) ?></button>
      </form>
    </section>

    <section class="card">
      <div class="card-header"><h2><?= e(__('profile.preferences')) ?></h2></div>
      <div class="card-body">
        <div class="form-group">
          <label for="pref-lang"><?= e(__('common.language')) ?></label>
          <select class="input" id="pref-lang" data-pref-language>
            <?php foreach (\App\Core\Lang::available() as $code => $l): ?><option value="<?= e($code) ?>"<?= selected(\App\Core\Lang::current(), $code) ?>><?= e($l['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="pref-theme"><?= e(__('profile.theme')) ?></label>
          <select class="input" id="pref-theme" data-pref-theme>
            <option value="light"<?= selected(current_theme(), 'light') ?>><?= e(__('profile.theme_light')) ?></option>
            <option value="dark"<?= selected(current_theme(), 'dark') ?>><?= e(__('profile.theme_dark')) ?></option>
          </select>
        </div>
        <label class="check"><input type="checkbox" data-pref-sound<?= checked($u['chat_sound']) ?>> <?= e(__('profile.chat_sound')) ?></label>
      </div>
    </section>
  </div>
</div>
