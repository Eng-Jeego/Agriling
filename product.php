<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/queries.php';

$id = (int) ($_GET['id'] ?? 0);
$product = getProductById($id);
if (!$product) {
    http_response_code(404);
    $title = 'Not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container py-5"><p>Product not found.</p></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$viewer = null;
if (!empty($_SESSION['user_id'])) {
    $viewer = fetch_one('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']]);
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $viewer && in_array($viewer['user_type'], ['wholesaler', 'retailer'], true)) {
    check_csrf();
    $qty = (float) post('quantity');
    $notes = post('notes');
    if ($qty <= 0) {
        $errors[] = 'Enter a quantity greater than zero.';
    } elseif ($qty > (float) $product['quantity']) {
        $errors[] = 'Requested quantity is more than the available harvest.';
    } elseif ($product['status'] !== 'available') {
        $errors[] = 'This harvest is not available yet.';
    } else {
        $pdo->prepare('INSERT INTO buyer_requests (buyer_id, product_id, quantity, notes) VALUES (?,?,?,?)')
            ->execute([(int) $viewer['id'], $id, $qty, $notes]);
        log_activity((int) $viewer['id'], 'Requested ' . $product['name']);
        flash('success', 'Purchase request sent to the farmer.');
        redirect(url('buyer/requests.php'));
    }
}

