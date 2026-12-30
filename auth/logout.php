<?php
require_once __DIR__ . '/../includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!empty($_SESSION['user_id'])) {
        log_activity((int) $_SESSION['user_id'], 'Logged out');
    }
    clear_auth_cookies();
    $_SESSION = [];
    session_destroy();
}
redirect(url('auth/login.php'));
