<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$user = require_login(['consumer']);
$layout = 'dashboard';
$title = 'Consumer dashboard';
$id = (int) $user['id'];
require BASE_PATH . '/includes/header.php';
show_cards([
    'Shopping lists' => fetch_count('SELECT COUNT(*) FROM shopping_lists WHERE user_id = ?', [$id]),
    'Active markets' => fetch_count("SELECT COUNT(*) FROM markets WHERE status = 'active'"),
    'Crops with prices' => fetch_count('SELECT COUNT(DISTINCT commodity_id) FROM market_prices'),
]);
show_table('Saved lists', fetch_all('SELECT name AS List, created_at AS Created FROM shopping_lists WHERE user_id = ? ORDER BY id DESC', [$id]));
echo '<a class="btn btn-leaf mt-2" href="' . e(url('consumer/calculator.php')) . '">Open shopping calculator</a>';
require BASE_PATH . '/includes/footer.php';
