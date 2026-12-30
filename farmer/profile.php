<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login(['farmer']);
$layout = 'dashboard';
$title = 'Farm profile';
$farmerId = (int) $user['id'];
$profile = fetch_one('SELECT * FROM farmer_profiles WHERE user_id = ?', [$farmerId]) ?? ['farm_name' => '', 'location' => '', 'description' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = post('farm_name');
    $location = post('location');
    $description = post('description');
    if (strlen($name) < 2 || strlen($location) < 2) {
        $errors[] = 'Farm name and location are required.';
    } else {
        if (fetch_one('SELECT id FROM farmer_profiles WHERE user_id = ?', [$farmerId])) {
            $pdo->prepare('UPDATE farmer_profiles SET farm_name=?, location=?, description=? WHERE user_id=?')
                ->execute([$name, $location, $description, $farmerId]);
        } else {
            $pdo->prepare('INSERT INTO farmer_profiles (user_id, farm_name, location, description) VALUES (?,?,?,?)')
                ->execute([$farmerId, $name, $location, $description]);
        }
        log_activity($farmerId, 'Updated farm profile');
        flash('success', 'Farm profile saved.');
        redirect(url('farmer/profile.php'));
    }
    $profile = ['farm_name' => $name, 'location' => $location, 'description' => $description];
}

require BASE_PATH . '/includes/header.php';
?>
<form method="post" class="panel" style="max-width:640px">
  <?= csrf_field() ?>
  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
  <label class="form-label">Farm name <input class="form-control mb-2" name="farm_name" value="<?= e($profile['farm_name']) ?>" required></label>
  <label class="form-label">Location <input class="form-control mb-2" name="location" value="<?= e($profile['location']) ?>" required></label>
  <label class="form-label">Description <textarea class="form-control mb-3" name="description" rows="4"><?= e($profile['description'] ?? '') ?></textarea></label>
  <button class="btn btn-leaf">Save profile</button>
</form>
<?php require BASE_PATH . '/includes/footer.php'; ?>
