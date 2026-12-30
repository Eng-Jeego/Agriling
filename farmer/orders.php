<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$user = require_login(['farmer']);
$layout = 'dashboard';
$title = 'Orders';
$farmerId = (int) $user['id'];
$states = ['pending','confirmed','processing','completed','cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $oid = (int) post('id');
    $status = post('status');
    if (in_array($status, $states, true)) {
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND farmer_id = ?')->execute([$status, $oid, $farmerId]);
        log_activity($farmerId, "Updated order #$oid to $status");
        flash('success', 'Order status saved.');
    }
    redirect(url('farmer/orders.php'));
}

require BASE_PATH . '/includes/header.php';
$rows = fetch_all(
    "SELECT o.id, u.username AS Buyer, o.total AS Total, o.status AS Status, o.created_at AS Date
     FROM orders o JOIN users u ON u.id = o.buyer_id WHERE o.farmer_id = ? ORDER BY o.id DESC",
    [$farmerId]
);
foreach ($rows as &$r) {
    $oid = (int) $r['id'];
    $r['Total'] = money((float) $r['Total']);
    $form = '<form method="post" class="d-flex gap-1">' . csrf_field() . '<input type="hidden" name="id" value="' . $oid . '"><select name="status" class="form-select form-select-sm">';
    foreach ($states as $s) {
        $form .= '<option' . ($r['Status'] === $s ? ' selected' : '') . '>' . $s . '</option>';
    }
    $form .= '</select><button class="btn btn-sm btn-leaf">Save</button></form>';
    $r['_actions'] = $form;
    unset($r['id']);
}
unset($r);
show_table('Orders from buyers', $rows);
require BASE_PATH . '/includes/footer.php';
