<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$admin = require_login(['admin']);
$layout = 'dashboard';
$title = 'Products';
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

try {
    $pdo->query('SELECT quantity FROM product_units LIMIT 1');
} catch (Throwable $e) {
    try {
        $pdo->query('SELECT 1 FROM product_units LIMIT 1');
        $pdo->exec('ALTER TABLE product_units ADD COLUMN quantity DECIMAL(10,2) NOT NULL DEFAULT 1 AFTER unit');
    } catch (Throwable $e2) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS product_units (
              id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              product_id INT UNSIGNED NOT NULL,
              unit VARCHAR(30) NOT NULL,
              quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
              price DECIMAL(10,2) NOT NULL,
              UNIQUE KEY uniq_prod_unit (product_id, unit),
              FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");
    }
}

$farmers = fetch_all(
    "SELECT u.id, u.username, u.first_name, u.last_name, f.farm_name
     FROM users u
     LEFT JOIN farmer_profiles f ON f.user_id = u.id
     WHERE u.user_type = 'farmer' AND u.status = 'active'
     ORDER BY u.first_name, u.last_name"
);
$crops = fetch_all('SELECT id, name, category_id FROM commodities ORDER BY name');
$categories = fetch_all('SELECT id, name FROM categories ORDER BY name');
$unitRows = unit_rows(true);
$unitOptions = [];
foreach ($unitRows as $uCode => $uRow) {
    $unitOptions[$uCode] = $uRow['label'];
}

$errors = [];
$d = [
    'farmer_id' => $farmers[0]['id'] ?? '',
    'category_id' => $categories[0]['id'] ?? '',
    'commodity_id' => $crops[0]['id'] ?? '',
    'name' => '',
    'description' => '',
    'quantity' => '',
    'unit' => 'KG',
    'price' => '',
    'harvest_date' => date('Y-m-d'),
    'status' => 'available',
];
$extraUnits = [];

$edit = $id ? fetch_one('SELECT p.*, c.category_id FROM products p JOIN commodities c ON c.id = p.commodity_id WHERE p.id = ?', [$id]) : null;
if ($id && !$edit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash('error', 'Product not found.');
    redirect(url('admin/products.php'));
}
if ($edit) {
    $d = $edit;
    $existingExtras = fetch_all('SELECT unit, quantity, price FROM product_units WHERE product_id = ? AND unit <> ? ORDER BY id ASC', [$id, $edit['unit']]);
    foreach ($existingExtras as $ex) {
        $extraUnits[] = ['unit' => $ex['unit'], 'quantity' => $ex['quantity'], 'price' => $ex['price']];
    }
}

