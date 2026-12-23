<?php
/** @var string $title */
use App\Core\Lang;

$siteName = (string) config('app.name', 'QLCV');
$fullTitle = ($title ?? '') !== '' ? $title . ' · ' . $siteName : $siteName;
$desc = $metaDescription ?? __('home.meta');
$path = parse_url(current_uri(), PHP_URL_PATH) ?: '/';
$robots = $robots ?? 'noindex, nofollow';
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="robots" content="<?= e($robots) ?>">
<meta name="theme-color" content="#4f46e5">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($fullTitle) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:locale" content="<?= e(str_replace('-', '_', Lang::locale())) ?>">
<meta property="og:image" content="<?= e(abs_url('favicon.svg')) ?>">
<link rel="icon" type="image/svg+xml" href="<?= e(url('favicon.svg')) ?>">
<link rel="canonical" href="<?= e(abs_url($path)) ?>">
<?php if (str_starts_with($robots, 'index')): foreach (array_keys(Lang::available()) as $code): ?>
<link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e(abs_url($path) . '?lang=' . $code) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= e(abs_url($path)) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('css/variables.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
<?php foreach (($pageCss ?? []) as $css): ?>
<link rel="stylesheet" href="<?= e(asset('css/' . $css)) ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
