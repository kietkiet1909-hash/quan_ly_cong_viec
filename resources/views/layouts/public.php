<?php
use App\Core\Lang;

/** @var string $content */
$robots = $robots ?? (in_array(parse_url(current_uri(), PHP_URL_PATH), ['/', '/login', '/register'], true) ? 'index, follow' : 'noindex, nofollow');
$pageCss = array_merge(['auth.css'], $pageCss ?? []);
$pageJs = array_merge(['auth.js'], $pageJs ?? []);
$me = auth();
?>
<!DOCTYPE html>
<html lang="<?= e(Lang::current()) ?>" data-theme="<?= e(current_theme()) ?>">
<head>
<?php partial('components/head', get_defined_vars()); ?>
</head>
<body>
<a class="skip-link" href="#main"><?= e(__('common.skip_to_content')) ?></a>
<div class="public-shell">
  <header class="public-header">
    <a class="brand" href="<?= e(url('/')) ?>"><img class="brand-mark" src="<?= e(asset('images/logo.svg')) ?>" alt="" width="34" height="34"> <span><?= e(config('app.name')) ?></span></a>
    <span class="grow"></span>
    <?php partial('components/lang_switcher'); ?>
    <?php partial('components/theme_toggle'); ?>
    <?php if ($me): ?>
      <a class="btn btn-primary btn-sm" href="<?= e(url('/dashboard')) ?>"><?= e(__('nav.dashboard')) ?></a>
    <?php else: ?>
      <a class="btn btn-sm hide-sm" href="<?= e(url('/login')) ?>"><?= e(__('auth.login')) ?></a>
      <a class="btn btn-primary btn-sm" href="<?= e(url('/register')) ?>"><?= e(__('auth.register')) ?></a>
    <?php endif; ?>
  </header>
  <main id="main" class="public-main"><?= $content ?></main>
  <footer class="public-footer">
    <div>© <?= date('Y') ?> <?= e(config('app.name')) ?> — <?= e(__('common.tagline')) ?></div>
  </footer>
</div>
<div class="toast-root" id="toast-root" aria-live="polite" aria-atomic="false"></div>
<?php partial('components/boot', get_defined_vars()); ?>
</body>
</html>
