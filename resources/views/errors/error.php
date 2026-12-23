<div class="error-page">
  <div class="error-code"><?= (int) $status ?></div>
  <h1><?= e(__('error.title_' . (in_array($status, [403, 404, 419, 429, 500], true) ? $status : 500))) ?></h1>
  <p class="muted"><?= e($message) ?></p>
  <div class="hero-actions">
    <a class="btn btn-primary" href="<?= e(url(auth() ? '/dashboard' : '/')) ?>"><?= icon('home') ?> <?= e(__('error.go_home')) ?></a>
    <button type="button" class="btn" data-history-back><?= icon('chevron-left') ?> <?= e(__('common.back')) ?></button>
  </div>
</div>
