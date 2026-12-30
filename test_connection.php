<?php
// Temporary test page. Delete before submission.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$tables = ['users', 'categories', 'commodities', 'markets', 'products', 'market_prices'];

echo '<h2>AgriLink: connection OK</h2><ul>';
foreach ($tables as $table) {   // names come from the fixed list above
    $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    echo '<li>' . e($table) . ': ' . e($count) . '</li>';
}
echo '</ul>';
