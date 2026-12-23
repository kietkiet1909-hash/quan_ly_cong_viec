<?php $f = $filters; $me = auth(); ?>
<div class="page-header">
  <div><h1><?= e(__('admin.users')) ?></h1><p><?= e(__('admin.users_sub')) ?></p></div>
  <div class="page-actions"><a class="btn btn-primary" href="<?= e(url('/admin/users/create')) ?>"><?= icon('user-plus') ?> <?= e(__('admin.user_create')) ?></a></div>
</div>
<div class="card">
  <form class="filter-bar" method="get" action="<?= e(url('/admin/users')) ?>" data-autosubmit role="search">
    <div class="f grow"><label for="uq"><?= e(__('common.search')) ?></label><input class="input" id="uq" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(__('admin.users_search_ph')) ?>" maxlength="100"></div>
    <div class="f"><label for="ur"><?= e(__('field.role')) ?></label>
      <select class="input" id="ur" name="role"><option value=""><?= e(__('common.all')) ?></option>
        <?php foreach (['admin', 'support', 'user'] as $r): ?><option value="<?= e($r) ?>"<?= selected($f['role'], $r) ?>><?= e(__('role.' . $r)) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="us"><?= e(__('field.status')) ?></label>
      <select class="input" id="us" name="status"><option value=""><?= e(__('common.all')) ?></option>
        <option value="active"<?= selected($f['status'], 'active') ?>><?= e(__('admin.status_active')) ?></option>
        <option value="locked"<?= selected($f['status'], 'locked') ?>><?= e(__('admin.status_locked')) ?></option></select></div>
    <div class="f"><button class="btn btn-primary" type="submit"><?= icon('search') ?> <?= e(__('common.filter')) ?></button></div>
  </form>
  <?php if (!$rows): ?>
    <?php partial('components/empty', ['icon' => 'users', 'title' => __('admin.users_empty')]); ?>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table responsive">
      <thead><tr><th><?= e(__('field.full_name')) ?></th><th><?= e(__('field.email')) ?></th><th><?= e(__('field.role')) ?></th><th><?= e(__('field.status')) ?></th><th><?= e(__('admin.last_seen')) ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="<?= e(__('field.full_name')) ?>"><span class="user-cell"><?= avatar_html($r['full_name']) ?><span><b><?= e($r['full_name']) ?></b><br><span class="text-xs muted">@<?= e($r['username']) ?></span></span></span></td>
          <td data-label="<?= e(__('field.email')) ?>"><?= e($r['email']) ?></td>
          <td data-label="<?= e(__('field.role')) ?>"><span class="badge role-<?= e($r['role']) ?>"><?= e(__('role.' . $r['role'])) ?></span></td>
          <td data-label="<?= e(__('field.status')) ?>"><span class="badge status-<?= e($r['status']) ?>"><?= e(__('admin.status_' . $r['status'])) ?></span></td>
          <td data-label="<?= e(__('admin.last_seen')) ?>" class="nowrap"><?= e($r['last_seen_at'] ? time_ago($r['last_seen_at']) : '—') ?></td>
          <td class="cell-actions">
            <a class="btn btn-ghost btn-icon" href="<?= e(url('/admin/users/' . $r['id'] . '/edit')) ?>" aria-label="<?= e(__('common.edit')) ?>" data-tooltip="<?= e(__('common.edit')) ?>"><?= icon('edit') ?></a>
            <?php if ((int) $r['id'] !== (int) $me['id']): ?>
              <form class="inline-form" method="post" action="<?= e(url('/admin/users/' . $r['id'] . '/toggle-lock')) ?>"
                    data-confirm="<?= e(__($r['status'] === 'active' ? 'admin.confirm_lock' : 'admin.confirm_unlock', ['name' => $r['full_name']])) ?>"><?= csrf_field() ?>
                <button class="btn btn-ghost btn-icon" type="submit" aria-label="<?= e(__($r['status'] === 'active' ? 'admin.lock' : 'admin.unlock')) ?>" data-tooltip="<?= e(__($r['status'] === 'active' ? 'admin.lock' : 'admin.unlock')) ?>"><?= icon($r['status'] === 'active' ? 'lock' : 'unlock') ?></button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php partial('components/pagination', ['pg' => $pg]); ?>
  <?php endif; ?>
</div>
