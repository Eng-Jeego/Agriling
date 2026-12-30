<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$admin = require_login(['admin']);
$layout = 'dashboard';
$title = 'Markets';
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$errors = [];

$edit = $id ? fetch_one('SELECT * FROM markets WHERE id = ?', [$id]) : null;
$openModal = (bool) $edit;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('do') === 'delete') {
        try {
            $pdo->prepare('DELETE FROM markets WHERE id = ?')->execute([$id]);
            flash('success', 'Market deleted.');
        } catch (PDOException $e) {
            flash('error', 'Cannot delete: prices still use this market.');
        }
        redirect(url('admin/markets.php'));
    }
    $name = post('name');
    $location = post('location');
    $status = post('status');
    if (strlen($name) < 2 || strlen($location) < 2 || !in_array($status, ['active', 'inactive'], true)) {
        $errors[] = 'Enter name, location and status.';
        $openModal = true;
    } else {
        if ($id) {
            $pdo->prepare('UPDATE markets SET name=?, location=?, status=? WHERE id=?')->execute([$name, $location, $status, $id]);
        } else {
            $pdo->prepare('INSERT INTO markets (name, location, status) VALUES (?,?,?)')->execute([$name, $location, $status]);
        }
        log_activity((int) $admin['id'], 'Saved market ' . $name);
        flash('success', 'Market saved.');
        redirect(url('admin/markets.php'));
    }
}

require BASE_PATH . '/includes/header.php';
?>
<div class="page-toolbar align-items-center">
  <p class="text-muted mb-0">Manage local agricultural markets tracked in daily prices.</p>
  <button type="button" class="btn btn-leaf" id="addNewMarketBtn" data-bs-toggle="modal" data-bs-target="#marketModal">
    <i class="bi bi-plus-lg me-1"></i> Add new market
  </button>
</div>

<?php
$rows = fetch_all('SELECT id, name AS Market, location AS Location, status AS Status FROM markets ORDER BY name');
foreach ($rows as &$r) {
    $rid = (int) $r['id'];
    $payload = json_encode(['id' => $rid, 'name' => $r['Market'], 'location' => $r['Location'], 'status' => $r['Status']], JSON_HEX_APOS | JSON_HEX_QUOT);
    $r['_actions'] = '<button type="button" class="btn btn-sm btn-outline-primary js-edit-market" data-market=\'' . $payload . '\'>Edit</button> '
                   . csrf_delete_btn(url('admin/markets.php'), $rid);
    unset($r['id']);
}
unset($r);
show_table('Markets', $rows);
?>

<div class="modal fade" id="marketModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5 mb-0" id="marketModalTitle"><?= $edit ? 'Edit market' : 'Add new market' ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="marketId" value="<?= $edit ? (int) $edit['id'] : ($id ?: 0) ?>">
        <div class="mb-3">
          <label class="form-label" for="marketName">Name</label>
          <input class="form-control" name="name" id="marketName" value="<?= e($edit['name'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="marketLoc">Location</label>
          <input class="form-control" name="location" id="marketLoc" value="<?= e($edit['location'] ?? '') ?>" required>
        </div>
        <div>
          <label class="form-label" for="marketStatus">Status</label>
          <select class="form-select" name="status" id="marketStatus">
            <option value="active" <?= ($edit['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($edit['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-leaf">Save market</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('marketModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;
  var modal = new bootstrap.Modal(modalEl);
  var titleEl = document.getElementById('marketModalTitle');
  var addBtn = document.getElementById('addNewMarketBtn');
  if (addBtn) {
    addBtn.addEventListener('click', function () {
      titleEl.textContent = 'Add new market';
      document.getElementById('marketId').value = '0';
      document.getElementById('marketName').value = '';
      document.getElementById('marketLoc').value = '';
      document.getElementById('marketStatus').value = 'active';
    });
  }
  document.querySelectorAll('.js-edit-market').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var data = JSON.parse(btn.getAttribute('data-market') || '{}');
      titleEl.textContent = 'Edit market';
      document.getElementById('marketId').value = data.id || 0;
      document.getElementById('marketName').value = data.name || '';
      document.getElementById('marketLoc').value = data.location || '';
      document.getElementById('marketStatus').value = data.status || 'active';
      modal.show();
    });
  });
  <?php if ($openModal): ?>modal.show();<?php endif; ?>
});
</script>
<?php require BASE_PATH . '/includes/footer.php'; ?>