$title = $product['name'];
require __DIR__ . '/includes/header.php';
$imgUrl = product_image_url($product);
?>
<div class="container py-4">
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= e(url('products.php')) ?>">Products</a></li>
      <li class="breadcrumb-item active" aria-current="page"><?= e($product['name']) ?></li>
    </ol>
  </nav>
  <div class="row g-4 align-items-start">
    <div class="col-lg-6">
      <div class="product-card product-detail-card">
        <div class="product-media product-detail-media">
          <?php if ($imgUrl): ?>
            <img src="<?= e($imgUrl) ?>" alt="<?= e($product['name']) ?>">
          <?php else: ?>
            <div class="product-fallback"><i class="bi bi-flower2"></i></div>
          <?php endif; ?>
          <span class="badge-status <?= e($product['status']) ?>"><?= e(str_replace('_', ' ', $product['status'])) ?></span>
          <span class="badge-crop"><?= e($product['category']) ?> · <?= e($product['crop']) ?></span>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="panel p-4">
        <p class="eyebrow mb-1"><?= e($product['category']) ?> · <?= e($product['crop']) ?></p>
        <h1 class="h2 mb-2"><?= e($product['name']) ?></h1>
        <p class="price fs-3 mb-3"><?= e(money((float) $product['price'])) ?> <small class="fs-6 text-muted fw-normal">/ <?= e(unit_label($product['unit'])) ?></small></p>
        <p class="text-muted mb-4"><?= e($product['description'] ?: 'Freshly harvested agricultural produce listed directly by the farmer.') ?></p>
        <div class="row g-2 mb-4">
          <div class="col-6">
            <div class="detail-chip">
              <span><i class="bi bi-box-seam text-success"></i> Available stock</span>
              <strong><?= e($product['quantity']) ?> <?= e(unit_label($product['unit'])) ?></strong>
            </div>
          </div>
          <div class="col-6">
            <div class="detail-chip">
              <span><i class="bi bi-calendar3 text-success"></i> Harvest date</span>
              <strong><?= e($product['harvest_date']) ?></strong>
            </div>
          </div>
          <div class="col-6">
            <div class="detail-chip">
              <span><i class="bi bi-person-badge text-success"></i> Farmer</span>
              <strong><?= e($product['first_name'] . ' ' . $product['last_name']) ?></strong>
            </div>
          </div>
          <div class="col-6">
            <div class="detail-chip">
              <span><i class="bi bi-geo-alt text-success"></i> Farm &amp; Location</span>
              <strong><?= e($product['farm_name'] ?? 'Farm') ?><?= !empty($product['farm_location']) ? ' · ' . e($product['farm_location']) : '' ?></strong>
            </div>
          </div>
        </div>

        <?php
        $calcUnits = product_unit_prices((int) $product['id'], $product['unit'], (float) $product['price'], true);
        ?>
        <?php if ($calcUnits): ?>
        <div class="border rounded-3 p-3 mb-4 bg-light" id="unit-price-calc">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h6 mb-0"><i class="bi bi-calculator text-success me-1"></i> Calculate price by unit</h2>
            <span class="small text-muted">Base: <?= e(money((float) $product['price'])) ?> / <?= e(unit_label($product['unit'])) ?></span>
          </div>
          <div class="row g-2 align-items-end">
            <div class="col-sm-5">
              <label class="form-label small mb-1" for="calc-unit">Unit</label>
              <select class="form-select form-select-sm" id="calc-unit">
                <?php foreach ($calcUnits as $cu): ?>
                  <option value="<?= e($cu['code']) ?>"
                          data-price="<?= e((string) $cu['price']) ?>"
                          data-label="<?= e($cu['label']) ?>"
                          data-factor="<?= e((string) ($cu['factor'] ?? '')) ?>"
                          <?= $cu['code'] === $product['unit'] ? 'selected' : '' ?>>
                    <?= e($cu['label']) ?> (<?= e(money($cu['price'])) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-3">
              <label class="form-label small mb-1" for="calc-qty">Quantity</label>
              <input class="form-control form-control-sm" id="calc-qty" type="number" min="0.01" step="0.01" value="1">
            </div>
            <div class="col-sm-4 text-sm-end">
              <div class="small text-muted" id="calc-summary">1 × <?= e(unit_label($product['unit'])) ?></div>
              <div class="fs-5 fw-bold text-success" id="calc-total"><?= e(money((float) $product['price'])) ?></div>
            </div>
          </div>
        </div>
        <script>
        (function () {
          var unitEl = document.getElementById('calc-unit');
          var qtyEl = document.getElementById('calc-qty');
          var sumEl = document.getElementById('calc-summary');
          var totEl = document.getElementById('calc-total');
          if (!unitEl || !qtyEl) return;
          function updateCalc() {
            var opt = unitEl.options[unitEl.selectedIndex];
            var unitPrice = parseFloat(opt.getAttribute('data-price')) || 0;
            var label = opt.getAttribute('data-label') || '';
            var factor = parseFloat(opt.getAttribute('data-factor'));
            var qty = Math.max(0, parseFloat(qtyEl.value) || 0);
            var total = qty * unitPrice;
            var text = qty + ' × ' + label;
            if (!isNaN(factor) && factor > 0) {
              text += ' (' + (qty * factor).toFixed(2).replace(/\.00$/, '') + ' kg)';
            }
            sumEl.textContent = text;
            totEl.textContent = '$' + total.toFixed(2);
          }
          unitEl.addEventListener('change', updateCalc);
          qtyEl.addEventListener('input', updateCalc);
          updateCalc();
        })();
        </script>
        <?php endif; ?>

        <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

        <?php if ($viewer && in_array($viewer['user_type'], ['wholesaler', 'retailer'], true) && $product['status'] === 'available'): ?>
          <form method="post" class="border-top pt-3 mt-2">
            <h2 class="h5 mb-3">Send purchase request</h2>
            <?= csrf_field() ?>
            <label class="form-label d-block">Quantity (<?= e(unit_label($product['unit'])) ?>)
              <input class="form-control mb-2" name="quantity" type="number" min="0.01" step="0.01" max="<?= e($product['quantity']) ?>" required>
            </label>
            <label class="form-label d-block">Notes
              <textarea class="form-control mb-3" name="notes" rows="3" maxlength="500" placeholder="Delivery place, timing..."></textarea>
            </label>
            <button class="btn btn-leaf">Submit request</button>
          </form>
        <?php elseif (!$viewer): ?>
          <a class="btn btn-leaf" href="<?= e(url('auth/login.php')) ?>"><i class="bi bi-box-arrow-in-right me-1"></i> Log in to request this harvest</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
