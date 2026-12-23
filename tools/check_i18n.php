<?php
/**
 * Kiểm tra đa ngôn ngữ:
 *  1) vi/en/ja phải có CÙNG tập khóa;
 *  2) mọi khóa được dùng trong mã nguồn (kể cả khóa ghép động đã biết) phải tồn tại;
 *  3) tham số :ten trong mỗi bản dịch phải giống bản tiếng Việt.
 * Chạy: php tools/check_i18n.php   (mã thoát 0 = đạt)
 */
$root = dirname(__DIR__);
$langs = ['vi', 'en', 'ja'];
$dict = [];
foreach ($langs as $l) {
    $dict[$l] = require "$root/languages/$l.php";
}
$fail = 0;
$say = function (string $m) use (&$fail) { echo $m, PHP_EOL; $fail++; };

// 1) Cùng tập khóa
foreach (['en', 'ja'] as $l) {
    foreach (array_diff_key($dict['vi'], $dict[$l]) as $k => $_) $say("[$l] thiếu khóa: $k");
    foreach (array_diff_key($dict[$l], $dict['vi']) as $k => $_) $say("[$l] thừa khóa: $k");
}
// 3) Tham số
foreach (['en', 'ja'] as $l) {
    foreach ($dict['vi'] as $k => $v) {
        if (!isset($dict[$l][$k])) continue;
        preg_match_all('/:[a-z_]+/', $v, $a);
        preg_match_all('/:[a-z_]+/', $dict[$l][$k], $b);
        $x = array_unique($a[0]); $y = array_unique($b[0]); sort($x); sort($y);
        if ($x !== $y) $say("[$l] tham số khác nhau ở $k: " . implode(',', $x) . ' vs ' . implode(',', $y));
    }
    foreach ($dict[$l] as $k => $v) if (trim($v) === '') $say("[$l] giá trị rỗng: $k");
}

// 2) Khóa dùng trong mã
$groups = 'admin|auth|chat|common|conv|dash|error|field|fmt|home|js|mail|nav|notif|profile|project|support|task|time|validation|status|priority|role|log';
$used = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $p = str_replace('\\', '/', $f->getPathname());
    if (!preg_match('#/(app|resources|routes|config|public/assets/js)/.*\.(php|js)$#', $p)) continue;
    $s = file_get_contents($p);
    // Khóa của chuỗi biểu đồ nằm trong data-series="ten:nhom.khoa,..."
    if (preg_match_all('/data-series="([^"]+)"/', $s, $ds)) {
        foreach ($ds[1] as $list) foreach (explode(',', $list) as $pair) { $x = explode(':', $pair); if (isset($x[1])) $used[$x[1]] = basename($p); }
    }
    if (preg_match_all("/['\"]((?:$groups)\\.[a-z0-9_]+(?:\\.[a-z0-9_]+)*)['\"]/", $s, $m)) {
        foreach ($m[1] as $k) $used[$k] = basename($p);
    }
}
// Tên hành động nhật ký (ActivityService::log) được dịch qua tiền tố "log." nên không phải khóa trực tiếp.
$actions = '/^(profile\.update|project\.(update|delete|member_add|member_remove)|chat\.(support_(open|claim|close|reopen)|message_delete)|task\.(update|status|comment|delete))$/';
$ignore = '/^(admin|auth)\.(css|js)$|\.(css|js)$|^(admin|task|chat|error)\.(status_|due_|sort_|title_|support_)$|^app\./';
$dyn = [
    'task.due_' => ['overdue', 'today', 'week', 'none'], 'task.sort_' => ['due', 'priority', 'created', 'updated'],
    'admin.status_' => ['active', 'locked', 'hidden'], 'error.title_' => [403, 404, 419, 429, 500], 'error.' => [403, 404, 419, 429, 500],
    'status.' => ['todo', 'in_progress', 'review', 'done'], 'priority.' => ['low', 'medium', 'high', 'urgent'],
    'role.' => ['admin', 'support', 'user'], 'conv.status.' => ['open', 'pending', 'closed'],
    'home.' => ['f1_title', 'f1_text', 'f2_title', 'f2_text', 'f3_title', 'f3_text', 'f4_title', 'f4_text'],
    'notif.' => ['task_assigned', 'task_status', 'task_comment', 'project_added'],
    'log.chat.' => ['message_delete', 'support_open', 'support_claim', 'support_close', 'support_reopen'],
];
foreach ($dyn as $pre => $vals) foreach ($vals as $v) $used[$pre . $v] = '(động)';
foreach ($used as $k => $where) {
    if (preg_match($ignore, $k) || preg_match($actions, $k)) continue;
    if (!isset($dict['vi'][$k])) $say("khóa dùng trong mã nhưng chưa có trong vi.php: $k  ($where)");
}
echo $fail === 0 ? "OK: " . count($dict['vi']) . " khóa x " . count($langs) . " ngôn ngữ, không có khóa thiếu/thừa.\n" : "\n$fail vấn đề.\n";
exit($fail === 0 ? 0 : 1);
