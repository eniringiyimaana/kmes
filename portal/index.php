<?php
/**
 * KMES portal entry point.
 *
 * The public website is now the site root, so this is no longer a second
 * landing page. Visitors who land here are sent straight to the staff login;
 * already-authenticated staff go to their dashboard.
 */
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;
