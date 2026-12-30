<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login(['farmer']);
$layout = 'dashboard';
$farmerId = (int) $user['id'];
$id = (int) ($_GET['id'] ?? 0);
$crops = fetch_all('SELECT id, name FROM commodities ORDER BY name');
$errors = [];
$d = [
    'commodity_id' => '', 'name' => '', 'description' => '', 'quantity' => '',
    'unit' => 'KG', 'price' => '', 'harvest_date' => date('Y-m-d'), 'status' => 'available',
];

if ($id) {
    $existing = fetch_one('SELECT * FROM products WHERE id = ? AND farmer_id = ?', [$id, $farmerId]);
    if (!$existing) {
        flash('error', 'Product not found.');
        redirect(url('farmer/products.php'));
    }
    $d = $existing;
}

$profile = fetch_one('SELECT * FROM farmer_profiles WHERE user_id = ?', [$farmerId]);
if (!$profile) {
    flash('error', 'Complete your farm profile first.');
    redirect(url('farmer/profile.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach (['commodity_id','name','description','quantity','unit','price','harvest_date','status'] as $k) {
        $d[$k] = post($k);
    }
    if (!fetch_one('SELECT id FROM commodities WHERE id = ?', [(int) $d['commodity_id']])) {
        $errors[] = 'Choose a crop.';
    }
    if (strlen($d['name']) < 2) {
        $errors[] = 'Enter a product name.';
    }
    if ((float) $d['quantity'] < 0) {
        $errors[] = 'Quantity cannot be negative.';
    }
    if (!isset(units()[$d['unit']])) {
        $errors[] = 'Choose a unit.';
    }
    if ((float) $d['price'] <= 0) {
        $errors[] = 'Price must be greater than zero.';
    }
    $date = DateTime::createFromFormat('Y-m-d', $d['harvest_date']);
    if (!$date) {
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
        if ($id) {
            $pdo->prepare('UPDATE products SET commodity_id=?, name=?, description=?, quantity=?, unit=?, price=?, harvest_date=?, status=? WHERE id=? AND farmer_id=?')
                ->execute([(int) $d['commodity_id'], $d['name'], $d['description'], $d['quantity'], $d['unit'], $d['price'], $d['harvest_date'], $d['status'], $id, $farmerId]);
            if ($image) {
                $pdo->prepare('UPDATE products SET image=? WHERE id=? AND farmer_id=?')->execute([$image, $id, $farmerId]);
            }
            log_activity($farmerId, 'Updated product ' . $d['name']);
        } else {
            $pdo->prepare('INSERT INTO products (farmer_id,commodity_id,name,description,image,quantity,unit,price,harvest_date,status) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$farmerId, (int) $d['commodity_id'], $d['name'], $d['description'], $image ?: null, $d['quantity'], $d['unit'], $d['price'], $d['harvest_date'], $d['status']]);
            log_activity($farmerId, 'Published product ' . $d['name']);
        }
        flash('success', 'Product saved.');
        redirect(url('farmer/products.php'));
    }
}

$title = $id ? 'Edit product' : 'Add product';
require BASE_PATH . '/includes/header.php';
?>
<form method="post" enctype="multipart/form-data" class="panel" style="max-width:720px">
  <a href="<?= e(url('farmer/products.php')) ?>" class="small">Back to products</a>
  <h1 class="h4 mt-2"><?= e($title) ?></h1>
  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
  <?= csrf_field() ?>
  <label class="form-label">Crop
    <select class="form-select mb-2" name="commodity_id" required>
      <?php foreach ($crops as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= (int) $d['commodity_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="form-label">Product name <input class="form-control mb-2" name="name" value="<?= e($d['name']) ?>" required></label>
  <label class="form-label">Description <textarea class="form-control mb-2" name="description" rows="3"><?= e($d['description']) ?></textarea></label>
  <div class="row g-2">
    <div class="col-md-4"><label class="form-label">Quantity <input class="form-control" type="number" step="0.01" min="0" name="quantity" value="<?= e($d['quantity']) ?>" required></label></div>
    <div class="col-md-4"><label class="form-label">Unit
      <select class="form-select" name="unit"><?php foreach (units() as $k=>$v): ?><option value="<?= $k ?>" <?= $d['unit']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select>
    </label></div>
    <div class="col-md-4"><label class="form-label">Selling price <input class="form-control" type="number" step="0.01" min="0.01" name="price" value="<?= e($d['price']) ?>" required></label></div>
    <div class="col-md-6"><label class="form-label">Harvest date <input class="form-control" type="date" name="harvest_date" value="<?= e($d['harvest_date']) ?>" required></label></div>
    <div class="col-md-6"><label class="form-label">Availability
      <select class="form-select" name="status">
        <?php foreach (['available'=>'Available','upcoming'=>'Upcoming','sold_out'=>'Sold out'] as $k=>$v): ?>
          <option value="<?= $k ?>" <?= $d['status']===$k?'selected':'' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
    </label></div>
  </div>
  <label class="form-label mt-2">Product image <input type="file" class="form-control mb-3" name="image" accept="image/jpeg,image/png"></label>
  <button class="btn btn-leaf">Save product</button>
</form>
<?php require BASE_PATH . '/includes/footer.php'; ?>
