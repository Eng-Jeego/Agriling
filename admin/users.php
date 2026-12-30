<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$admin = require_login(['admin']);
$layout = 'dashboard';
$action = query_str('action') ?: 'list';
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];
$d = [
    'first_name' => '', 'last_name' => '', 'sex' => 'Male', 'username' => '', 'phone' => '',
    'email' => '', 'user_type' => 'consumer', 'status' => 'active',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('do') === 'delete' && $id && $id !== (int) $admin['id']) {
        try {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            log_activity((int) $admin['id'], "Deleted user #$id");
            flash('success', 'User deleted.');
        } catch (PDOException $e) {
            flash('error', 'Cannot delete this user while related records exist. Set status to Not Active instead.');
        }
        redirect(url('admin/users.php'));
    }
    foreach (array_keys($d) as $k) {
        $d[$k] = post($k);
    }
    $password = (string) ($_POST['password'] ?? '');
    if (!preg_match("/^[\p{L}' -]{2,50}$/u", $d['first_name']) || !preg_match("/^[\p{L}' -]{2,50}$/u", $d['last_name'])) {
        $errors[] = 'Names must be 2–50 letters.';
    }
    if (!in_array($d['sex'], ['Male', 'Female'], true)) {
        $errors[] = 'Choose sex.';
    }
    if (!preg_match('/^\w{4,30}$/', $d['username'])) {
        $errors[] = 'Invalid username.';
    }
    if (!preg_match('/^\+?\d{7,15}$/', $d['phone'])) {
        $errors[] = 'Invalid phone.';
    }
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email.';
    }
    if (!isset(roles()[$d['user_type']])) {
        $errors[] = 'Invalid role.';
    }
    if (!in_array($d['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Invalid status.';
    }
    if (!$id && (strlen($password) < 8 || strlen($password) > 72)) {
        $errors[] = 'Password must be 8–72 characters.';
    }
    if ($id && $password !== '' && (strlen($password) < 8 || strlen($password) > 72)) {
        $errors[] = 'Password must be 8–72 characters.';
    }
    $dup = fetch_one('SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ?', [$d['username'], $d['email'], $id]);
    if ($dup) {
        $errors[] = 'Username or email already used.';
    }
    [$picture, $picError] = save_image($_FILES['picture'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'profiles', false);
    if ($picError) {
        $errors[] = $picError;
    }
    if (!$errors) {
        if ($id) {
            $pdo->prepare('UPDATE users SET first_name=?, last_name=?, sex=?, username=?, phone=?, email=?, user_type=?, status=? WHERE id=?')
                ->execute([$d['first_name'], $d['last_name'], $d['sex'], $d['username'], $d['phone'], $d['email'], $d['user_type'], $d['status'], $id]);
            if ($password !== '') {
                $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            if ($picture) {
                $pdo->prepare('UPDATE users SET profile_picture=? WHERE id=?')->execute([$picture, $id]);
            }
            log_activity((int) $admin['id'], "Updated user #$id");
            flash('success', 'User updated.');
        } else {
            $pdo->prepare('INSERT INTO users (first_name,last_name,sex,username,password_hash,phone,email,profile_picture,user_type,status) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$d['first_name'], $d['last_name'], $d['sex'], $d['username'], password_hash($password, PASSWORD_DEFAULT), $d['phone'], $d['email'], $picture ?: null, $d['user_type'], $d['status']]);
            log_activity((int) $admin['id'], 'Created user ' . $d['username']);
            flash('success', 'User created.');
        }
        redirect(url('admin/users.php'));
    }
    $action = 'form';
}

if ($action === 'form' && $id && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $row = fetch_one('SELECT * FROM users WHERE id = ?', [$id]);
    if ($row) {
        $d = $row;
    }
}

$title = $action === 'form' ? ($id ? 'Edit user' : 'Add user') : 'Users';
require BASE_PATH . '/includes/header.php';

if ($action === 'form'): ?>
  <a href="<?= e(url('admin/users.php')) ?>" class="btn btn-sm btn-outline-secondary mb-3">Back</a>
  <form method="post" enctype="multipart/form-data" class="panel" style="max-width:640px">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
    <div class="row g-2">
      <div class="col-md-6"><label class="form-label">First name<input class="form-control" name="first_name" value="<?= e($d['first_name']) ?>" required></label></div>
      <div class="col-md-6"><label class="form-label">Last name<input class="form-control" name="last_name" value="<?= e($d['last_name']) ?>" required></label></div>
      <div class="col-md-6"><label class="form-label">Username<input class="form-control" name="username" value="<?= e($d['username']) ?>" required></label></div>
      <div class="col-md-6"><label class="form-label">Email<input class="form-control" name="email" value="<?= e($d['email']) ?>" required></label></div>
      <div class="col-md-6"><label class="form-label">Phone<input class="form-control" name="phone" value="<?= e($d['phone']) ?>" required></label></div>
      <div class="col-md-6"><label class="form-label">Sex
        <select class="form-select" name="sex"><?php foreach (['Male','Female'] as $s): ?><option <?= $d['sex']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select>
      </label></div>
      <div class="col-md-6"><label class="form-label">User type
        <select class="form-select" name="user_type">
          <?php foreach (roles() as $k=>$v): ?><option value="<?= $k ?>" <?= $d['user_type']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select>
      </label></div>
      <div class="col-md-6"><label class="form-label">Status
        <select class="form-select" name="status">
          <option value="active" <?= $d['status']==='active'?'selected':'' ?>>Active</option>
          <option value="inactive" <?= $d['status']==='inactive'?'selected':'' ?>>Not Active</option>
        </select>
      </label></div>
      <div class="col-12"><label class="form-label">Password <?= $id ? '(leave blank to keep)' : '' ?><input type="password" class="form-control" name="password" <?= $id ? '' : 'required minlength="8"' ?>></label></div>
      <div class="col-12"><label class="form-label">Profile picture<input type="file" class="form-control" name="picture" accept="image/jpeg,image/png"></label></div>
    </div>
    <button class="btn btn-leaf mt-3">Save</button>
  </form>
<?php else:
    $rows = fetch_all("SELECT id, CONCAT(first_name,' ',last_name) AS Name, username AS Username, user_type AS Role, status AS Status FROM users ORDER BY id DESC");
    foreach ($rows as &$r) {
        $rid = (int) $r['id'];
        $r['_actions'] = '<a class="btn btn-sm btn-outline-success" href="' . e(url('admin/users.php?action=form&id=' . $rid)) . '">Edit</a> '
            . ($rid !== (int) $admin['id'] ? csrf_delete_btn(url('admin/users.php'), $rid) : '');
        unset($r['id']);
    }
    unset($r);
    echo '<div class="page-toolbar"><h1 class="h4 mb-0">Manage users</h1><a class="btn btn-leaf" href="' . e(url('admin/users.php?action=form')) . '">Add user</a></div>';
    show_table('All users', $rows);
endif;
require BASE_PATH . '/includes/footer.php';
