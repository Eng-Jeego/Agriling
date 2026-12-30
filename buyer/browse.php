<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/queries.php';
require_login(['wholesaler', 'retailer']);
$layout = 'dashboard';
$title = 'Browse harvests';
$search = query_str('search');
$category = (int) ($_GET['category'] ?? 0);
$products = getProducts($pdo, $search, $category, 60, '');
$products = array_values(array_filter($products, fn($p) => $p['status'] !== 'sold_out'));
require BASE_PATH . '/includes/header.php';
?>
<form method="get" class="d-flex gap-2 mb-4">
  <input class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search harvests...">
  <button class="btn btn-leaf">Search</button>
</form>
<?php require BASE_PATH . '/includes/product_cards.php'; ?>
<?php require BASE_PATH . '/includes/footer.php'; ?>
