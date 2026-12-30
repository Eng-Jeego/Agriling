<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
require_login(['admin']);
$layout = 'dashboard';
$title = 'Reports';
require BASE_PATH . '/includes/header.php';

show_cards([
    'Active users' => fetch_count("SELECT COUNT(*) FROM users WHERE status = 'active'"),
    'Open requests' => fetch_count("SELECT COUNT(*) FROM buyer_requests WHERE status = 'pending'"),
    'Open orders' => fetch_count("SELECT COUNT(*) FROM orders WHERE status NOT IN ('completed','cancelled')"),
    'Shopping lists' => fetch_count('SELECT COUNT(*) FROM shopping_lists'),
]);
show_table('Orders by status', fetch_all('SELECT status AS Status, COUNT(*) AS Total FROM orders GROUP BY status'));
show_table('Products by availability', fetch_all('SELECT status AS Status, COUNT(*) AS Total FROM products GROUP BY status'));
show_table('Average market price (latest day per crop)', fetch_all(
    "SELECT c.name AS Crop, ROUND(AVG(mp.price),2) AS AvgPrice, mp.unit AS Unit
     FROM market_prices mp JOIN commodities c ON c.id = mp.commodity_id
     WHERE mp.recorded_date = (SELECT MAX(x.recorded_date) FROM market_prices x WHERE x.commodity_id = mp.commodity_id AND x.unit = mp.unit)
     GROUP BY c.name, mp.unit ORDER BY c.name"
));
require BASE_PATH . '/includes/footer.php';
