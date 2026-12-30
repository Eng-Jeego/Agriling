<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$admin = require_login(['admin']);
$layout = 'dashboard';
$title = 'Orders';
$states = ['pending','confirmed','processing','completed','cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int) post('id');
    $status = post('status');
    if (in_array($status, $states, true)) {
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
        log_activity((int) $admin['id'], "Set order #$id to $status");
        flash('success', 'Order updated.');
    }
    redirect(url('admin/orders.php'));
}

require BASE_PATH . '/includes/header.php';
$rows = fetch_all(
    "SELECT o.id, b.username AS Buyer, f.username AS Farmer, o.total AS Total, o.status AS Status, o.created_at AS Date
     FROM orders o JOIN users b ON b.id = o.buyer_id JOIN users f ON f.id = o.farmer_id ORDER BY o.id DESC"
);
foreach ($rows as &$r) {
    $rid = (int) $r['id'];
    $r['Total'] = money((float) $r['Total']);
    $form = '<form method="post" class="d-flex gap-1">' . csrf_field() . '<input type="hidden" name="id" value="' . $rid . '">'
          . '<select name="status" class="form-select form-select-sm">';
    foreach ($states as $s) {
        $form .= '<option' . ($r['Status'] === $s ? ' selected' : '') . '>' . $s . '</option>';
    }
    $form .= '</select><button class="btn btn-sm btn-leaf">Save</button></form>';
    $r['_actions'] = $form;
    unset($r['id']);
}
unset($r);
show_table('Orders', $rows);
require BASE_PATH . '/includes/footer.php';
