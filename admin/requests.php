<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$admin = require_login(['admin']);
$layout = 'dashboard';
$title = 'Buyer requests';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int) post('id');
    $status = post('status');
    if (in_array($status, ['pending', 'accepted', 'rejected', 'cancelled'], true)) {
        $pdo->prepare('UPDATE buyer_requests SET status = ? WHERE id = ?')->execute([$status, $id]);
        log_activity((int) $admin['id'], "Set request #$id to $status");
        flash('success', 'Request updated.');
    }
    redirect(url('admin/requests.php'));
}

require BASE_PATH . '/includes/header.php';
$rows = fetch_all(
    "SELECT r.id, p.name AS Product, b.username AS Buyer, f.username AS Farmer, r.quantity AS Qty, r.status AS Status, r.created_at AS Date
     FROM buyer_requests r
     JOIN products p ON p.id = r.product_id
     JOIN users b ON b.id = r.buyer_id
     JOIN users f ON f.id = p.farmer_id
     ORDER BY r.id DESC"
);
foreach ($rows as &$r) {
    $rid = (int) $r['id'];
    $form = '<form method="post" class="d-flex gap-1">' . csrf_field() . '<input type="hidden" name="id" value="' . $rid . '">'
          . '<select name="status" class="form-select form-select-sm">';
    foreach (['pending','accepted','rejected','cancelled'] as $s) {
        $sel = $r['Status'] === $s ? ' selected' : '';
        $form .= '<option' . $sel . '>' . $s . '</option>';
    }
    $form .= '</select><button class="btn btn-sm btn-leaf">Save</button></form>';
    $r['_actions'] = $form;
    unset($r['id']);
}
unset($r);
show_table('All buyer requests', $rows);
require BASE_PATH . '/includes/footer.php';
