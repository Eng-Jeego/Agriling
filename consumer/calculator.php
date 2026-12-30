<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login(['consumer']);
$layout = 'dashboard';
$title = 'Shopping calculator';
$id = (int) $user['id'];

$crops = fetch_all('SELECT id, name FROM commodities ORDER BY name');
$markets = fetch_all("SELECT id, name FROM markets WHERE status = 'active' ORDER BY name");
$lists = fetch_all('SELECT id, name FROM shopping_lists WHERE user_id = ? ORDER BY name', [$id]);

$result = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $commodityId = (int) post('commodity_id');
    $marketId = (int) post('market_id');
    $unit = post('unit');
    $qty = (float) post('quantity');
    $listId = (int) post('list_id');
    $newList = post('new_list');

    if (!$commodityId || !$marketId || !isset(units()[$unit]) || $qty <= 0) {
        $error = 'Select a product, market, unit and a quantity greater than zero.';
    } else {
        $unitPrice = latest_price($commodityId, $marketId, $unit);
        if ($unitPrice === null) {
            $error = 'No market price found for that product, market and unit.';
        } else {
            $line = $unitPrice * $qty;
            $crop = fetch_one('SELECT name FROM commodities WHERE id = ?', [$commodityId]);
            $market = fetch_one('SELECT name FROM markets WHERE id = ?', [$marketId]);
            $result = [
                'product' => $crop['name'] ?? '',
                'market' => $market['name'] ?? '',
                'unit' => $unit,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'line' => $line,
            ];

            if (post('do') === 'add') {
                if ($newList !== '') {
                    $pdo->prepare('INSERT INTO shopping_lists (user_id, name) VALUES (?,?)')->execute([$id, $newList]);
                    $listId = (int) $pdo->lastInsertId();
                }
                if (!$listId) {
                    $error = 'Choose a list or type a new list name.';
                } else {
                    $own = fetch_one('SELECT id FROM shopping_lists WHERE id = ? AND user_id = ?', [$listId, $id]);
                    if (!$own) {
                        $error = 'Invalid shopping list.';
                    } else {
                        $pdo->prepare('INSERT INTO shopping_list_items (list_id, commodity_id, market_id, unit, quantity) VALUES (?,?,?,?,?)')
                            ->execute([$listId, $commodityId, $marketId, $unit, $qty]);
                        log_activity($id, 'Added item to shopping list');
                        flash('success', 'Added to your shopping list. Estimated line cost: ' . money($line));
                        redirect(url('consumer/shopping-list.php?id=' . $listId));
                    }
                }
            }
        }
    }
}

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-6">
    <form method="post" class="panel">
      <h2 class="h5">Estimate a shopping cost</h2>
      <p class="text-muted">Prices are the latest records stored in MySQL.</p>
      <?= csrf_field() ?>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <label class="form-label">Product
        <select class="form-select mb-2" name="commodity_id" required>
          <?php foreach ($crops as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) post('commodity_id') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="form-label">Market
        <select class="form-select mb-2" name="market_id" required>
          <?php foreach ($markets as $m): ?><option value="<?= (int) $m['id'] ?>" <?= (int) post('market_id') === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="form-label">Unit
        <select class="form-select mb-2" name="unit">
          <?php foreach (units() as $k => $v): ?><option value="<?= $k ?>" <?= post('unit') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="form-label">Quantity <input class="form-control mb-3" type="number" min="0.01" step="0.01" name="quantity" value="<?= e(post('quantity') ?: '1') ?>" required></label>
      <button class="btn btn-outline-success mb-3" name="do" value="calc">Calculate</button>
      <hr>
      <label class="form-label">Add to existing list
        <select class="form-select mb-2" name="list_id">
          <option value="0">Choose...</option>
          <?php foreach ($lists as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($l['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="form-label">Or create a new list
        <input class="form-control mb-3" name="new_list" placeholder="Weekly vegetables">
      </label>
      <button class="btn btn-leaf" name="do" value="add">Add to shopping list</button>
    </form>
  </div>
  <div class="col-lg-6">
    <?php if ($result): ?>
      <div class="panel">
        <h2 class="h5">Estimated cost</h2>
        <p><?= e($result['qty']) ?> × <?= e(unit_label($result['unit'])) ?> of <?= e($result['product']) ?> at <?= e($result['market']) ?></p>
        <p>Unit price: <strong><?= e(money($result['unit_price'])) ?></strong></p>
        <p class="price fs-3 mb-0"><?= e(money($result['line'])) ?></p>
      </div>
    <?php else: ?>
      <div class="panel"><p class="mb-0 text-muted">Choose values and press Calculate. If a ½ kg or ¼ kg price is missing, AgriLink converts from the kg price.</p></div>
    <?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
