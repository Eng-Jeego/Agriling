<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$user = require_login(['farmer']);
$layout = 'dashboard';
$title = 'Farmer dashboard';
$id = (int) $user['id'];
require BASE_PATH . '/includes/header.php';
show_cards([
    'My products' => fetch_count('SELECT COUNT(*) FROM products WHERE farmer_id = ?', [$id]),
    'Pending requests' => fetch_count("SELECT COUNT(*) FROM buyer_requests r JOIN products p ON p.id = r.product_id WHERE p.farmer_id = ? AND r.status = 'pending'", [$id]),
    'My orders' => fetch_count('SELECT COUNT(*) FROM orders WHERE farmer_id = ?', [$id]),
    'Available qty' => fetch_count('SELECT COALESCE(SUM(quantity),0) FROM products WHERE farmer_id = ? AND status = ?', [$id, 'available']),
]);
show_table('My products', fetch_all(
    'SELECT name AS Product, quantity AS Quantity, unit AS Unit, price AS Price, harvest_date AS Harvest, status AS Status FROM products WHERE farmer_id = ? ORDER BY id DESC',
    [$id]
));
show_table('Latest buyer requests', fetch_all(
    'SELECT p.name AS Product, u.username AS Buyer, r.quantity AS Quantity, r.status AS Status FROM buyer_requests r JOIN products p ON p.id = r.product_id JOIN users u ON u.id = r.buyer_id WHERE p.farmer_id = ? ORDER BY r.id DESC LIMIT 8',
    [$id]
));
require BASE_PATH . '/includes/footer.php';
