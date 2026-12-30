<?php
$title = 'Products';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/queries.php';
$search = query_str('search');
$category = (int) ($_GET['category'] ?? 0);
$products = getProducts($pdo, $search, $category, 60, '');
$products = array_values(array_filter($products, fn($p) => in_array($p['status'], ['available', 'upcoming'], true)));
?>
<section class="page-hero-sm" style="--hero-bg: url('<?= e(asset('images/hero-harvest.jpg')) ?>')">
  <div class="container position-relative">
    <p class="eyebrow text-white-50 mb-1">Fresh Marketplace</p>
    <h1 class="h2 mb-1 text-white">Agricultural products</h1>
    <p class="text-white-50 mb-0">Search and filter live harvests published directly by local farmers.</p>
  </div>
</section>
<div class="container py-4">
  <div class="row">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="col-lg-9">
      <form method="get" class="d-flex gap-2 mb-4">
        <input type="search" name="search" class="form-control" value="<?= e($search) ?>" placeholder="Search products...">
        <?php if ($category): ?><input type="hidden" name="category" value="<?= (int) $category ?>"><?php endif; ?>
        <button class="btn btn-leaf">Search</button>
      </form>
      <?php require __DIR__ . '/includes/product_cards.php'; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
