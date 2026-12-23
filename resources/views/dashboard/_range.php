<div class="segmented range-switch" role="group" aria-label="<?= e(__('dash.range')) ?>">
  <?php foreach ([7, 30, 90] as $d): ?>
    <a href="<?= e(query_with(['range' => $d])) ?>" class="<?= (int) $range === $d ? 'active' : '' ?>"<?= (int) $range === $d ? ' aria-current="true"' : '' ?>><?= e(__('dash.days', ['n' => $d])) ?></a>
  <?php endforeach; ?>
</div>
