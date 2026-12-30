<?php
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$activeCat = (int) ($_GET['category'] ?? 0);
?>
<aside class="col-lg-3 mb-4">
  <div class="filter-card">
    <h2>Categories</h2>
    <a class="<?= $activeCat === 0 ? 'active' : '' ?>" href="<?= e(url('products.php')) ?>">All harvests</a>
    <?php foreach ($categories as $cat): ?>
      <a class="<?= $activeCat === (int) $cat['id'] ? 'active' : '' ?>" href="<?= e(url('products.php?category=' . (int) $cat['id'])) ?>">
        <?= e($cat['name']) ?>
      </a>
    <?php endforeach; ?>
  </div>
</aside>
