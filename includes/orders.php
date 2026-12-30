<?php
/**
 * Turn an accepted buyer request into an order (orders + order_items).
 */
function accept_request(int $requestId, int $farmerId): string
{
    global $pdo;
    $req = fetch_one(
        "SELECT r.*, p.farmer_id, p.price, p.quantity AS stock, p.status AS product_status, p.name
         FROM buyer_requests r JOIN products p ON p.id = r.product_id WHERE r.id = ?",
        [$requestId]
    );
    if (!$req || (int) $req['farmer_id'] !== $farmerId) {
        return 'Request not found.';
    }
    if ($req['status'] !== 'pending') {
        return 'Only pending requests can be accepted.';
    }
    if ($req['product_status'] !== 'available' || (float) $req['quantity'] > (float) $req['stock']) {
        return 'Not enough harvest quantity to accept this request.';
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE buyer_requests SET status = 'accepted' WHERE id = ?")->execute([$requestId]);
        $total = (float) $req['quantity'] * (float) $req['price'];
        $pdo->prepare('INSERT INTO orders (buyer_id, farmer_id, request_id, total, status) VALUES (?,?,?,?,?)')
            ->execute([(int) $req['buyer_id'], $farmerId, $requestId, $total, 'confirmed']);
        $orderId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?,?,?,?)')
            ->execute([$orderId, (int) $req['product_id'], $req['quantity'], $req['price']]);
        $left = (float) $req['stock'] - (float) $req['quantity'];
        $status = $left <= 0 ? 'sold_out' : 'available';
        $pdo->prepare('UPDATE products SET quantity = ?, status = ? WHERE id = ?')->execute([max(0, $left), $status, $req['product_id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        return 'Could not create the order.';
    }
    log_activity($farmerId, 'Accepted request #' . $requestId . ' for ' . $req['name']);
    return '';
}

function reject_request(int $requestId, int $farmerId): string
{
    global $pdo;
    $req = fetch_one(
        "SELECT r.id, p.farmer_id FROM buyer_requests r JOIN products p ON p.id = r.product_id WHERE r.id = ? AND r.status = 'pending'",
        [$requestId]
    );
    if (!$req || (int) $req['farmer_id'] !== $farmerId) {
        return 'Request not found.';
    }
    $pdo->prepare("UPDATE buyer_requests SET status = 'rejected' WHERE id = ?")->execute([$requestId]);
    log_activity($farmerId, 'Rejected request #' . $requestId);
    return '';
}
