<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('announcements.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/announcements/index.php');
    exit;
}

CSRF::validateRequest();

$announcement_id = (int)($_POST['announcement_id'] ?? 0);

if (!$announcement_id) {
    header('Location: ' . BASE_URL . '/announcements/index.php');
    exit;
}

// Get announcement info for audit
$announcement = $db->query("SELECT title FROM announcements WHERE id = $announcement_id")->fetch_assoc();

if ($announcement) {
    // Delete announcement
    $stmt = $db->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->bind_param("i", $announcement_id);
    $stmt->execute();
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_announcement', 'announcements', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $announcement_id, json_encode($announcement), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
    
    $_SESSION['flash_message'] = "Announcement '<strong>{$announcement['title']}</strong>' deleted successfully.";
    $_SESSION['flash_type'] = 'success';
}

header('Location: ' . BASE_URL . '/announcements/index.php');
exit;
?>