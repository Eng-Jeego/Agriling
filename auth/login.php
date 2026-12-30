<?php
require_once __DIR__ . '/../includes/auth.php';
$error = '';
$username = post('username') ?: (string) ($_COOKIE['remember_username'] ?? '');

if (!empty($_SESSION['user_id'])) {
    redirect(url('dashboard.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $loginInput = trim(post('username'));
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$loginInput, $loginInput]);
    $user = $stmt->fetch();
    $password = (string) ($_POST['password'] ?? '');
    if ($user && password_verify($password, $user['password_hash'])) {
        if ($user['status'] !== 'active') {
            $error = 'Your account is inactive. Please contact the administrator.';
        } else {
            login_user($user, isset($_POST['remember']));
            log_activity((int) $user['id'], 'Logged in');
            redirect(url('dashboard.php'));
        }
    } else {
        $error = 'Wrong username/email or password.';
    }
}

$title = 'Login';
require BASE_PATH . '/includes/header.php';
?>
<div class="auth-wrap">
  <form method="post" class="auth-card">
    <p class="eyebrow">Welcome back</p>
    <h1 class="h3 mb-3">Sign in to AgriLink</h1>
    <?php if (isset($_GET['expired'])): ?>
      <div class="alert alert-warning">Your session expired after 5 minutes of inactivity. Please log in again.</div>
    <?php endif; ?>
    <?php if (isset($_GET['registered'])): ?>
      <div class="alert alert-success">Account created. You can now log in.</div>
    <?php endif; ?>
    <?php if (isset($_GET['reset'])): ?>
      <div class="alert alert-success">Password updated. You can now log in with your new password.</div>
    <?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label d-block" for="loginUsername">Username or Email</label>
      <input class="form-control" id="loginUsername" name="username" value="<?= e($username) ?>" required autofocus>
    </div>
    <div class="mb-3">
      <label class="form-label d-block" for="loginPassword">Password</label>
      <div class="input-group">
        <input type="password" class="form-control" id="loginPassword" name="password" required>
        <button class="btn btn-outline-secondary" type="button" id="toggleLoginPass" aria-label="Show password">
          <i class="bi bi-eye"></i>
        </button>
      </div>
    </div>
    <label class="mb-3 d-block">
      <input type="checkbox" name="remember" <?= isset($_COOKIE['remember_username']) ? 'checked' : '' ?>> Remember Me
    </label>
    <button class="btn btn-leaf w-100">Submit</button>
    <p class="mt-3 mb-0">
      <a href="<?= e(url('auth/register.php')) ?>">Sign Up</a>
      ·
      <a href="<?= e(url('auth/forgot-password.php')) ?>">Forgot Password?</a>
    </p>
  </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('toggleLoginPass');
  var inp = document.getElementById('loginPassword');
  if (btn && inp) {
    btn.addEventListener('click', function () {
      var show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
  }
});
</script>
<?php require BASE_PATH . '/includes/footer.php'; ?>
