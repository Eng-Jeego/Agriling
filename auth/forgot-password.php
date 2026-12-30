<?php
require_once __DIR__ . '/../includes/auth.php';
$token = is_string($_GET['token'] ?? null) ? trim($_GET['token']) : '';
$message = '';
$error = '';
$demoLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $nowStr = date('Y-m-d H:i:s');
    if ($token === '') {
        $identifier = trim(post('identifier'));
        $stmt = $pdo->prepare('SELECT id, username FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $userRow = $stmt->fetch();
        if ($userRow) {
            $new = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', time() + 1800);
            $pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ? AND type = 'reset'")->execute([(int) $userRow['id']]);
            $pdo->prepare("INSERT INTO auth_tokens (user_id, type, token_hash, expires_at) VALUES (?, 'reset', ?, ?)")
                ->execute([(int) $userRow['id'], hash('sha256', $new), $expiresAt]);
            $demoLink = url('auth/forgot-password.php?token=' . $new);
            $message = 'Password reset link is ready for @' . $userRow['username'] . '. Click the button below to set a new password.';
        } else {
            $error = 'No account found with that username or email.';
        }
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $stmt = $pdo->prepare("SELECT user_id FROM auth_tokens WHERE token_hash = ? AND type = 'reset' AND expires_at > ?");
        $stmt->execute([hash('sha256', $token), $nowStr]);
        $id = $stmt->fetchColumn();
        if (!$id) {
            $error = 'Reset link is invalid or has expired. Request a new one.';
        } elseif (strlen($password) < 8 || strlen($password) > 72) {
            $error = 'Password must be 8–72 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            $pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ? AND type = 'reset'")->execute([$id]);
            log_activity((int) $id, 'Reset password');
            redirect(url('auth/login.php?reset=1'));
        }
    }
}

$title = 'Forgot Password';
require BASE_PATH . '/includes/header.php';
?>
<div class="auth-wrap">
  <form method="post" class="auth-card">
    <p class="eyebrow">Account recovery</p>
    <h1 class="h3 mb-3">Reset password</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($demoLink): ?>
      <div class="mb-3">
        <a class="btn btn-leaf w-100" href="<?= e($demoLink) ?>">Continue to Reset Password</a>
      </div>
    <?php endif; ?>
    <?= csrf_field() ?>
    <?php if ($token === ''): ?>
      <div class="mb-3">
        <label class="form-label d-block" for="resetIdentifier">Username or Email</label>
        <input type="text" id="resetIdentifier" name="identifier" class="form-control" value="<?= e(post('identifier')) ?>" required autofocus>
      </div>
      <button class="btn btn-leaf w-100">Find Account &amp; Reset</button>
    <?php else: ?>
      <div class="mb-3">
        <label class="form-label d-block" for="newPass">New password</label>
        <input type="password" id="newPass" name="password" class="form-control" minlength="8" required autofocus>
      </div>
      <div class="mb-3">
        <label class="form-label d-block" for="confirmPass">Confirm new password</label>
        <input type="password" id="confirmPass" name="confirm_password" class="form-control" minlength="8" required>
      </div>
      <button class="btn btn-leaf w-100">Update Password</button>
    <?php endif; ?>
    <p class="mt-3 mb-0"><a href="<?= e(url('auth/login.php')) ?>">Back to login</a></p>
  </form>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
