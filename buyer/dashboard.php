<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$user = require_login(['wholesaler', 'retailer']);
$layout = 'dashboard';
$title = 'Buyer dashboard';
$id = (int) $user['id'];
require BASE_PATH . '/includes/header.php';
show_cards([
    'My requests' => fetch_count('SELECT COUNT(*) FROM buyer_requests WHERE buyer_id = ?', [$id]),
    'Pending' => fetch_count("SELECT COUNT(*) FROM buyer_requests WHERE buyer_id = ? AND status = 'pending'", [$id]),
    'My orders' => fetch_count('SELECT COUNT(*) FROM orders WHERE buyer_id = ?', [$id]),
]);
show_table('Recent requests', fetch_all(
    'SELECT p.name AS Product, r.quantity AS Quantity, r.status AS Status, r.created_at AS Date FROM buyer_requests r JOIN products p ON p.id = r.product_id WHERE r.buyer_id = ? ORDER BY r.id DESC LIMIT 8',
    [$id]
));
show_table('Orders', fetch_all(
    'SELECT id AS Number, total AS Total, status AS Status, created_at AS Date FROM orders WHERE buyer_id = ? ORDER BY id DESC LIMIT 8',
    [$id]
));
require BASE_PATH . '/includes/footer.php';
