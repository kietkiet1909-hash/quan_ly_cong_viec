<?php use App\Core\Lang; ?>
<div class="dropdown" data-dropdown>
  <button type="button" class="btn btn-ghost btn-sm" data-dropdown-toggle aria-haspopup="menu" aria-expanded="false" aria-label="<?= e(__('common.language')) ?>">
    <?= icon('globe') ?> <span class="lang-flag"><?= e(Lang::available()[Lang::current()]['short']) ?></span>
  </button>
  <div class="dropdown-menu" role="menu">
    <?php foreach (Lang::available() as $code => $l): ?>
      <a class="dropdown-item<?= $code === Lang::current() ? ' active' : '' ?>" role="menuitem" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"
         href="<?= e(url('/lang/' . $code) . '?next=' . rawurlencode(current_uri())) ?>">
        <span class="lang-flag"><?= e($l['short']) ?></span> <?= e($l['name']) ?>
        <?php if ($code === Lang::current()): ?><?= icon('check') ?><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>
