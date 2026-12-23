<?php $f = $filters; ?>
<div class="page-header">
  <div><h1><?= e(__('nav.support')) ?></h1><p><?= e(__('support.subtitle')) ?></p></div>
</div>
<div class="queue-stats">
  <div class="chip"><b><?= (int) $stats['open_count'] ?></b><?= e(__('conv.status.open')) ?></div>
  <div class="chip"><b><?= (int) $stats['pending_count'] ?></b><?= e(__('conv.status.pending')) ?></div>
  <div class="chip"><b><?= (int) $stats['unassigned'] ?></b><?= e(__('dash.sup_unassigned')) ?></div>
  <div class="chip"><b><?= (int) $stats['mine'] ?></b><?= e(__('dash.sup_mine')) ?></div>
  <div class="chip"><b><?= (int) $stats['closed_count'] ?></b><?= e(__('conv.status.closed')) ?></div>
</div>
<div class="card">
  <form class="filter-bar" method="get" action="<?= e(url('/support')) ?>" data-autosubmit role="search">
    <div class="f grow"><label for="sq"><?= e(__('common.search')) ?></label><input class="input" id="sq" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(__('support.search_ph')) ?>" maxlength="100"></div>
    <div class="f"><label for="sst"><?= e(__('field.status')) ?></label>
      <select class="input" id="sst" name="status"><option value=""><?= e(__('common.all')) ?></option>
        <?php foreach (['open', 'pending', 'closed'] as $s): ?><option value="<?= e($s) ?>"<?= selected($f['status'], $s) ?>><?= e(__('conv.status.' . $s)) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="sas"><?= e(__('support.assigned')) ?></label>
      <select class="input" id="sas" name="assigned"><option value=""><?= e(__('common.all')) ?></option>
        <option value="me"<?= selected($f['assigned'], 'me') ?>><?= e(__('support.assigned_me')) ?></option>
        <option value="none"<?= selected($f['assigned'], 'none') ?>><?= e(__('support.assigned_none')) ?></option></select></div>
    <div class="f"><button class="btn btn-primary" type="submit"><?= icon('search') ?> <?= e(__('common.filter')) ?></button></div>
  </form>
  <?php if (!$rows): ?>
    <?php partial('components/empty', ['icon' => 'headphones', 'title' => __('support.empty_title'), 'text' => __('support.empty_text')]); ?>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table responsive">
        <thead><tr><th><?= e(__('chat.subject')) ?></th><th><?= e(__('support.requester')) ?></th><th><?= e(__('field.status')) ?></th><th><?= e(__('support.handler')) ?></th><th><?= e(__('support.last_activity')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td data-label="<?= e(__('chat.subject')) ?>"><a class="task-title-link" href="<?= e(url('/chat?c=' . $r['id'])) ?>"><?= e($r['subject']) ?></a><div class="text-xs muted"><?= e(__('support.messages_count', ['n' => $r['message_count']])) ?></div></td>
            <td data-label="<?= e(__('support.requester')) ?>"><span class="user-cell"><?= avatar_html($r['creator_name'], 'sm') ?><?= e($r['creator_name']) ?></span></td>
            <td data-label="<?= e(__('field.status')) ?>"><span class="badge conv-<?= e($r['status']) ?>"><?= e(__('conv.status.' . $r['status'])) ?></span></td>
            <td data-label="<?= e(__('support.handler')) ?>"><?= e($r['assignee_name'] ?: '—') ?></td>
            <td data-label="<?= e(__('support.last_activity')) ?>" class="nowrap" title="<?= e(fmt_datetime($r['last_message_at'] ?? $r['created_at'])) ?>"><?= e(time_ago($r['last_message_at'] ?? $r['created_at'])) ?></td>
            <td class="cell-actions"><a class="btn btn-sm btn-soft" href="<?= e(url('/chat?c=' . $r['id'])) ?>"><?= icon('message') ?> <?= e(__('support.open_chat')) ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php partial('components/pagination', ['pg' => $pg]); ?>
  <?php endif; ?>
</div>
