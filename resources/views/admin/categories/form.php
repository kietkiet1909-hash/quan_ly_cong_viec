<?php
use App\Core\Lang;
$val = fn(string $k, $d = '') => old($k, $cat[$k] ?? $d);
?>
<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="<?= e(url('/admin/categories')) ?>"><?= e(__('admin.categories')) ?></a> / <span><?= e($title) ?></span></div>
    <h1><?= e($title) ?></h1>
  </div>
</div>
<div class="card form-card">
  <form class="card-body" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>
    <h3><?= e(__('admin.translations')) ?></h3>
    <p class="field-hint mb-3"><?= e(__('admin.translations_hint')) ?></p>
    <div class="lang-fields">
      <?php foreach (Lang::available() as $code => $l):
        $isDefault = $code === Lang::default(); ?>
        <div class="form-group">
          <label for="name_<?= e($code) ?>"<?= $isDefault ? ' class="required"' : '' ?>><span class="lang-flag"><?= e($l['short']) ?></span><?= e($l['name']) ?></label>
          <input class="input<?= isset(errors_bag()['name_' . $code]) ? ' is-invalid' : '' ?>" id="name_<?= e($code) ?>" name="name_<?= e($code) ?>" lang="<?= e($code) ?>" maxlength="80"
                 value="<?= e(old('name_' . $code, $cat['names'][$code] ?? '')) ?>"<?= $isDefault ? ' required' : '' ?>>
          <?= field_error('name_' . $code) ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="form-row mt-3">
      <div class="form-group">
        <label for="color"><?= e(__('field.color')) ?></label>
        <input class="input" type="color" id="color" name="color" value="<?= e($val('color', '#4f46e5')) ?>">
        <?= field_error('color') ?>
      </div>
      <div class="form-group">
        <label for="sort_order"><?= e(__('field.sort_order')) ?></label>
        <input class="input" type="number" id="sort_order" name="sort_order" value="<?= e($val('sort_order', 0)) ?>" step="1">
        <?= field_error('sort_order') ?>
      </div>
      <div class="form-group">
        <label class="label"><?= e(__('field.status')) ?></label>
        <label class="check mt-2"><input type="checkbox" name="is_active" value="1"<?= checked($val('is_active', 1)) ?>> <?= e(__('admin.status_active')) ?></label>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= e(__('common.save')) ?></button>
      <a class="btn" href="<?= e(url('/admin/categories')) ?>"><?= e(__('common.cancel')) ?></a>
    </div>
  </form>
</div>
