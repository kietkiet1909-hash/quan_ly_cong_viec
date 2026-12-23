<?php /** @var string $icon @var string $label @var mixed $value */ ?>
<div class="card stat-card">
  <div class="stat-icon <?= e($tone ?? '') ?>"><?= icon($icon) ?></div>
  <div>
    <div class="stat-label"><?= e($label) ?></div>
    <div class="stat-value"<?= isset($badge) ? ' data-badge="' . e($badge) . '" data-badge-plain="1"' : '' ?>><?= e($value) ?></div>
    <?php if (!empty($desc)): ?><div class="stat-desc"><?= e($desc) ?></div><?php endif; ?>
  </div>
  <?php if (!empty($href)): ?><a class="stretch" href="<?= e($href) ?>" aria-label="<?= e($label) ?>"></a><?php endif; ?>
</div>
