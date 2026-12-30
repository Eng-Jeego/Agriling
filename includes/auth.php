<?php
/**
 * Sessions, CSRF, 5-minute idle timeout, Remember Me cookies, role checks.
 */
require_once __DIR__ . '/../config/bootstrap.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$base = $base ?? '';

function csrf_field(): string
{
    $_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', post('csrf')) || post('csrf') === '') {
        http_response_code(403);
        exit('Invalid request. Go back, refresh the page and try again.');
    }
}

function login_user(array $user, bool $remember = false): void
{
    global $pdo;
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['last_activity'] = time();

    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $pdo->prepare("INSERT INTO auth_tokens (user_id, type, token_hash, expires_at) VALUES (?, 'remember', ?, DATE_ADD(NOW(), INTERVAL 30 DAY))")
            ->execute([(int) $user['id'], hash('sha256', $token)]);
        setcookie('agrilink_remember', $token, [
            'expires' => time() + 30 * 86400,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    setcookie('remember_username', $user['username'], [
        'expires' => $remember ? time() + 30 * 86400 : 1,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clear_auth_cookies(): void
{
    global $pdo;
    if (!empty($_COOKIE['agrilink_remember'])) {
        $pdo->prepare("DELETE FROM auth_tokens WHERE token_hash = ? AND type = 'remember'")
            ->execute([hash('sha256', $_COOKIE['agrilink_remember'])]);
    }
    setcookie('agrilink_remember', '', ['expires' => 1, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    setcookie('remember_username', '', ['expires' => 1, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    setcookie(session_name(), '', ['expires' => 1, 'path' => '/']);
}

function require_login(array $roles = []): array
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND status = 'active'");
    $stmt->execute([$_SESSION['user_id'] ?? 0]);
    $user = $stmt->fetch();
    if (!$user) {
        redirect(url('auth/login.php'));
    }
    if ($roles && !in_array($user['user_type'], $roles, true)) {
        http_response_code(403);
        exit('Access denied. This page is not available for your role.');
    }
    $GLOBALS['auth_user'] = $user;
    return $user;
}

function try_remember_login(): void
{
    global $pdo;
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!empty($_SESSION['user_id']) || empty($_COOKIE['agrilink_remember']) || $script === 'login.php' || isset($_GET['expired'])) {
        return;
    }
    $stmt = $pdo->prepare(
        "SELECT u.* FROM auth_tokens t
         JOIN users u ON u.id = t.user_id
         WHERE t.token_hash = ? AND t.type = 'remember' AND t.expires_at > NOW() AND u.status = 'active'"
    );
    $stmt->execute([hash('sha256', $_COOKIE['agrilink_remember'])]);
    $user = $stmt->fetch();
    if ($user) {
        login_user($user, false);
    }
}

try_remember_login();

// Expire the session after 5 minutes without activity
if (!empty($_SESSION['user_id'])) {
    $last = (int) ($_SESSION['last_activity'] ?? 0);
    if ($last && (time() - $last) > IDLE_TIMEOUT) {
        $_SESSION = [];
        session_destroy();
        redirect(url('auth/login.php?expired=1'));
    }
    $_SESSION['last_activity'] = time();
}
