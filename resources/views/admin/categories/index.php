<div class="page-header">
  <div><h1><?= e(__('admin.categories')) ?></h1><p><?= e(__('admin.categories_sub')) ?></p></div>
  <div class="page-actions"><a class="btn btn-primary" href="<?= e(url('/admin/categories/create')) ?>"><?= icon('plus') ?> <?= e(__('admin.category_create')) ?></a></div>
</div>
<div class="card">
  <?php if (!$rows): ?>
    <?php partial('components/empty', ['icon' => 'tag', 'title' => __('admin.categories_empty')]); ?>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table responsive">
      <thead><tr><th><?= e(__('field.name')) ?> (<?= e(\App\Core\Lang::available()[\App\Core\Lang::current()]['short']) ?>)</th><th><?= e(__('admin.translations')) ?></th><th><?= e(__('field.sort_order')) ?></th><th><?= e(__('field.status')) ?></th><th><?= e(__('admin.tasks_count')) ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $c): ?>
        <tr>
          <td data-label="<?= e(__('field.name')) ?>"><span class="cat-chip"><span class="color-dot" style="background:<?= e($c['color']) ?>"></span><?= e($c['name']) ?></span></td>
          <td data-label="<?= e(__('admin.translations')) ?>">
            <?php foreach (\App\Models\Category::find((int) $c['id'])['names'] as $code => $n): ?><span class="lang-flag" title="<?= e($n) ?>"><?= e(strtoupper($code)) ?></span> <?php endforeach; ?>
          </td>
          <td data-label="<?= e(__('field.sort_order')) ?>"><?= (int) $c['sort_order'] ?></td>
          <td data-label="<?= e(__('field.status')) ?>"><span class="badge <?= $c['is_active'] ? 'status-active' : 'status-locked' ?>"><?= e($c['is_active'] ? __('admin.status_active') : __('admin.status_hidden')) ?></span></td>
          <td data-label="<?= e(__('admin.tasks_count')) ?>"><?= (int) $c['task_count'] ?></td>
          <td class="cell-actions">
            <a class="btn btn-ghost btn-icon" href="<?= e(url('/admin/categories/' . $c['id'] . '/edit')) ?>" aria-label="<?= e(__('common.edit')) ?>"><?= icon('edit') ?></a>
            <form class="inline-form" method="post" action="<?= e(url('/admin/categories/' . $c['id'] . '/delete')) ?>" data-confirm="<?= e(__('admin.confirm_delete_category', ['name' => $c['name']])) ?>"><?= csrf_field() ?>
              <button class="btn btn-ghost btn-icon" type="submit" aria-label="<?= e(__('common.delete')) ?>"><?= icon('trash') ?></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
