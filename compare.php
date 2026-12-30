<?php
$title = 'Compare prices';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/queries.php';
$selected = (int) ($_GET['commodity'] ?? 0);
$commodities = $pdo->query('SELECT id, name FROM commodities ORDER BY name')->fetchAll();
if ($selected === 0 && $commodities) {
    $selected = (int) $commodities[0]['id'];
}
$prices = getLatestPrices($pdo, $selected);
$byUnit = [];
foreach ($prices as $row) {
    $byUnit[$row['unit']][] = $row;
}
$name = fetch_one('SELECT name FROM commodities WHERE id = ?', [$selected])['name'] ?? 'Product';
?>
<div class="container py-4">
  <h1 class="h3">Compare <?= e($name) ?> across markets</h1>
  <p class="text-muted">Cheapest market is highlighted for each measurement unit.</p>
  <form method="get" class="d-flex gap-2 mb-4" style="max-width:480px">
    <select name="commodity" class="form-select">
      <?php foreach ($commodities as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= $selected === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-leaf">Compare</button>
  </form>

  <?php foreach ($byUnit as $unit => $rows): ?>
    <?php usort($rows, fn($a, $b) => $a['price'] <=> $b['price']); ?>
    <h2 class="h5 mt-4">Unit: <?= e(unit_label($unit)) ?></h2>
    <div class="compare-grid">
      <?php foreach ($rows as $i => $row): ?>
        <div class="compare-card <?= $i === 0 ? 'is-best' : '' ?>">
          <?php if ($i === 0): ?><div class="best"><i class="bi bi-award-fill me-1"></i>Lowest price</div><?php endif; ?>
          <h3 class="h5 mb-1"><?= e($row['market']) ?></h3>
          <p class="small text-muted"><i class="bi bi-geo-alt me-1"></i><?= e($row['location']) ?></p>
          <p class="price fs-4 mb-1"><?= e(money((float) $row['price'])) ?></p>
          <p class="small text-muted mb-0">Updated <?= e($row['recorded_date']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$prices): ?><div class="empty-state">No prices recorded for this product yet.</div><?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