$openModal = (bool) $edit;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('do') === 'delete') {
        try {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            log_activity((int) $admin['id'], "Deleted product #$id");
            flash('success', 'Product deleted.');
        } catch (PDOException $e) {
            flash('error', 'Cannot delete: orders or requests still use this product.');
        }
        redirect(url('admin/products.php'));
    }

    foreach (['farmer_id', 'category_id', 'name', 'description', 'quantity', 'unit', 'price', 'harvest_date', 'status'] as $k) {
        $d[$k] = post($k);
    }

    $rawExtraUnits = $_POST['extra_unit'] ?? [];
    $rawExtraQtys = $_POST['extra_qty'] ?? [];
    $rawExtraPrices = $_POST['extra_price'] ?? [];
    $extraUnits = [];
    if (is_array($rawExtraUnits) && is_array($rawExtraPrices)) {
        foreach ($rawExtraUnits as $idx => $eu) {
            $eu = trim((string) $eu);
            $eq = (float) ($rawExtraQtys[$idx] ?? 1);
            $ep = (float) ($rawExtraPrices[$idx] ?? 0);
            if ($eu !== '' && $eq >= 0 && $ep > 0 && isset($unitOptions[$eu]) && $eu !== $d['unit']) {
                $extraUnits[$eu] = ['unit' => $eu, 'quantity' => $eq, 'price' => $ep];
            }
        }
        $extraUnits = array_values($extraUnits);
    }

    if (!fetch_one("SELECT id FROM users WHERE id = ? AND user_type = 'farmer'", [(int) $d['farmer_id']])) {
        $errors[] = 'Choose a valid farmer.';
    }
    if (!fetch_one('SELECT id FROM categories WHERE id = ?', [(int) $d['category_id']])) {
        $errors[] = 'Choose a valid category.';
    }
    if (strlen($d['name']) < 2) {
        $errors[] = 'Enter a product name.';
    }
    if ((float) $d['quantity'] < 0) {
        $errors[] = 'Quantity cannot be negative.';
    }
    if (!isset($unitOptions[$d['unit']])) {
        $errors[] = 'Choose a valid unit.';
    }
    if ((float) $d['price'] <= 0) {
        $errors[] = 'Price must be greater than zero.';
    }
    if (!DateTime::createFromFormat('Y-m-d', $d['harvest_date'])) {
        $errors[] = 'Enter a valid harvest date.';
    }
    if (!in_array($d['status'], ['available', 'upcoming', 'sold_out'], true)) {
        $errors[] = 'Choose a status.';
    }
    [$image, $imgErr] = save_image($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'products', false);
    if ($imgErr) {
        $errors[] = $imgErr;
    }

    if (!$errors) {
        $categoryId = (int) $d['category_id'];
        $matchedCrop = fetch_one("SELECT id FROM commodities WHERE category_id = ? AND LOWER(?) LIKE CONCAT('%', LOWER(name), '%') LIMIT 1", [$categoryId, $d['name']]);
        if (!$matchedCrop) {
            $matchedCrop = fetch_one('SELECT id FROM commodities WHERE category_id = ? ORDER BY id ASC LIMIT 1', [$categoryId]);
        }
        if ($matchedCrop) {
            $commodityId = (int) $matchedCrop['id'];
        } else {
            $pdo->prepare('INSERT INTO commodities (category_id, name) VALUES (?,?)')->execute([$categoryId, $d['name']]);
            $commodityId = (int) $pdo->lastInsertId();
        }

        if ($id && $edit) {
            $pdo->prepare('UPDATE products SET farmer_id=?, commodity_id=?, name=?, description=?, quantity=?, unit=?, price=?, harvest_date=?, status=? WHERE id=?')
                ->execute([(int) $d['farmer_id'], $commodityId, $d['name'], $d['description'], $d['quantity'], $d['unit'], $d['price'], $d['harvest_date'], $d['status'], $id]);
            if ($image) {
                $pdo->prepare('UPDATE products SET image=? WHERE id=?')->execute([$image, $id]);
            }
            $savedProductId = $id;
            log_activity((int) $admin['id'], 'Updated product ' . $d['name']);
        } else {
            $pdo->prepare('INSERT INTO products (farmer_id,commodity_id,name,description,image,quantity,unit,price,harvest_date,status) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([(int) $d['farmer_id'], $commodityId, $d['name'], $d['description'], $image ?: null, $d['quantity'], $d['unit'], $d['price'], $d['harvest_date'], $d['status']]);
            $savedProductId = (int) $pdo->lastInsertId();
            log_activity((int) $admin['id'], 'Added product ' . $d['name']);
        }

        $pdo->prepare('DELETE FROM product_units WHERE product_id = ?')->execute([$savedProductId]);
        $insUnit = $pdo->prepare('INSERT INTO product_units (product_id, unit, quantity, price) VALUES (?,?,?,?)');
        $insUnit->execute([$savedProductId, $d['unit'], (float) $d['quantity'], (float) $d['price']]);
        foreach ($extraUnits as $ex) {
            $insUnit->execute([$savedProductId, $ex['unit'], (float) $ex['quantity'], (float) $ex['price']]);
        }

        flash('success', 'Product saved.');
        redirect(url('admin/products.php'));
    }
    $openModal = true;
}

require BASE_PATH . '/includes/header.php';
?>
<div class="page-toolbar align-items-center">
  <p class="text-muted mb-0">Manage all produce listings, multiple unit prices, stock, and availability from one place.</p>
  <button type="button" class="btn btn-leaf" id="addNewProductBtn" data-bs-toggle="modal" data-bs-target="#productModal">
    <i class="bi bi-plus-lg me-1"></i> Add new product
  </button>
</div>

<?php
$rows = fetch_all(
    "SELECT p.id, p.farmer_id, c.category_id, p.description, p.harvest_date, p.name AS Product,
            cat.name AS Category, u.username AS Farmer, p.quantity AS Qty, p.unit AS Unit, p.price AS Price, p.status AS Status
     FROM products p
     JOIN users u ON u.id = p.farmer_id
     JOIN commodities c ON c.id = p.commodity_id
     JOIN categories cat ON cat.id = c.category_id
     ORDER BY p.id DESC"
);
$allProdUnits = [];
foreach (fetch_all('SELECT product_id, unit, quantity, price FROM product_units ORDER BY id ASC') as $pu) {
    $allProdUnits[(int) $pu['product_id']][] = ['unit' => $pu['unit'], 'quantity' => $pu['quantity'], 'price' => $pu['price']];
}

