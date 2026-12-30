<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
require_login(['admin']);
$layout = 'dashboard';
$title = 'Activity log';
require BASE_PATH . '/includes/header.php';
show_table('System activities', fetch_all(
    "SELECT a.id AS ID, COALESCE(u.username,'-') AS User, a.action AS Action, a.created_at AS Time
     FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 100"
));
require BASE_PATH . '/includes/footer.php';
