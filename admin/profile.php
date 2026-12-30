<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_login(['admin']);
$layout = 'dashboard';
$title = 'Profile';
$adminId = (int) $admin['id'];

$icons = [
    'bi-person-badge', 'bi-shield-check', 'bi-shop', 'bi-flower2',
    'bi-sun', 'bi-globe', 'bi-award', 'bi-star-fill',
    'bi-basket2', 'bi-briefcase', 'bi-gem', 'bi-emoji-smile',
];

$errors = [];
$d = [
    'first_name' => $admin['first_name'] ?? '',
    'last_name' => $admin['last_name'] ?? '',
    'phone' => $admin['phone'] ?? '',
    'email' => $admin['email'] ?? '',
    'profile_picture' => $admin['profile_picture'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $d['first_name'] = post('first_name');
    $d['last_name'] = post('last_name');
    $d['phone'] = post('phone');
    $d['email'] = post('email');
    $selectedIcon = trim(post('avatar_icon'));
    $password = (string) ($_POST['password'] ?? '');

    if (!preg_match("/^[\p{L}' -]{2,50}$/u", $d['first_name']) || !preg_match("/^[\p{L}' -]{2,50}$/u", $d['last_name'])) {
        $errors[] = 'First and last names must be 2–50 letters.';
    }
    if (!preg_match('/^\+?\d{7,15}$/', $d['phone'])) {
        $errors[] = 'Enter a valid phone number (7–15 digits).';
    }
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($password !== '' && (strlen($password) < 8 || strlen($password) > 72)) {
        $errors[] = 'New password must be 8–72 characters.';
    }
    if (fetch_one('SELECT id FROM users WHERE email = ? AND id <> ?', [$d['email'], $adminId])) {
        $errors[] = 'That email is already used by another account.';
    }

    [$uploadedPic, $picErr] = save_image($_FILES['profile_picture'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'profiles', false);
    if ($picErr) {
        $errors[] = $picErr;
    }

    if (!$errors) {
        $pdo->prepare('UPDATE users SET first_name=?, last_name=?, phone=?, email=? WHERE id=?')
            ->execute([$d['first_name'], $d['last_name'], $d['phone'], $d['email'], $adminId]);

        if ($password !== '') {
            $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $adminId]);
        }

        if ($uploadedPic) {
            $pdo->prepare('UPDATE users SET profile_picture=? WHERE id=?')->execute([$uploadedPic, $adminId]);
        } elseif ($selectedIcon !== '' && in_array($selectedIcon, $icons, true)) {
            $pdo->prepare('UPDATE users SET profile_picture=? WHERE id=?')->execute(['icon:' . $selectedIcon, $adminId]);
        } elseif (post('clear_avatar') === '1') {
            $pdo->prepare('UPDATE users SET profile_picture=NULL WHERE id=?')->execute([$adminId]);
        }

        log_activity($adminId, 'Updated profile settings');
        flash('success', 'Profile updated.');
        redirect(url('admin/profile.php'));
    }
}

$curPic = $d['profile_picture'] ?? '';
$curIcon = str_starts_with($curPic, 'icon:') ? substr($curPic, 5) : '';
$curImgUrl = (!$curIcon && $curPic !== '') ? upload_url('profiles', $curPic) : '';
$initials = strtoupper(substr($d['first_name'] ?: 'A', 0, 1) . substr($d['last_name'] ?: '', 0, 1));

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-8">
    <form method="post" enctype="multipart/form-data" class="panel">
      <h2 class="h5 mb-3">Manage profile</h2>
      <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
      <?= csrf_field() ?>

      <div class="d-flex align-items-center gap-3 mb-4 p-3 rounded-3 bg-light border">
        <div class="dash-avatar" id="profilePreview" style="width:64px;height:64px;font-size:1.5rem;">
          <?php if ($curImgUrl): ?>
            <img src="<?= e($curImgUrl) ?>" alt="">
          <?php elseif ($curIcon): ?>
            <i class="bi <?= e($curIcon) ?>"></i>
          <?php else: ?>
            <?= e($initials) ?>
          <?php endif; ?>
        </div>
        <div>
          <div class="fw-semibold"><?= e(trim($d['first_name'] . ' ' . $d['last_name'])) ?></div>
          <div class="small text-muted">@<?= e($admin['username']) ?> · Administrator</div>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label" for="profFirst">First name</label>
          <input class="form-control" name="first_name" id="profFirst" value="<?= e($d['first_name']) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="profLast">Last name</label>
          <input class="form-control" name="last_name" id="profLast" value="<?= e($d['last_name']) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="profPhone">Phone</label>
          <input class="form-control" name="phone" id="profPhone" value="<?= e($d['phone']) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="profEmail">Email</label>
          <input class="form-control" type="email" name="email" id="profEmail" value="<?= e($d['email']) ?>" required>
        </div>
        <div class="col-12">
          <label class="form-label" for="profPass">New password <span class="text-muted small">(leave blank to keep current)</span></label>
          <input class="form-control" type="password" name="password" id="profPass" minlength="8" autocomplete="new-password">
        </div>
      </div>

      <div class="border rounded-3 p-3 bg-light mb-3">
        <label class="form-label fw-semibold mb-2">Choose an Icon</label>
        <input type="hidden" name="avatar_icon" id="avatarIconInput" value="<?= e($curIcon) ?>">
        <div class="d-flex flex-wrap gap-2 mb-3">
          <?php foreach ($icons as $ic): ?>
            <button type="button"
                    class="btn btn-sm <?= $curIcon === $ic ? 'btn-success' : 'btn-outline-secondary' ?> js-pick-icon"
                    data-icon="<?= e($ic) ?>"
                    style="width:42px;height:42px;font-size:1.15rem;">
              <i class="bi <?= e($ic) ?>"></i>
            </button>
          <?php endforeach; ?>
        </div>
        <label class="form-label fw-semibold mb-1" for="profUpload">Or upload profile image</label>
        <input type="file" class="form-control" name="profile_picture" id="profUpload" accept="image/jpeg,image/png">
      </div>

      <button class="btn btn-leaf">Save profile</button>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var preview = document.getElementById('profilePreview');
  var iconInput = document.getElementById('avatarIconInput');
  var uploadInput = document.getElementById('profUpload');
  var iconBtns = document.querySelectorAll('.js-pick-icon');

  iconBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var ic = btn.getAttribute('data-icon');
      iconInput.value = ic;
      if (uploadInput) uploadInput.value = '';
      iconBtns.forEach(function (b) {
        b.classList.remove('btn-success');
        b.classList.add('btn-outline-secondary');
      });
      btn.classList.remove('btn-outline-secondary');
      btn.classList.add('btn-success');
      if (preview) {
        preview.innerHTML = '<i class="bi ' + ic + '"></i>';
      }
    });
  });

  if (uploadInput && preview) {
    uploadInput.addEventListener('change', function () {
      if (uploadInput.files && uploadInput.files[0]) {
        iconInput.value = '';
        iconBtns.forEach(function (b) {
          b.classList.remove('btn-success');
          b.classList.add('btn-outline-secondary');
        });
        var reader = new FileReader();
        reader.onload = function (e) {
          preview.innerHTML = '<img src="' + e.target.result + '" alt="">';
        };
        reader.readAsDataURL(uploadInput.files[0]);
      }
    });
  }
});
</script>
<?php require BASE_PATH . '/includes/footer.php'; ?>
