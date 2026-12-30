<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$folders = [
    'admin' => 'admin/dashboard.php',
    'farmer' => 'farmer/dashboard.php',
    'wholesaler' => 'buyer/dashboard.php',
    'retailer' => 'buyer/dashboard.php',
    'consumer' => 'consumer/dashboard.php',
];
redirect(url($folders[$user['user_type']] ?? 'index.php'));
