<?php
use App\Core\Lang;

/** @var string $content */
$me = auth();
$badges = badge_counts();
$isStaff = in_array($me['role'], ['admin', 'support'], true);
$chatPage = ($chatMode ?? '') === 'page';
$pageCss = array_merge(['dashboard.css', 'chatbox.css', 'admin.css'], $pageCss ?? []);
$routePath = parse_url(current_uri(), PHP_URL_PATH) ?: '/';
$routeJs = ['auth.js'];
if (nav_active('/dashboard')) { $routeJs = ['charts.js', 'dashboard.js']; }
elseif (nav_active('/tasks')) { $routeJs = ['tasks.js']; }
elseif (nav_active('/admin') || nav_active('/profile')) { $routeJs = ['auth.js', 'admin.js']; }
$pageJs = array_merge(['notifications.js', 'chatbox.js'], $routeJs, $pageJs ?? []);
$robots = 'noindex, nofollow';
?>
<!DOCTYPE html>
<html lang="<?= e(Lang::current()) ?>" data-theme="<?= e(current_theme()) ?>">
<head>
<?php partial('components/head', get_defined_vars()); ?>
</head>
<body class="app-body">
<a class="skip-link" href="#main"><?= e(__('common.skip_to_content')) ?></a>
<div class="app-shell">
  <aside class="sidebar" id="sidebar" aria-label="<?= e(__('common.main_menu')) ?>">
    <a class="sidebar-brand" href="<?= e(url('/dashboard')) ?>">
      <img class="brand-mark" src="<?= e(asset('images/logo.svg')) ?>" alt="" width="34" height="34"><span class="brand-text"><?= e(config('app.name')) ?></span>
    </a>
    <nav class="sidebar-nav">
      <a class="nav-link<?= nav_active('/dashboard') ? ' active' : '' ?>" href="<?= e(url('/dashboard')) ?>"><?= icon('home') ?><span class="nav-label"><?= e(__('nav.dashboard')) ?></span></a>
      <a class="nav-link<?= nav_active('/tasks') ? ' active' : '' ?>" href="<?= e(url('/tasks')) ?>"><?= icon('check-square') ?><span class="nav-label"><?= e(__('nav.tasks')) ?></span></a>
      <a class="nav-link<?= nav_active('/projects') ? ' active' : '' ?>" href="<?= e(url('/projects')) ?>"><?= icon('folder') ?><span class="nav-label"><?= e(__('nav.projects')) ?></span></a>
      <a class="nav-link<?= nav_active('/chat') ? ' active' : '' ?>" href="<?= e(url('/chat')) ?>"><?= icon('message') ?><span class="nav-label"><?= e(__('nav.chat')) ?></span>
        <span class="nav-badge" data-badge="chat"<?= $badges['chat'] > 0 ? '' : ' hidden' ?>><?= (int) $badges['chat'] ?></span></a>
      <a class="nav-link<?= nav_active('/notifications') ? ' active' : '' ?>" href="<?= e(url('/notifications')) ?>"><?= icon('bell') ?><span class="nav-label"><?= e(__('nav.notifications')) ?></span>
        <span class="nav-badge" data-badge="notif"<?= $badges['notif'] > 0 ? '' : ' hidden' ?>><?= (int) $badges['notif'] ?></span></a>

      <?php if ($isStaff): ?>
        <div class="nav-section"><?= e(__('nav.section_support')) ?></div>
        <a class="nav-link<?= nav_active('/support') ? ' active' : '' ?>" href="<?= e(url('/support')) ?>"><?= icon('headphones') ?><span class="nav-label"><?= e(__('nav.support')) ?></span></a>
      <?php endif; ?>
      <?php if ($me['role'] === 'admin'): ?>
        <div class="nav-section"><?= e(__('nav.section_admin')) ?></div>
        <a class="nav-link<?= nav_active('/admin/users') ? ' active' : '' ?>" href="<?= e(url('/admin/users')) ?>"><?= icon('users') ?><span class="nav-label"><?= e(__('admin.users')) ?></span></a>
        <a class="nav-link<?= nav_active('/admin/categories') ? ' active' : '' ?>" href="<?= e(url('/admin/categories')) ?>"><?= icon('tag') ?><span class="nav-label"><?= e(__('admin.categories')) ?></span></a>
        <a class="nav-link<?= nav_active('/admin/logs') ? ' active' : '' ?>" href="<?= e(url('/admin/logs')) ?>"><?= icon('activity') ?><span class="nav-label"><?= e(__('admin.logs')) ?></span></a>
      <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
      <button type="button" class="btn btn-ghost btn-sm sidebar-collapse-btn" data-sidebar-collapse><?= icon('maximize') ?><span class="collapse-text"><?= e(__('common.collapse_menu')) ?></span></button>
    </div>
  </aside>
  <div class="sidebar-backdrop" data-sidebar-close></div>

  <div class="app-main">
    <header class="topbar">
      <button type="button" class="btn btn-ghost btn-icon menu-toggle" data-sidebar-toggle aria-label="<?= e(__('common.menu')) ?>" aria-controls="sidebar"><?= icon('menu') ?></button>
      <h2 class="topbar-title"><?= e($title ?? '') ?></h2>
      <div class="topbar-spacer"></div>
      <form class="topbar-search" action="<?= e(url('/tasks')) ?>" method="get" role="search">
        <?= icon('search') ?>
        <input class="input" type="search" name="q" placeholder="<?= e(__('common.search_tasks')) ?>" aria-label="<?= e(__('common.search_tasks')) ?>" maxlength="100">
      </form>
      <a class="btn btn-primary btn-sm hide-sm" href="<?= e(url('/tasks/create')) ?>"><?= icon('plus') ?> <?= e(__('task.create')) ?></a>
      <?php partial('components/lang_switcher'); ?>
      <?php partial('components/theme_toggle'); ?>

      <div class="dropdown" data-dropdown id="notif-dropdown">
        <button type="button" class="btn btn-ghost btn-icon" data-dropdown-toggle aria-haspopup="true" aria-expanded="false" aria-label="<?= e(__('nav.notifications')) ?>" id="notif-toggle">
          <?= icon('bell') ?><span class="count-badge" data-badge="notif"<?= $badges['notif'] > 0 ? '' : ' hidden' ?>><?= (int) $badges['notif'] ?></span>
        </button>
        <div class="dropdown-menu notif-menu">
          <div class="notif-menu-head"><span><?= e(__('nav.notifications')) ?></span><button type="button" class="btn btn-ghost btn-sm" id="notif-read-all"><?= e(__('notif.mark_all')) ?></button></div>
          <div class="notif-list" id="notif-list"><div class="loading-box"><span class="spinner"></span></div></div>
          <a class="dropdown-item" href="<?= e(url('/notifications')) ?>"><?= e(__('notif.view_all')) ?></a>
        </div>
      </div>

      <div class="dropdown" data-dropdown>
        <button type="button" class="btn btn-ghost" data-dropdown-toggle aria-haspopup="true" aria-expanded="false" aria-label="<?= e(__('nav.account')) ?>">
          <?= avatar_html($me['full_name'], 'sm') ?><span class="hide-sm truncate user-name-max"><?= e($me['full_name']) ?></span>
        </button>
        <div class="dropdown-menu">
          <div class="dropdown-head"><?= e($me['username']) ?> · <?= e(__('role.' . $me['role'])) ?></div>
          <a class="dropdown-item" href="<?= e(url('/profile')) ?>"><?= icon('user') ?> <?= e(__('nav.profile')) ?></a>
          <div class="dropdown-sep"></div>
          <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form"><?= csrf_field() ?>
            <button type="submit" class="dropdown-item"><?= icon('log-out') ?> <?= e(__('auth.logout')) ?></button>
          </form>
        </div>
      </div>
    </header>

    <main id="main" class="app-content"><?= $content ?></main>
    <footer class="app-footer">© <?= date('Y') ?> <?= e(config('app.name')) ?></footer>
  </div>
</div>

<div class="toast-root" id="toast-root" aria-live="polite" aria-atomic="false"></div>
<?php if (!$chatPage) { partial('components/chatbox', ['mode' => 'widget']); } ?>
<?php partial('components/boot', get_defined_vars()); ?>
</body>
</html>
