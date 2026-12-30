<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$user = require_login(['farmer']);
$layout = 'dashboard';
$title = 'My products';
$id = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('do') === 'delete') {
    check_csrf();
    $pid = (int) post('id');
    try {
        $pdo->prepare('DELETE FROM products WHERE id = ? AND farmer_id = ?')->execute([$pid, $id]);
        log_activity($id, "Deleted product #$pid");
        flash('success', 'Product deleted.');
    } catch (PDOException $e) {
        flash('error', 'Cannot delete: this product is used in a request or order.');
    }
    redirect(url('farmer/products.php'));
}

require BASE_PATH . '/includes/header.php';
echo '<div class="page-toolbar"><h1 class="h4 mb-0">Harvest listings</h1><a class="btn btn-leaf" href="' . e(url('farmer/product-form.php')) . '">Add product</a></div>';
$rows = fetch_all('SELECT id, name AS Product, quantity AS Qty, unit AS Unit, price AS Price, harvest_date AS Harvest, status AS Status FROM products WHERE farmer_id = ? ORDER BY id DESC', [$id]);
foreach ($rows as &$r) {
    $pid = (int) $r['id'];
    $r['Price'] = money((float) $r['Price']);
    $r['Unit'] = unit_label($r['Unit']);
    $r['_actions'] = '<a class="btn btn-sm btn-outline-success" href="' . e(url('farmer/product-form.php?id=' . $pid)) . '">Edit</a> ' . csrf_delete_btn(url('farmer/products.php'), $pid);
    unset($r['id']);
}
unset($r);
show_table('My products', $rows);
require BASE_PATH . '/includes/footer.php';
