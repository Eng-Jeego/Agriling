<?php
$title = 'Market Prices';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/queries.php';
$selected = (int) ($_GET['commodity'] ?? 0);
$commodities = $pdo->query('SELECT id, name FROM commodities ORDER BY name')->fetchAll();
$prices = getLatestPrices($pdo, $selected);
?>
<div class="container py-4">
  <h1 class="h3">Daily market prices</h1>
  <p class="text-muted">Each row is the newest price for that product, market and unit.</p>
  <form method="get" class="d-flex gap-2 mb-4" style="max-width:480px">
    <select name="commodity" class="form-select">
      <option value="0">All products</option>
      <?php foreach ($commodities as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= $selected === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-leaf">Filter</button>
  </form>
  <?php require __DIR__ . '/includes/price_table.php'; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
