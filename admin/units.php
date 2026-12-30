<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$admin = require_login(['admin']);
$layout = 'dashboard';
$title = 'Measurement units';

try {
    $pdo->query('SELECT 1 FROM units LIMIT 1');
} catch (Throwable $e) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS units (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          code VARCHAR(30) NOT NULL UNIQUE,
          label VARCHAR(50) NOT NULL,
          kg_factor DECIMAL(10,4) DEFAULT NULL,
          is_active TINYINT(1) NOT NULL DEFAULT 1,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");
    $pdo->exec("
        INSERT IGNORE INTO units (code, label, kg_factor, is_active) VALUES
        ('KG', 'kg', 1.0000, 1),
        ('HALF_KG', '½ kg', 0.5000, 1),
        ('QUARTER_KG', '¼ kg', 0.2500, 1),
        ('PCS', 'pcs', NULL, 1)
    ");
    $pdo->exec('ALTER TABLE products MODIFY COLUMN unit VARCHAR(30) NOT NULL');
    $pdo->exec('ALTER TABLE market_prices MODIFY COLUMN unit VARCHAR(30) NOT NULL');
    $pdo->exec('ALTER TABLE shopping_list_items MODIFY COLUMN unit VARCHAR(30) NOT NULL');
}

$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$code = strtoupper(trim(post('code')));
$label = trim(post('label'));
$factorRaw = trim(post('kg_factor'));
$isActive = isset($_POST['is_active']) ? (int) post('is_active') : 1;
$errors = [];

$edit = $id ? fetch_one('SELECT * FROM units WHERE id = ?', [$id]) : null;
if ($id && !$edit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash('error', 'Unit not found.');
    redirect(url('admin/units.php'));
}

$openModal = (bool) $edit;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('do') === 'delete') {
        $unitRow = fetch_one('SELECT code FROM units WHERE id = ?', [$id]);
        if ($unitRow) {
            $uCode = $unitRow['code'];
            $used = (int) (fetch_one('SELECT COUNT(*) AS c FROM products WHERE unit = ?', [$uCode])['c'] ?? 0)
                  + (int) (fetch_one('SELECT COUNT(*) AS c FROM market_prices WHERE unit = ?', [$uCode])['c'] ?? 0)
                  + (int) (fetch_one('SELECT COUNT(*) AS c FROM shopping_list_items WHERE unit = ?', [$uCode])['c'] ?? 0);
            if ($used > 0) {
                flash('error', 'Cannot delete: this unit is used by existing products, prices, or shopping lists. Set it Inactive instead.');
            } else {
                $pdo->prepare('DELETE FROM units WHERE id = ?')->execute([$id]);
                log_activity((int) $admin['id'], "Deleted unit $uCode");
                flash('success', 'Unit deleted.');
            }
        }
        redirect(url('admin/units.php'));
    }

    $kgFactor = $factorRaw === '' ? null : (float) $factorRaw;
    if (!preg_match('/^[A-Z0-9_]{2,30}$/', $code)) {
        $errors[] = 'Code must be 2–30 uppercase letters, numbers, or underscores.';
    } elseif (strlen($label) < 1 || strlen($label) > 50) {
        $errors[] = 'Display label must be 1–50 characters.';
    } elseif ($kgFactor !== null && $kgFactor <= 0) {
        $errors[] = 'KG factor must be greater than zero, or leave blank for non-weight units.';
    } else {
        try {
            if ($id && $edit) {
                $old = fetch_one('SELECT code FROM units WHERE id = ?', [$id]);
                $pdo->prepare('UPDATE units SET code=?, label=?, kg_factor=?, is_active=? WHERE id=?')
                    ->execute([$code, $label, $kgFactor, $isActive ? 1 : 0, $id]);
                if ($old && $old['code'] !== $code) {
                    $pdo->prepare('UPDATE products SET unit=? WHERE unit=?')->execute([$code, $old['code']]);
                    $pdo->prepare('UPDATE market_prices SET unit=? WHERE unit=?')->execute([$code, $old['code']]);
                    $pdo->prepare('UPDATE shopping_list_items SET unit=? WHERE unit=?')->execute([$code, $old['code']]);
                }
                log_activity((int) $admin['id'], "Updated unit $code");
            } else {
                $pdo->prepare('INSERT INTO units (code, label, kg_factor, is_active) VALUES (?,?,?,?)')
                    ->execute([$code, $label, $kgFactor, $isActive ? 1 : 0]);
                log_activity((int) $admin['id'], "Added unit $code");
            }
            flash('success', 'Unit saved.');
            redirect(url('admin/units.php'));
        } catch (PDOException $e) {
            $errors[] = 'A unit with that code already exists.';
        }
    }
    $openModal = true;
}

require BASE_PATH . '/includes/header.php';
?>
<div class="page-toolbar align-items-center">
  <p class="text-muted mb-0">Units configured here appear in product listings, market prices, shopping calculator, and unit converters.</p>
  <button type="button" class="btn btn-leaf" id="addNewUnitBtn" data-bs-toggle="modal" data-bs-target="#unitModal">
    <i class="bi bi-plus-lg me-1"></i> Add new unit
  </button>
</div>

