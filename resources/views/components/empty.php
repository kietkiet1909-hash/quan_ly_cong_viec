<?php /** @var string $icon @var string $title @var string $text */ ?>
<div class="empty-state">
  <?= icon($icon ?? 'inbox') ?>
  <h3><?= e($title ?? __('common.empty')) ?></h3>
  <?php if (!empty($text)): ?><p><?= e($text) ?></p><?php endif; ?>
  <?php if (!empty($actionUrl)): ?><a class="btn btn-primary" href="<?= e($actionUrl) ?>"><?= icon('plus') ?> <?= e($actionLabel ?? '') ?></a><?php endif; ?>
</div>
