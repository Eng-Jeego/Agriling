<?php
require_once __DIR__ . '/../includes/auth.php';
$roles = ['farmer', 'wholesaler', 'retailer', 'consumer'];
$errors = [];
$d = [];
foreach (['first_name','last_name','sex','username','phone','email','user_type','status','farm_name','farm_location'] as $f) {
    $d[$f] = post($f);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $f => $label) {
        if (!preg_match("/^[\p{L}' -]{2,50}$/u", $d[$f])) {
            $errors[] = "$label must be 2–50 letters.";
        }
    }
    if (!in_array($d['sex'], ['Male', 'Female'], true)) {
        $errors[] = 'Choose sex.';
    }
    if (!preg_match('/^\w{4,30}$/', $d['username'])) {
        $errors[] = 'Username: 4–30 letters, numbers or underscore.';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Password must be 8–72 characters.';
    }
    if (!preg_match('/^\+?\d{7,15}$/', $d['phone'])) {
        $errors[] = 'Phone: 7–15 digits.';
    }
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 100) {
        $errors[] = 'Enter a valid email.';
    }
    if (!in_array($d['user_type'], $roles, true)) {
        $errors[] = 'Choose user type.';
    }
    if (!in_array($d['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Choose status.';
    }
    if ($d['user_type'] === 'farmer') {
        if (strlen($d['farm_name']) < 2) {
            $errors[] = 'Farm name is required for farmers.';
        }
        if (strlen($d['farm_location']) < 2) {
            $errors[] = 'Farm location is required for farmers.';
        }
    }
    $exists = fetch_count('SELECT COUNT(*) FROM users WHERE username = ? OR email = ?', [$d['username'], $d['email']]);
    if ($exists) {
        $errors[] = 'Username or email already exists.';
    }

    [$picture, $picError] = save_image($_FILES['picture'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'profiles', true);
    if ($picError) {
        $errors[] = $picError;
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO users (first_name,last_name,sex,username,password_hash,phone,email,profile_picture,user_type,status)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $d['first_name'], $d['last_name'], $d['sex'], $d['username'],
            password_hash($password, PASSWORD_DEFAULT), $d['phone'], $d['email'],
            $picture, $d['user_type'], $d['status'],
        ]);
        $id = (int) $pdo->lastInsertId();
        if ($d['user_type'] === 'farmer') {
            $pdo->prepare('INSERT INTO farmer_profiles (user_id, farm_name, location) VALUES (?,?,?)')
                ->execute([$id, $d['farm_name'], $d['farm_location']]);
        }
        log_activity($id, 'Registered as ' . $d['user_type']);
        redirect(url('auth/login.php?registered=1'));
    }
}

$title = 'Sign Up';
require BASE_PATH . '/includes/header.php';
$inputs = ['first_name' => 'First name', 'last_name' => 'Last name', 'username' => 'Username', 'phone' => 'Phone number', 'email' => 'Email'];
?>
<div class="auth-wrap">
  <form method="post" enctype="multipart/form-data" class="auth-card">
    <p class="eyebrow">Join AgriLink</p>
    <h1 class="h3 mb-3">Create account</h1>
    <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
    <?= csrf_field() ?>
    <label class="form-label">User ID
      <input class="form-control mb-2" value="Automatic" disabled>
    </label>
    <?php foreach ($inputs as $f => $label): ?>
      <label class="form-label"><?= e($label) ?>
        <input class="form-control mb-2" name="<?= e($f) ?>" value="<?= e($d[$f]) ?>" required>
      </label>
    <?php endforeach; ?>
    <label class="form-label">Sex
      <select class="form-select mb-2" name="sex" required>
        <option value="">Choose</option>
        <?php foreach (['Male','Female'] as $opt): ?>
          <option value="<?= $opt ?>" <?= $d['sex'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="form-label">User type
      <select class="form-select mb-2" name="user_type" required>
        <?php foreach ($roles as $role): ?>
          <option value="<?= $role ?>" <?= $d['user_type'] === $role ? 'selected' : '' ?>><?= e(ucfirst($role)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div id="farmFields" class="mb-2">
      <label class="form-label">Farm name <input class="form-control mb-2" name="farm_name" value="<?= e($d['farm_name']) ?>"></label>
      <label class="form-label">Farm location <input class="form-control mb-2" name="farm_location" value="<?= e($d['farm_location']) ?>"></label>
    </div>
    <label class="form-label">User status
      <select class="form-select mb-2" name="status">
        <option value="active" <?= $d['status'] !== 'inactive' ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= $d['status'] === 'inactive' ? 'selected' : '' ?>>Not Active</option>
      </select>
    </label>
    <label class="form-label">Password
      <input type="password" class="form-control mb-2" name="password" minlength="8" required>
    </label>
    <label class="form-label">Profile picture
      <input type="file" class="form-control mb-3" name="picture" accept="image/jpeg,image/png" required>
    </label>
    <div class="d-flex gap-2">
      <button class="btn btn-leaf">Submit</button>
      <button type="reset" class="btn btn-outline-secondary">Reset</button>
    </div>
  </form>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
