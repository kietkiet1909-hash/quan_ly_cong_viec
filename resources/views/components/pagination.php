<?php
/** @var array $pg {total,page,per,pages} */
if (($pg['pages'] ?? 1) <= 1) { return; }
$page = $pg['page'];
$pages = $pg['pages'];
$from = max(1, $page - 2);
$to = min($pages, $page + 2);
?>
<nav class="pagination" aria-label="<?= e(__('common.pagination')) ?>">
  <?php if ($page > 1): ?>
    <a href="<?= e(query_with(['page' => $page - 1])) ?>" aria-label="<?= e(__('common.prev')) ?>"><?= icon('chevron-left') ?></a>
  <?php else: ?><span class="disabled"><?= icon('chevron-left') ?></span><?php endif; ?>
  <?php if ($from > 1): ?><a href="<?= e(query_with(['page' => 1])) ?>">1</a><?php if ($from > 2): ?><span class="info">…</span><?php endif; ?><?php endif; ?>
  <?php for ($i = $from; $i <= $to; $i++): ?>
    <?php if ($i === $page): ?><span class="current" aria-current="page"><?= $i ?></span>
    <?php else: ?><a href="<?= e(query_with(['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
  <?php endfor; ?>
  <?php if ($to < $pages): ?><?php if ($to < $pages - 1): ?><span class="info">…</span><?php endif; ?><a href="<?= e(query_with(['page' => $pages])) ?>"><?= $pages ?></a><?php endif; ?>
  <?php if ($page < $pages): ?>
    <a href="<?= e(query_with(['page' => $page + 1])) ?>" aria-label="<?= e(__('common.next')) ?>"><?= icon('chevron-right') ?></a>
  <?php else: ?><span class="disabled"><?= icon('chevron-right') ?></span><?php endif; ?>
  <span class="info"><?= e(__('common.total_items', ['n' => $pg['total']])) ?></span>
</nav>
