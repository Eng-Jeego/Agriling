<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$admin = require_login(['admin']);
$layout = 'dashboard';
$title = 'Categories';
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$name = post('name');
$description = post('description');
$errors = [];

$edit = $id ? fetch_one('SELECT * FROM categories WHERE id = ?', [$id]) : null;
$openModal = (bool) $edit;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('do') === 'delete') {
        try {
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            flash('success', 'Category deleted.');
        } catch (PDOException $e) {
            flash('error', 'Cannot delete: crops still use this category.');
        }
        redirect(url('admin/categories.php'));
    }
    if (strlen($name) < 2 || strlen($name) > 60) {
        $errors[] = 'Name must be 2–60 characters.';
        $openModal = true;
    } else {
        if ($id) {
            $pdo->prepare('UPDATE categories SET name=?, description=? WHERE id=?')->execute([$name, $description, $id]);
            log_activity((int) $admin['id'], "Updated category #$id");
        } else {
            $pdo->prepare('INSERT INTO categories (name, description) VALUES (?,?)')->execute([$name, $description]);
            log_activity((int) $admin['id'], 'Added category ' . $name);
        }
        flash('success', 'Category saved.');
        redirect(url('admin/categories.php'));
    }
}

require BASE_PATH . '/includes/header.php';
?>
<div class="page-toolbar align-items-center">
  <p class="text-muted mb-0">Organize produce into clear categories shown on the marketplace.</p>
  <button type="button" class="btn btn-leaf" id="addNewCatBtn" data-bs-toggle="modal" data-bs-target="#catModal">
    <i class="bi bi-plus-lg me-1"></i> Add new category
  </button>
</div>

<?php
$rows = fetch_all('SELECT id, name AS Name, description AS Description FROM categories ORDER BY name');
foreach ($rows as &$r) {
    $rid = (int) $r['id'];
    $payload = json_encode(['id' => $rid, 'name' => $r['Name'], 'description' => $r['Description'] ?? ''], JSON_HEX_APOS | JSON_HEX_QUOT);
    $r['_actions'] = '<button type="button" class="btn btn-sm btn-outline-primary js-edit-cat" data-cat=\'' . $payload . '\'>Edit</button> '
                   . csrf_delete_btn(url('admin/categories.php'), $rid);
    unset($r['id']);
}
unset($r);
show_table('Categories', $rows);
?>

<div class="modal fade" id="catModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5 mb-0" id="catModalTitle"><?= $edit ? 'Edit category' : 'Add new category' ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="catId" value="<?= $edit ? (int) $edit['id'] : ($id ?: 0) ?>">
        <div class="mb-3">
          <label class="form-label" for="catName">Name</label>
          <input class="form-control" name="name" id="catName" value="<?= e($edit['name'] ?? $name) ?>" required>
        </div>
        <div>
          <label class="form-label" for="catDesc">Description</label>
          <input class="form-control" name="description" id="catDesc" value="<?= e($edit['description'] ?? $description) ?>">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-leaf">Save category</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('catModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;
  var modal = new bootstrap.Modal(modalEl);
  var titleEl = document.getElementById('catModalTitle');
  var addBtn = document.getElementById('addNewCatBtn');
  if (addBtn) {
    addBtn.addEventListener('click', function () {
      titleEl.textContent = 'Add new category';
      document.getElementById('catId').value = '0';
      document.getElementById('catName').value = '';
      document.getElementById('catDesc').value = '';
    });
  }
  document.querySelectorAll('.js-edit-cat').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var data = JSON.parse(btn.getAttribute('data-cat') || '{}');
      titleEl.textContent = 'Edit category';
      document.getElementById('catId').value = data.id || 0;
      document.getElementById('catName').value = data.name || '';
      document.getElementById('catDesc').value = data.description || '';
      modal.show();
    });
  });
  <?php if ($openModal): ?>modal.show();<?php endif; ?>
});
</script>
<?php require BASE_PATH . '/includes/footer.php'; ?>
