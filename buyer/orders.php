<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$user = require_login(['wholesaler', 'retailer']);
$layout = 'dashboard';
$title = 'My orders';
$id = (int) $user['id'];
$oid = (int) ($_GET['id'] ?? 0);

require BASE_PATH . '/includes/header.php';

if ($oid) {
    $order = fetch_one('SELECT o.*, u.first_name, u.last_name FROM orders o JOIN users u ON u.id = o.farmer_id WHERE o.id = ? AND o.buyer_id = ?', [$oid, $id]);
    if (!$order) {
        echo '<p>Order not found.</p>';
    } else {
        echo '<a href="' . e(url('buyer/orders.php')) . '">Back</a>';
        echo '<h2 class="h4 mt-2">Order #' . (int) $order['id'] . '</h2>';
        echo '<p>Farmer: ' . e($order['first_name'] . ' ' . $order['last_name']) . ' · Status: ' . e($order['status']) . ' · Total: ' . e(money((float) $order['total'])) . '</p>';
        $items = fetch_all(
            'SELECT p.name AS Product, i.quantity AS Qty, i.unit_price AS Price FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = ?',
            [$oid]
        );
        show_table('Items', $items);
    }
} else {
    $rows = fetch_all('SELECT id, total AS Total, status AS Status, created_at AS Date FROM orders WHERE buyer_id = ? ORDER BY id DESC', [$id]);
    foreach ($rows as &$r) {
        $n = (int) $r['id'];
        $r['Total'] = money((float) $r['Total']);
        $r['_actions'] = '<a class="btn btn-sm btn-outline-success" href="' . e(url('buyer/orders.php?id=' . $n)) . '">Items</a>';
        unset($r['id']);
        $r = ['Number' => $n] + $r;
    }
    unset($r);
    show_table('Orders', $rows);
}
require BASE_PATH . '/includes/footer.php';
