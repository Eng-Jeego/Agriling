<?php
$role = $user['user_type'] ?? '';
$nav = [];

if ($role === 'admin') {
    $nav = [
        'Overview' => url('admin/dashboard.php'),
        'Users' => url('admin/users.php'),
        'Categories' => url('admin/categories.php'),
        'Crops' => url('admin/commodities.php'),
        'Units' => url('admin/units.php'),
        'Products' => url('admin/products.php'),
        'Markets' => url('admin/markets.php'),
        'Market prices' => url('admin/prices.php'),
        'Buyer requests' => url('admin/requests.php'),
        'Orders' => url('admin/orders.php'),
        'Activity' => url('admin/activities.php'),
        'Reports' => url('admin/reports.php'),
        'Profile' => url('admin/profile.php'),
    ];
} elseif ($role === 'farmer') {
    $nav = [
        'Overview' => url('farmer/dashboard.php'),
        'My products' => url('farmer/products.php'),
        'Buyer requests' => url('farmer/requests.php'),
        'Orders' => url('farmer/orders.php'),
        'Farm profile' => url('farmer/profile.php'),
    ];
} elseif (in_array($role, ['wholesaler', 'retailer'], true)) {
    $nav = [
        'Overview' => url('buyer/dashboard.php'),
        'Browse harvests' => url('buyer/browse.php'),
        'My requests' => url('buyer/requests.php'),
        'My orders' => url('buyer/orders.php'),
        'Compare prices' => url('compare.php'),
    ];
} else {
    $nav = [
        'Overview' => url('consumer/dashboard.php'),
        'Shopping calculator' => url('consumer/calculator.php'),
        'Shopping lists' => url('consumer/shopping-list.php'),
        'Market prices' => url('market-prices.php'),
        'Compare' => url('compare.php'),
    ];
}

$current = basename($_SERVER['SCRIPT_NAME']);
?>
<nav class="dash-nav">
  <?php foreach ($nav as $label => $href): ?>
    <?php $active = str_contains($href, $current) ? 'active' : ''; ?>
    <a class="<?= $active ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
