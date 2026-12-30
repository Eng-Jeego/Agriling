<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$user = require_login(['wholesaler', 'retailer']);
$layout = 'dashboard';
$title = 'My requests';
$id = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('do') === 'cancel') {
    check_csrf();
    $pdo->prepare("UPDATE buyer_requests SET status = 'cancelled' WHERE id = ? AND buyer_id = ? AND status = 'pending'")
        ->execute([(int) post('id'), $id]);
    flash('success', 'Request cancelled.');
    redirect(url('buyer/requests.php'));
}

require BASE_PATH . '/includes/header.php';
$rows = fetch_all(
    'SELECT r.id, p.name AS Product, r.quantity AS Qty, r.notes AS Notes, r.status AS Status, r.created_at AS Date
     FROM buyer_requests r JOIN products p ON p.id = r.product_id WHERE r.buyer_id = ? ORDER BY r.id DESC',
    [$id]
);
foreach ($rows as &$r) {
    $rid = (int) $r['id'];
    $r['_actions'] = $r['Status'] === 'pending'
        ? '<form method="post" class="d-inline" data-confirm="Cancel this request?">' . csrf_field() . '<input type="hidden" name="do" value="cancel"><input type="hidden" name="id" value="' . $rid . '"><button class="btn btn-sm btn-outline-danger">Cancel</button></form>'
        : '';
    unset($r['id']);
}
unset($r);
echo '<p class="text-muted">Open a harvest from Browse harvests to send a new request.</p>';
show_table('Purchase requests', $rows);
require BASE_PATH . '/includes/footer.php';
