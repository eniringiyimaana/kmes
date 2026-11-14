<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('announcements.edit');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/announcements/index.php');
    exit;
}

CSRF::validateRequest();

$announcement_id = (int)($_POST['announcement_id'] ?? 0);
$action = sanitize($_POST['action'] ?? '');

if (!$announcement_id || !in_array($action, ['publish', 'unpublish', 'archive'])) {
    $_SESSION['flash_message'] = 'Invalid request.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/announcements/index.php');
    exit;
}

// Get announcement info
$announcement = $db->query("SELECT title, status FROM announcements WHERE id = $announcement_id")->fetch_assoc();

if (!$announcement) {
    $_SESSION['flash_message'] = 'Announcement not found.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/announcements/index.php');
    exit;
}

$new_status = '';
$message = '';

switch ($action) {
    case 'publish':
        $new_status = 'published';
        $message = "Announcement '<strong>{$announcement['title']}</strong>' has been published.";
        
        // Create notifications for targeted users
        $target_roles = $db->query("SELECT target_roles FROM announcements WHERE id = $announcement_id")->fetch_assoc();
        createAnnouncementNotifications($announcement_id, $target_roles['target_roles']);
        break;
    case 'unpublish':
        $new_status = 'draft';
        $message = "Announcement '<strong>{$announcement['title']}</strong>' has been unpublished.";
        break;
    case 'archive':
        $new_status = 'archived';
        $message = "Announcement '<strong>{$announcement['title']}</strong>' has been archived.";
        break;
}

$stmt = $db->prepare("UPDATE announcements SET status = ? WHERE id = ?");
$stmt->bind_param("si", $new_status, $announcement_id);
$stmt->execute();

// Log audit
$audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
              VALUES (?, 'announcement_$action', 'announcements', ?, ?, ?)";
$audit_stmt = $db->prepare($audit_sql);
$audit_stmt->bind_param("iiss", $auth->getUserId(), $announcement_id, json_encode(['status' => $new_status]), $_SERVER['REMOTE_ADDR']);
$audit_stmt->execute();

$_SESSION['flash_message'] = $message;
$_SESSION['flash_type'] = 'success';

header('Location: ' . $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/announcements/index.php');
exit;

function createAnnouncementNotifications($announcement_id, $target_roles) {
    $db = Database::getInstance();
    
    // Build user query
    $sql = "SELECT id FROM users WHERE status = 'active'";
    if ($target_roles) {
        $role_ids = explode(',', $target_roles);
        $placeholders = implode(',', array_fill(0, count($role_ids), '?'));
        $sql .= " AND id IN (SELECT user_id FROM user_roles WHERE role_id IN ($placeholders))";
    }
    
    $stmt = $db->prepare($sql);
    if ($target_roles) {
        $stmt->bind_param(str_repeat('i', count($role_ids)), ...$role_ids);
    }
    $stmt->execute();
    $users = $stmt->get_result();
    
    // Get announcement title
    $announcement = $db->query("SELECT title FROM announcements WHERE id = $announcement_id")->fetch_assoc();
    
    $notif_sql = "INSERT INTO notifications (user_id, title, message, notification_type, reference_type, reference_id) 
                  VALUES (?, ?, ?, 'announcement', 'announcement', ?)";
    $notif_stmt = $db->prepare($notif_sql);
    
    while ($user = $users->fetch_assoc()) {
        $notif_stmt->bind_param("issi", $user['id'], '📢 ' . $announcement['title'], 'A new announcement has been published.', $announcement_id);
        $notif_stmt->execute();
    }
}
?>