<?php
$rows = fetch_all('SELECT id, code AS Code, label AS Label, kg_factor AS `KG Factor`, is_active AS Status FROM units ORDER BY id ASC');
foreach ($rows as &$r) {
    $rid = (int) $r['id'];
    $payload = json_encode([
        'id' => $rid,
        'code' => $r['Code'],
        'label' => $r['Label'],
        'kg_factor' => $r['KG Factor'] !== null ? rtrim(rtrim($r['KG Factor'], '0'), '.') : '',
        'is_active' => (int) $r['Status'],
    ], JSON_HEX_APOS | JSON_HEX_QUOT);

    $r['KG Factor'] = $r['KG Factor'] !== null ? rtrim(rtrim($r['KG Factor'], '0'), '.') . ' kg' : '— (non-weight)';
    $r['Status'] = (int) $r['Status'] === 1 ? 'Active' : 'Inactive';
    $r['_actions'] = '<button type="button" class="btn btn-sm btn-outline-primary js-edit-unit" data-unit=\'' . $payload . '\'>Edit</button> '
                   . csrf_delete_btn(url('admin/units.php'), $rid);
    unset($r['id']);
}
unset($r);
show_table('Measurement units', $rows);
?>

<div class="modal fade" id="unitModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content" autocomplete="off">
      <div class="modal-header">
        <h2 class="modal-title h5 mb-0" id="unitModalTitle"><?= $edit ? 'Edit unit' : 'Add new unit' ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="unitId" value="<?= $edit ? (int) $edit['id'] : ($id ?: 0) ?>">
        <div class="mb-3">
          <label class="form-label" for="unitLabel">Display label</label>
          <input class="form-control" name="label" id="unitLabel" value="<?= e($edit['label'] ?? $label) ?>" autocomplete="off" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="unitCode">Unit code (unique)</label>
          <input class="form-control" name="code" id="unitCode" value="<?= e($edit['code'] ?? $code) ?>" autocomplete="off" required>
          <div class="form-text">Auto-generated from label if you type the label first (uppercase, e.g. <code>HALF_KG</code>).</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="unitFactor">KG conversion factor</label>
          <input class="form-control" type="number" step="any" min="0" name="kg_factor" id="unitFactor" value="<?= e($edit ? ($edit['kg_factor'] !== null ? rtrim(rtrim($edit['kg_factor'], '0'), '.') : '') : $factorRaw) ?>" autocomplete="off">
          <div class="d-flex flex-wrap gap-1 mt-1">
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 js-factor-chip" data-factor="1">1 kg</button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 js-factor-chip" data-factor="0.5">0.5 (½ kg)</button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 js-factor-chip" data-factor="0.25">0.25 (¼ kg)</button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 js-factor-chip" data-factor="50">50 kg</button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 js-factor-chip" data-factor="">Non-weight</button>
          </div>
          <div class="form-text">How many kilograms equal 1 of this unit. Used to auto-calculate prices when creating products.</div>
        </div>
        <div>
          <label class="form-label" for="unitStatus">Status</label>
          <?php $curActive = $edit ? (int) $edit['is_active'] : $isActive; ?>
          <select class="form-select" name="is_active" id="unitStatus">
            <option value="1" <?= $curActive === 1 ? 'selected' : '' ?>>Active</option>
            <option value="0" <?= $curActive === 0 ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-leaf">Save unit</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('unitModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;
  var modal = new bootstrap.Modal(modalEl);
  var titleEl = document.getElementById('unitModalTitle');

  function setVal(id, val) {
    var el = document.getElementById(id);
    if (el) el.value = val;
  }

  var codeEl = document.getElementById('unitCode');
  var labelEl = document.getElementById('unitLabel');
  var codeTouched = false;

  if (codeEl) {
    codeEl.addEventListener('input', function () {
      codeTouched = codeEl.value.trim() !== '';
    });
  }
  if (labelEl && codeEl) {
    labelEl.addEventListener('input', function () {
      if (!codeTouched && document.getElementById('unitId').value === '0') {
        codeEl.value = labelEl.value
          .toUpperCase()
          .replace(/[^A-Z0-9]+/g, '_')
          .replace(/^_+|_+$/g, '')
          .slice(0, 30);
      }
    });
  }

  document.querySelectorAll('.js-factor-chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
      setVal('unitFactor', chip.getAttribute('data-factor') || '');
    });
  });

  var addBtn = document.getElementById('addNewUnitBtn');
  if (addBtn) {
    addBtn.addEventListener('click', function () {
      titleEl.textContent = 'Add new unit';
      codeTouched = false;
      setVal('unitId', '0');
      setVal('unitCode', '');
      setVal('unitLabel', '');
      setVal('unitFactor', '');
      setVal('unitStatus', '1');
    });
  }

  document.querySelectorAll('.js-edit-unit').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var data = JSON.parse(btn.getAttribute('data-unit') || '{}');
      titleEl.textContent = 'Edit unit';
      setVal('unitId', data.id || 0);
      setVal('unitCode', data.code || '');
      setVal('unitLabel', data.label || '');
      setVal('unitFactor', data.kg_factor !== undefined ? data.kg_factor : '');
      setVal('unitStatus', data.is_active !== undefined ? String(data.is_active) : '1');
      modal.show();
    });
  });

  <?php if ($openModal): ?>
  modal.show();
  <?php endif; ?>
});
</script>
<?php require BASE_PATH . '/includes/footer.php'; ?>
