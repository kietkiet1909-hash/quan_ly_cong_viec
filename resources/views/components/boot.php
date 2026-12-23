<?php
/** Cấu hình & từ điển cho JavaScript (không chứa dữ liệu nhạy cảm) + nạp script. */
use App\Core\Lang;
use App\Core\Session;

$u = auth();
$appConfig = [
    'baseUrl' => url(''),
    'lang'    => Lang::current(),
    'locale'  => Lang::locale(),
    'csrf'    => csrf_token(),
    'user'    => $u ? ['id' => (int) $u['id'], 'name' => $u['full_name'], 'role' => $u['role'], 'sound' => (bool) $u['chat_sound']] : null,
    'chat'    => $u ? [
        'pollActive' => config('app.chat.poll_active_ms'), 'pollIdle' => config('app.chat.poll_idle_ms'), 'pollHidden' => config('app.chat.poll_hidden_ms'),
        'maxFiles' => config('app.chat.max_files'), 'maxFileMb' => config('app.chat.max_file_mb'), 'maxBody' => config('app.chat.max_body'),
        'allowedExt' => config('app.chat.allowed_ext'), 'badge' => badge_counts()['chat'],
    ] : null,
    'i18n'    => Lang::jsDictionary(),
];
$flash = Session::pullFlash();
?>
<script type="application/json" id="app-config"><?= json_script($appConfig) ?></script>
<script type="application/json" id="flash-data"><?= json_script($flash) ?></script>
<?php foreach (array_merge(['main.js', 'language.js'], $pageJs ?? []) as $js): ?>
<script src="<?= e(asset('js/' . $js)) ?>" defer></script>
<?php endforeach; ?>
