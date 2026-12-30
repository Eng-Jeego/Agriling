<?php
/**
 * AgriLink bootstrap — load once from every page.
 * Sets BASE_URL (works even if the folder is not named Agrilink).
 */
require_once __DIR__ . '/database.php';

$docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$projectRoot = realpath(dirname(__DIR__));
$baseUrl = '/Agrilink/';
if ($docRoot && $projectRoot) {
    $doc = str_replace('\\', '/', $docRoot);
    $proj = str_replace('\\', '/', $projectRoot);
    if (stripos($proj, $doc) === 0) {
        $baseUrl = substr($proj, strlen($doc)) . '/';
        if ($baseUrl === '' || $baseUrl[0] !== '/') {
            $baseUrl = '/' . ltrim($baseUrl, '/');
        }
    }
}

define('BASE_URL', $baseUrl);
define('BASE_PATH', $projectRoot);
define('IDLE_TIMEOUT', 300); // 5 minutes of inactivity

require_once BASE_PATH . '/includes/functions.php';
