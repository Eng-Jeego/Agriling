<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
require_once __DIR__ . '/../includes/orders.php';
$user = require_login(['farmer']);
$layout = 'dashboard';
$title = 'Buyer requests';
$farmerId = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $rid = (int) post('id');
    $msg = post('do') === 'accept' ? accept_request($rid, $farmerId) : reject_request($rid, $farmerId);
    flash($msg ? 'error' : 'success', $msg ?: 'Request updated.');
    redirect(url('farmer/requests.php'));
}

require BASE_PATH . '/includes/header.php';
$rows = fetch_all(
    "SELECT r.id, p.name AS Product, u.username AS Buyer, r.quantity AS Qty, p.unit AS Unit, r.notes AS Notes, r.status AS Status, r.created_at AS Date
     FROM buyer_requests r
     JOIN products p ON p.id = r.product_id
     JOIN users u ON u.id = r.buyer_id
     WHERE p.farmer_id = ? ORDER BY r.id DESC",
    [$farmerId]
);
foreach ($rows as &$r) {
    $rid = (int) $r['id'];
    $r['Unit'] = unit_label($r['Unit']);
    if ($r['Status'] === 'pending') {
        $r['_actions'] = '<form method="post" class="d-inline">' . csrf_field() . '<input type="hidden" name="id" value="' . $rid . '"><input type="hidden" name="do" value="accept"><button class="btn btn-sm btn-leaf">Accept</button></form> '
            . '<form method="post" class="d-inline" data-confirm="Reject this request?">' . csrf_field() . '<input type="hidden" name="id" value="' . $rid . '"><input type="hidden" name="do" value="reject"><button class="btn btn-sm btn-outline-danger">Reject</button></form>';
    } else {
        $r['_actions'] = '';
    }
    unset($r['id']);
}
unset($r);
show_table('Requests for your harvests', $rows);
require BASE_PATH . '/includes/footer.php';