foreach ($rows as &$r) {
    $rid = (int) $r['id'];
    $extrasForRow = array_values(array_filter($allProdUnits[$rid] ?? [], fn($x) => $x['unit'] !== $r['Unit']));
    $payload = json_encode([
        'id' => $rid,
        'farmer_id' => (int) $r['farmer_id'],
        'category_id' => (int) $r['category_id'],
        'name' => $r['Product'],
        'description' => $r['description'] ?? '',
        'quantity' => $r['Qty'],
        'unit' => $r['Unit'],
        'price' => $r['Price'],
        'harvest_date' => $r['harvest_date'],
        'status' => $r['Status'],
        'extras' => $extrasForRow,
    ], JSON_HEX_APOS | JSON_HEX_QUOT);

    $priceHtml = e(money((float) $r['Price'])) . ' / ' . e(unit_label($r['Unit']));
    if ($extrasForRow) {
        $parts = array_map(fn($x) => e((string) $x['quantity']) . ' ' . e(unit_label($x['unit'])) . ' @ ' . e(money((float) $x['price'])), $extrasForRow);
        $priceHtml .= '<div class="small text-muted">' . implode(' · ', $parts) . '</div>';
    }

    $r['Unit'] = unit_label($r['Unit']);
    $r['Price'] = $priceHtml;
    $r['_raw_html'] = true;
    $r['_actions'] = '<button type="button" class="btn btn-sm btn-outline-primary js-edit-product" data-product=\'' . $payload . '\'>Edit</button> '
                   . '<a class="btn btn-sm btn-outline-success" href="' . e(url('product.php?id=' . $rid)) . '">View</a> '
                   . csrf_delete_btn(url('admin/products.php'), $rid);
    unset($r['id'], $r['farmer_id'], $r['category_id'], $r['description'], $r['harvest_date']);
}
unset($r);

