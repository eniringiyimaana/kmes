<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('notifications.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/notifications/index.php');
    exit;
}

CSRF::validateRequest();

$notification_id = (int)($_POST['notification_id'] ?? 0);

if (!$notification_id) {
    $_SESSION['flash_message'] = 'Invalid notification.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/notifications/index.php');
    exit;
}

// Get notification info for audit
$notification = $db->query("SELECT n.id, n.title, n.user_id, u.username
                            FROM notifications n
                            LEFT JOIN users u ON n.user_id = u.id
                            WHERE n.id = $notification_id")->fetch_assoc();

if ($notification) {
    // Log audit before delete
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address)
                  VALUES (?, 'deleted_notification', 'notifications', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $notification_id, json_encode(['title' => $notification['title']]), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();

    // Delete notification
    $stmt = $db->prepare("DELETE FROM notifications WHERE id = ?");
    $stmt->bind_param("i", $notification_id);
    $stmt->execute();

    $_SESSION['flash_message'] = "Notification '<strong>" . htmlspecialchars($notification['title']) . "</strong>' deleted successfully.";
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = 'Notification not found.';
    $_SESSION['flash_type'] = 'error';
}

header('Location: ' . BASE_URL . '/notifications/index.php');
exit;
?>
