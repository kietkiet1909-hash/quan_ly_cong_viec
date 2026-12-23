<section class="hero">
  <span class="eyebrow"><?= e(__('home.eyebrow')) ?></span>
  <h1><?= e(__('home.headline_a')) ?> <span><?= e(__('home.headline_b')) ?></span></h1>
  <p class="lead"><?= e(__('home.lead')) ?></p>
  <div class="hero-actions">
    <a class="btn btn-primary btn-lg" href="<?= e(url('/register')) ?>"><?= e(__('home.cta_start')) ?></a>
    <a class="btn btn-lg" href="<?= e(url('/login')) ?>"><?= e(__('auth.login')) ?></a>
  </div>
</section>
<section class="features" aria-label="<?= e(__('home.features')) ?>">
  <?php foreach ([['columns', 'f1', ''], ['users', 'f2', 'info'], ['message', 'f3', 'success'], ['bar-chart', 'f4', 'warning']] as [$ic, $k, $tone]): ?>
    <article class="card feature">
      <div class="stat-icon <?= e($tone) ?>"><?= icon($ic) ?></div>
      <h3><?= e(__('home.' . $k . '_title')) ?></h3>
      <p><?= e(__('home.' . $k . '_text')) ?></p>
    </article>
  <?php endforeach; ?>
</section>
