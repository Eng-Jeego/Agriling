<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$admin = require_login(['admin']);
$layout = 'dashboard';
$title = 'Market prices';
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$crops = fetch_all('SELECT id, name FROM commodities ORDER BY name');
$markets = fetch_all("SELECT id, name FROM markets WHERE status = 'active' ORDER BY name");
$errors = [];
$openModal = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('do') === 'delete') {
        $pdo->prepare('DELETE FROM market_prices WHERE id = ?')->execute([$id]);
        flash('success', 'Price removed.');
        redirect(url('admin/prices.php'));
    }
    $commodityId = (int) post('commodity_id');
    $marketId = (int) post('market_id');
    $unit = post('unit');
    $price = (float) post('price');
    $date = post('recorded_date') ?: date('Y-m-d');
    if (!$commodityId || !$marketId || !isset(units()[$unit]) || $price <= 0) {
        $errors[] = 'Fill product, market, unit and a price greater than zero.';
        $openModal = true;
    } else {
        if ($id) {
            $pdo->prepare('UPDATE market_prices SET commodity_id=?, market_id=?, unit=?, price=?, recorded_date=? WHERE id=?')
                ->execute([$commodityId, $marketId, $unit, $price, $date, $id]);
        } else {
            $sql = 'INSERT INTO market_prices (commodity_id, market_id, unit, price, recorded_date)
                    VALUES (?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE price = VALUES(price)';
            $pdo->prepare($sql)->execute([$commodityId, $marketId, $unit, $price, $date]);
        }
        log_activity((int) $admin['id'], 'Published market price');
        flash('success', 'Price saved.');
        redirect(url('admin/prices.php'));
    }
}

require BASE_PATH . '/includes/header.php';
?>
<div class="page-toolbar align-items-center">
  <p class="text-muted mb-0">Daily market price records across local markets and measurement units.</p>
  <button type="button" class="btn btn-leaf" id="addNewPriceBtn" data-bs-toggle="modal" data-bs-target="#priceModal">
    <i class="bi bi-plus-lg me-1"></i> Add new price
  </button>
</div>

<?php
$rows = fetch_all(
    'SELECT mp.id, mp.commodity_id, mp.market_id, mp.unit AS unit_code, mp.price AS raw_price,
            c.name AS Product, m.name AS Market, mp.unit AS Unit, mp.price AS Price, mp.recorded_date AS Date
     FROM market_prices mp
     JOIN commodities c ON c.id = mp.commodity_id
     JOIN markets m ON m.id = mp.market_id
     ORDER BY mp.recorded_date DESC, mp.id DESC LIMIT 80'
);
foreach ($rows as &$r) {
    $rid = (int) $r['id'];
    $payload = json_encode([
        'id' => $rid,
        'commodity_id' => (int) $r['commodity_id'],
        'market_id' => (int) $r['market_id'],
        'unit' => $r['unit_code'],
        'price' => $r['raw_price'],
        'recorded_date' => $r['Date'],
    ], JSON_HEX_APOS | JSON_HEX_QUOT);
    $r['Unit'] = unit_label($r['Unit']);
    $r['Price'] = money((float) $r['Price']);
    $r['_actions'] = '<button type="button" class="btn btn-sm btn-outline-primary js-edit-price" data-price=\'' . $payload . '\'>Edit</button> '
                   . csrf_delete_btn(url('admin/prices.php'), $rid);
    unset($r['id'], $r['commodity_id'], $r['market_id'], $r['unit_code'], $r['raw_price']);
}
unset($r);
show_table('Price records', $rows);
?>

<div class="modal fade" id="priceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5 mb-0" id="priceModalTitle">Publish daily price</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="priceId" value="0">
        <div class="mb-2">
          <label class="form-label" for="priceCrop">Product</label>
          <select class="form-select" name="commodity_id" id="priceCrop" required>
            <?php foreach ($crops as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label" for="priceMarket">Market</label>
          <select class="form-select" name="market_id" id="priceMarket" required>
            <?php foreach ($markets as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="form-label" for="priceUnit">Unit</label>
            <select class="form-select" name="unit" id="priceUnit">
              <?php foreach (units() as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label" for="priceVal">Price ($)</label>
            <input class="form-control" name="price" id="priceVal" type="number" min="0.01" step="0.01" required>
          </div>
        </div>
        <div>
          <label class="form-label" for="priceDate">Recorded date</label>
          <input class="form-control" type="date" name="recorded_date" id="priceDate" value="<?= e(date('Y-m-d')) ?>" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-leaf">Save price</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('priceModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;
  var modal = new bootstrap.Modal(modalEl);
  var titleEl = document.getElementById('priceModalTitle');
  var addBtn = document.getElementById('addNewPriceBtn');
  if (addBtn) {
    addBtn.addEventListener('click', function () {
      titleEl.textContent = 'Publish daily price';
      document.getElementById('priceId').value = '0';
      document.getElementById('priceVal').value = '';
      document.getElementById('priceDate').value = '<?= e(date('Y-m-d')) ?>';
    });
  }
  document.querySelectorAll('.js-edit-price').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var data = JSON.parse(btn.getAttribute('data-price') || '{}');
      titleEl.textContent = 'Edit daily price';
      document.getElementById('priceId').value = data.id || 0;
      document.getElementById('priceCrop').value = data.commodity_id || '';
      document.getElementById('priceMarket').value = data.market_id || '';
      document.getElementById('priceUnit').value = data.unit || 'KG';
      document.getElementById('priceVal').value = data.price || '';
      document.getElementById('priceDate').value = data.recorded_date || '';
      modal.show();
    });
  });
  <?php if ($openModal): ?>modal.show();<?php endif; ?>
});
</script>
<?php require BASE_PATH . '/includes/footer.php'; ?>