// Render table (allowing HTML in Price column)
?>
<div class="panel">
  <h2 class="h5 mb-3">All harvest products</h2>
  <?php if (!$rows): ?>
    <p class="text-muted mb-0">No records yet.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>Product</th>
            <th>Category</th>
            <th>Farmer</th>
            <th>Qty</th>
            <th>Unit</th>
            <th>Price</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td><?= e($row['Product']) ?></td>
              <td><?= e($row['Category']) ?></td>
              <td><?= e($row['Farmer']) ?></td>
              <td><?= e($row['Qty']) ?></td>
              <td><?= e($row['Unit']) ?></td>
              <td><?= $row['Price'] ?></td>
              <td><?= e($row['Status']) ?></td>
              <td class="text-end text-nowrap"><?= $row['_actions'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="post" enctype="multipart/form-data" class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5 mb-0" id="productModalTitle"><?= $edit ? 'Edit product' : 'Add new product' ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="prodId" value="<?= $edit ? (int) $edit['id'] : ($id ?: 0) ?>">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="prodFarmer">Farmer</label>
            <select class="form-select" name="farmer_id" id="prodFarmer" required>
              <?php foreach ($farmers as $f): ?>
                <?php $fLabel = trim($f['first_name'] . ' ' . $f['last_name']) . ($f['farm_name'] ? ' — ' . $f['farm_name'] : ' (@' . $f['username'] . ')'); ?>
                <option value="<?= (int) $f['id'] ?>" <?= (int) $d['farmer_id'] === (int) $f['id'] ? 'selected' : '' ?>><?= e($fLabel) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="prodCategory">Category</label>
            <select class="form-select" name="category_id" id="prodCategory" required>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (int) $d['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" for="prodName">Product name</label>
            <input class="form-control" name="name" id="prodName" value="<?= e($d['name']) ?>" placeholder="e.g. Fresh Tomatoes" required>
          </div>
          <div class="col-12">
            <label class="form-label" for="prodDesc">Description</label>
            <textarea class="form-control" name="description" id="prodDesc" rows="2" placeholder="Optional details..."><?= e($d['description']) ?></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="prodQty">Quantity</label>
            <input class="form-control" type="number" step="0.01" min="0" name="quantity" id="prodQty" value="<?= e($d['quantity']) ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="prodUnit">Main Unit</label>
            <select class="form-select" name="unit" id="prodUnit">
              <?php foreach ($unitRows as $k => $uRow): ?>
                <option value="<?= e($k) ?>" data-factor="<?= e((string) ($uRow['kg_factor'] ?? '')) ?>" <?= $d['unit'] === $k ? 'selected' : '' ?>><?= e($uRow['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="prodPrice">Main Price ($)</label>
            <input class="form-control" type="number" step="0.01" min="0.01" name="price" id="prodPrice" value="<?= e($d['price']) ?>" required>
          </div>

          <div class="col-12">
            <div class="border rounded-3 p-3 bg-light">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-semibold small">Additional units (Unit, Quantity &amp; Price)</span>
                <button type="button" class="btn btn-sm btn-outline-success" id="addExtraUnitBtn">
                  <i class="bi bi-plus-lg"></i> Add unit
                </button>
              </div>
              <div id="extraUnitsContainer" class="d-flex flex-column gap-2">
                <?php foreach ($extraUnits as $ex): ?>
                  <div class="row g-2 align-items-end extra-unit-row">
                    <div class="col-md-4 col-4">
                      <label class="form-label small mb-1">Quantity</label>
                      <input class="form-control" type="number" step="0.01" min="0" name="extra_qty[]" value="<?= e($ex['quantity'] ?? '1') ?>" required>
                    </div>
                    <div class="col-md-4 col-4">
                      <label class="form-label small mb-1">Unit</label>
                      <select class="form-select" name="extra_unit[]">
                        <?php foreach ($unitRows as $k => $uRow): ?>
                          <option value="<?= e($k) ?>" data-factor="<?= e((string) ($uRow['kg_factor'] ?? '')) ?>" <?= $ex['unit'] === $k ? 'selected' : '' ?>><?= e($uRow['label']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-3 col-3">
                      <label class="form-label small mb-1">Price ($)</label>
                      <input class="form-control" type="number" step="0.01" min="0.01" name="extra_price[]" value="<?= e($ex['price']) ?>" required>
                    </div>
                    <div class="col-md-1 col-1 text-end">
                      <button type="button" class="btn btn-outline-danger remove-extra-unit w-100" title="Remove">&times;</button>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <div class="col-md-6">
            <label class="form-label" for="prodDate">Harvest date</label>
            <input class="form-control" type="date" name="harvest_date" id="prodDate" value="<?= e($d['harvest_date']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="prodStatus">Status</label>
            <select class="form-select" name="status" id="prodStatus">
              <?php foreach (['available' => 'Available', 'upcoming' => 'Upcoming', 'sold_out' => 'Sold out'] as $k => $v): ?>
                <option value="<?= $k ?>" <?= $d['status'] === $k ? 'selected' : '' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" for="prodImage">Product image</label>
            <input type="file" class="form-control" name="image" id="prodImage" accept="image/jpeg,image/png">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-leaf">Save product</button>
      </div>
    </form>
  </div>
</div>

<template id="extraUnitRowTpl">
  <div class="row g-2 align-items-end extra-unit-row">
    <div class="col-md-4 col-4">
      <label class="form-label small mb-1">Quantity</label>
      <input class="form-control" type="number" step="0.01" min="0" name="extra_qty[]" required>
    </div>
    <div class="col-md-4 col-4">
      <label class="form-label small mb-1">Unit</label>
      <select class="form-select" name="extra_unit[]">
        <?php foreach ($unitRows as $k => $uRow): ?>
          <option value="<?= e($k) ?>" data-factor="<?= e((string) ($uRow['kg_factor'] ?? '')) ?>"><?= e($uRow['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 col-3">
      <label class="form-label small mb-1">Price ($)</label>
      <input class="form-control" type="number" step="0.01" min="0.01" name="extra_price[]" required>
    </div>
    <div class="col-md-1 col-1 text-end">
      <button type="button" class="btn btn-outline-danger remove-extra-unit w-100" title="Remove">&times;</button>
    </div>
  </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('productModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;
  var modal = new bootstrap.Modal(modalEl);
  var titleEl = document.getElementById('productModalTitle');
  var extraContainer = document.getElementById('extraUnitsContainer');
  var extraTpl = document.getElementById('extraUnitRowTpl');

  function setVal(id, val) {
    var el = document.getElementById(id);
    if (el) el.value = val;
  }

  function autoFillRow(row) {
    var mainUnitEl = document.getElementById('prodUnit');
    var mainQtyEl = document.getElementById('prodQty');
    var mainPriceEl = document.getElementById('prodPrice');
    if (!mainUnitEl || !mainQtyEl || !mainPriceEl) return;

    var mainOpt = mainUnitEl.options[mainUnitEl.selectedIndex];
    var mainFactor = parseFloat(mainOpt ? mainOpt.getAttribute('data-factor') : '');
    var mainQty = parseFloat(mainQtyEl.value);
    var mainPrice = parseFloat(mainPriceEl.value);

    var sel = row.querySelector('select[name="extra_unit[]"]');
    var qtyInp = row.querySelector('input[name="extra_qty[]"]');
    var priceInp = row.querySelector('input[name="extra_price[]"]');
    if (!sel || !qtyInp || !priceInp) return;

    var exOpt = sel.options[sel.selectedIndex];
    var exFactor = parseFloat(exOpt ? exOpt.getAttribute('data-factor') : '');
    if (!isNaN(mainFactor) && mainFactor > 0 && !isNaN(exFactor) && exFactor > 0) {
      var ratio = exFactor / mainFactor;
      if (!isNaN(mainQty) && mainQty > 0) {
        qtyInp.value = (mainQty / ratio).toFixed(2).replace(/\.00$/, '');
      }
      if (!isNaN(mainPrice) && mainPrice > 0) {
        priceInp.value = (mainPrice * ratio).toFixed(2);
      }
    }
  }

  function addExtraRow(unitVal, qtyVal, priceVal, shouldAutoFill) {
    if (!extraTpl || !extraContainer) return;
    var clone = extraTpl.content.cloneNode(true);
    var row = clone.querySelector('.extra-unit-row');
    var sel = clone.querySelector('select');
    var qtyInp = clone.querySelector('input[name="extra_qty[]"]');
    var priceInp = clone.querySelector('input[name="extra_price[]"]');
    if (unitVal && sel) sel.value = unitVal;
    if (qtyVal !== undefined && qtyVal !== '' && qtyInp) qtyInp.value = qtyVal;
    if (priceVal !== undefined && priceVal !== '' && priceInp) priceInp.value = priceVal;
    extraContainer.appendChild(clone);
    if (shouldAutoFill && row) {
      autoFillRow(extraContainer.lastElementChild);
    }
  }

  if (extraContainer) {
    extraContainer.addEventListener('click', function (e) {
      var btn = e.target.closest('.remove-extra-unit');
      if (btn) btn.closest('.extra-unit-row').remove();
    });
    extraContainer.addEventListener('change', function (e) {
      if (e.target && e.target.name === 'extra_unit[]') {
        autoFillRow(e.target.closest('.extra-unit-row'));
      }
    });
  }

  var addExtraBtn = document.getElementById('addExtraUnitBtn');
  if (addExtraBtn) {
    addExtraBtn.addEventListener('click', function () {
      addExtraRow('HALF_KG', '', '', true);
    });
  }

  var addBtn = document.getElementById('addNewProductBtn');
  if (addBtn) {
    addBtn.addEventListener('click', function () {
      titleEl.textContent = 'Add new product';
      setVal('prodId', '0');
      setVal('prodName', '');
      setVal('prodDesc', '');
      setVal('prodQty', '');
      setVal('prodUnit', 'KG');
      setVal('prodPrice', '');
      setVal('prodDate', '<?= e(date('Y-m-d')) ?>');
      setVal('prodStatus', 'available');
      setVal('prodImage', '');
      if (extraContainer) extraContainer.innerHTML = '';
    });
  }

  document.querySelectorAll('.js-edit-product').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var data = JSON.parse(btn.getAttribute('data-product') || '{}');
      titleEl.textContent = 'Edit product';
      setVal('prodId', data.id || 0);
      setVal('prodFarmer', data.farmer_id || '');
      setVal('prodCategory', data.category_id || '');
      setVal('prodName', data.name || '');
      setVal('prodDesc', data.description || '');
      setVal('prodQty', data.quantity || '');
      setVal('prodUnit', data.unit || 'KG');
      setVal('prodPrice', data.price || '');
      setVal('prodDate', data.harvest_date || '');
      setVal('prodStatus', data.status || 'available');
      setVal('prodImage', '');
      if (extraContainer) {
        extraContainer.innerHTML = '';
        (data.extras || []).forEach(function (ex) {
          addExtraRow(ex.unit, ex.quantity !== undefined ? ex.quantity : '', ex.price);
        });
      }
      modal.show();
    });
  });

  <?php if ($openModal): ?>
  modal.show();
  <?php endif; ?>
});
</script>
<?php require BASE_PATH . '/includes/footer.php'; ?>
