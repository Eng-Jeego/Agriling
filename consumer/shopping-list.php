<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$user = require_login(['consumer']);
$layout = 'dashboard';
$title = 'Shopping lists';
$id = (int) $user['id'];
$listId = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = post('do');
    if ($do === 'create') {
        $name = post('name');
        if (strlen($name) < 2) {
            flash('error', 'Enter a list name.');
        } else {
            $pdo->prepare('INSERT INTO shopping_lists (user_id, name) VALUES (?,?)')->execute([$id, $name]);
            flash('success', 'List created.');
        }
        redirect(url('consumer/shopping-list.php'));
    }
    $own = fetch_one('SELECT id FROM shopping_lists WHERE id = ? AND user_id = ?', [(int) post('list_id'), $id]);
    if (!$own) {
        flash('error', 'List not found.');
        redirect(url('consumer/shopping-list.php'));
    }
    $lid = (int) $own['id'];
    if ($do === 'rename') {
        $pdo->prepare('UPDATE shopping_lists SET name = ? WHERE id = ?')->execute([post('name'), $lid]);
        flash('success', 'List renamed.');
    } elseif ($do === 'delete_list') {
        $pdo->prepare('DELETE FROM shopping_lists WHERE id = ?')->execute([$lid]);
        flash('success', 'List deleted.');
        redirect(url('consumer/shopping-list.php'));
    } elseif ($do === 'update_qty') {
        $qty = (float) post('quantity');
        $itemId = (int) post('item_id');
        if ($qty > 0) {
            $pdo->prepare('UPDATE shopping_list_items SET quantity = ? WHERE id = ? AND list_id = ?')->execute([$qty, $itemId, $lid]);
            flash('success', 'Quantity updated.');
        }
    } elseif ($do === 'remove_item') {
        $pdo->prepare('DELETE FROM shopping_list_items WHERE id = ? AND list_id = ?')->execute([(int) post('item_id'), $lid]);
        flash('success', 'Item removed.');
    }
    redirect(url('consumer/shopping-list.php?id=' . $lid));
}

require BASE_PATH . '/includes/header.php';

if (!$listId) {
    echo '<div class="row g-4"><div class="col-lg-4"><form method="post" class="panel">' . csrf_field();
    echo '<h2 class="h5">New shopping list</h2><input type="hidden" name="do" value="create">';
    echo '<label class="form-label">Name <input class="form-control mb-3" name="name" required></label>';
    echo '<button class="btn btn-leaf">Create list</button></form></div><div class="col-lg-8">';
    $rows = fetch_all('SELECT id, name AS List, created_at AS Created FROM shopping_lists WHERE user_id = ? ORDER BY id DESC', [$id]);
    foreach ($rows as &$r) {
        $lid = (int) $r['id'];
        $r['_actions'] = '<a class="btn btn-sm btn-leaf" href="' . e(url('consumer/shopping-list.php?id=' . $lid)) . '">Open</a>';
        unset($r['id']);
    }
    unset($r);
    show_table('Saved lists', $rows);
    echo '</div></div>';
    require BASE_PATH . '/includes/footer.php';
    exit;
}

$list = fetch_one('SELECT * FROM shopping_lists WHERE id = ? AND user_id = ?', [$listId, $id]);
if (!$list) {
    echo '<p>List not found.</p>';
    require BASE_PATH . '/includes/footer.php';
    exit;
}

$items = fetch_all(
    'SELECT i.*, c.name AS product, m.name AS market
     FROM shopping_list_items i
     JOIN commodities c ON c.id = i.commodity_id
     JOIN markets m ON m.id = i.market_id
     WHERE i.list_id = ?',
    [$listId]
);
$total = 0;
$missing = 0;
?>
<a href="<?= e(url('consumer/shopping-list.php')) ?>">All lists</a>
<div class="panel mt-3">
  <form method="post" class="d-flex gap-2 flex-wrap mb-3">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="rename">
    <input type="hidden" name="list_id" value="<?= $listId ?>">
    <input class="form-control" style="max-width:280px" name="name" value="<?= e($list['name']) ?>">
    <button class="btn btn-outline-success">Rename</button>
  </form>
  <form method="post" class="mb-3" data-confirm="Delete this entire list?">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="delete_list">
    <input type="hidden" name="list_id" value="<?= $listId ?>">
    <button class="btn btn-outline-danger btn-sm">Delete list</button>
  </form>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>Product</th><th>Market</th><th>Unit</th><th>Qty</th><th>Est. cost</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($items as $item): ?>
        <?php $cost = list_item_cost($item); if ($cost === null) { $missing++; } else { $total += $cost; } ?>
        <tr>
          <td><?= e($item['product']) ?></td>
          <td><?= e($item['market']) ?></td>
          <td><?= e(unit_label($item['unit'])) ?></td>
          <td>
            <form method="post" class="d-flex gap-1">
              <?= csrf_field() ?>
              <input type="hidden" name="do" value="update_qty">
              <input type="hidden" name="list_id" value="<?= $listId ?>">
              <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
              <input class="form-control form-control-sm" style="width:90px" type="number" step="0.01" min="0.01" name="quantity" value="<?= e($item['quantity']) ?>">
              <button class="btn btn-sm btn-outline-success">Save</button>
            </form>
          </td>
          <td><?= $cost === null ? 'No price' : e(money($cost)) ?></td>
          <td>
            <form method="post" data-confirm="Remove this item?">
              <?= csrf_field() ?>
              <input type="hidden" name="do" value="remove_item">
              <input type="hidden" name="list_id" value="<?= $listId ?>">
              <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">Remove</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$items): ?><tr><td colspan="6" class="text-muted">No items yet. Use the calculator to add products.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="price fs-4 mb-1">Total estimated: <?= e(money($total)) ?></p>
  <?php if ($missing): ?><p class="small text-muted"><?= (int) $missing ?> item(s) have no matching market price yet.</p><?php endif; ?>
  <a class="btn btn-leaf" href="<?= e(url('consumer/calculator.php')) ?>">Add more with calculator</a>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
