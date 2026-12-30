<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$admin = require_login(['admin']);
$layout = 'dashboard';
$title = 'Crops';
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$cats = fetch_all('SELECT id, name FROM categories ORDER BY name');
$errors = [];

$edit = $id ? fetch_one('SELECT * FROM commodities WHERE id = ?', [$id]) : null;
$openModal = (bool) $edit;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('do') === 'delete') {
        try {
            $pdo->prepare('DELETE FROM commodities WHERE id = ?')->execute([$id]);
            flash('success', 'Crop deleted.');
        } catch (PDOException $e) {
            flash('error', 'Cannot delete: products or prices still use this crop.');
        }
        redirect(url('admin/commodities.php'));
    }
    $name = post('name');
    $categoryId = (int) post('category_id');
    if (strlen($name) < 2 || !$categoryId) {
        $errors[] = 'Enter a crop name and category.';
        $openModal = true;
    } else {
        if ($id) {
            $pdo->prepare('UPDATE commodities SET name=?, category_id=? WHERE id=?')->execute([$name, $categoryId, $id]);
        } else {
            $pdo->prepare('INSERT INTO commodities (name, category_id) VALUES (?,?)')->execute([$name, $categoryId]);
        }
        log_activity((int) $admin['id'], 'Saved crop ' . $name);
        flash('success', 'Crop saved.');
        redirect(url('admin/commodities.php'));
    }
}

require BASE_PATH . '/includes/header.php';
?>
<div class="page-toolbar align-items-center">
  <p class="text-muted mb-0">Shared crop catalogue used by market prices and price comparisons.</p>
  <button type="button" class="btn btn-leaf" id="addNewCropBtn" data-bs-toggle="modal" data-bs-target="#cropModal">
    <i class="bi bi-plus-lg me-1"></i> Add new crop
  </button>
</div>

<?php
$rows = fetch_all('SELECT c.id, c.category_id, c.name AS Crop, cat.name AS Category FROM commodities c JOIN categories cat ON cat.id = c.category_id ORDER BY c.name');
foreach ($rows as &$r) {
    $rid = (int) $r['id'];
    $payload = json_encode(['id' => $rid, 'name' => $r['Crop'], 'category_id' => (int) $r['category_id']], JSON_HEX_APOS | JSON_HEX_QUOT);
    $r['_actions'] = '<button type="button" class="btn btn-sm btn-outline-primary js-edit-crop" data-crop=\'' . $payload . '\'>Edit</button> '
                   . csrf_delete_btn(url('admin/commodities.php'), $rid);
    unset($r['id'], $r['category_id']);
}
unset($r);
show_table('Crops', $rows);
?>

<div class="modal fade" id="cropModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5 mb-0" id="cropModalTitle"><?= $edit ? 'Edit crop' : 'Add new crop' ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="cropId" value="<?= $edit ? (int) $edit['id'] : ($id ?: 0) ?>">
        <div class="mb-3">
          <label class="form-label" for="cropName">Name</label>
          <input class="form-control" name="name" id="cropName" value="<?= e($edit['name'] ?? '') ?>" required>
        </div>
        <div>
          <label class="form-label" for="cropCat">Category</label>
          <select class="form-select" name="category_id" id="cropCat" required>
            <?php foreach ($cats as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (int) ($edit['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-leaf">Save crop</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('cropModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;
  var modal = new bootstrap.Modal(modalEl);
  var titleEl = document.getElementById('cropModalTitle');
  var addBtn = document.getElementById('addNewCropBtn');
  if (addBtn) {
    addBtn.addEventListener('click', function () {
      titleEl.textContent = 'Add new crop';
      document.getElementById('cropId').value = '0';
      document.getElementById('cropName').value = '';
    });
  }
  document.querySelectorAll('.js-edit-crop').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var data = JSON.parse(btn.getAttribute('data-crop') || '{}');
      titleEl.textContent = 'Edit crop';
      document.getElementById('cropId').value = data.id || 0;
      document.getElementById('cropName').value = data.name || '';
      document.getElementById('cropCat').value = data.category_id || '';
      modal.show();
    });
  });
  <?php if ($openModal): ?>modal.show();<?php endif; ?>
});
</script>
<?php require BASE_PATH . '/includes/footer.php'; ?>
