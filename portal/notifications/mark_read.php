<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/notifications/index.php');
    exit;
}

CSRF::validateRequest();

$action = sanitize($_POST['action'] ?? '');
$redirect = sanitize($_POST['redirect'] ?? 'index.php');
$user_id = $auth->getUserId();

if ($action === 'mark_all_read') {
    $db->query("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = $user_id AND is_read = 0");
    $_SESSION['flash_message'] = 'All notifications marked as read.';
    $_SESSION['flash_type'] = 'success';
} elseif ($action === 'mark_all_unread') {
    // Only admins or notification owners can mark all unread
    if ($auth->hasPermission('settings.manage')) {
        $db->query("UPDATE notifications SET is_read = 0, read_at = NULL");
    } else {
        $db->query("UPDATE notifications SET is_read = 0, read_at = NULL WHERE user_id = $user_id AND is_read = 1");
    }
    $_SESSION['flash_message'] = 'All notifications marked as unread.';
    $_SESSION['flash_type'] = 'success';
} elseif (in_array($action, ['mark_read', 'mark_unread'])) {
    $notification_id = (int)($_POST['notification_id'] ?? 0);
    if (!$notification_id) {
        header('Location: ' . BASE_URL . '/notifications/index.php');
        exit;
    }

    $is_admin = $auth->hasPermission('settings.manage');

    // Verify ownership or admin access
    if (!$is_admin) {
        $check = $db->prepare("SELECT id FROM notifications WHERE id = ? AND user_id = ?");
        $check->bind_param("ii", $notification_id, $user_id);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            $_SESSION['flash_message'] = 'Notification not found.';
            $_SESSION['flash_type'] = 'error';
            header('Location: ' . BASE_URL . '/notifications/index.php');
            exit;
        }
    }

    $read_value = ($action === 'mark_read') ? 1 : 0;
    $read_at_value = ($action === 'mark_read') ? 'NOW()' : 'NULL';

    $stmt = $db->prepare("UPDATE notifications SET is_read = ?, read_at = $read_at_value WHERE id = ?");
    $stmt->bind_param("ii", $read_value, $notification_id);
    $stmt->execute();

    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address)
                  VALUES (?, 'notification_" . ($action === 'mark_read' ? 'read' : 'unread') . "', 'notifications', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $notification_id, json_encode(['is_read' => $read_value]), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();

    $_SESSION['flash_message'] = 'Notification ' . ($action === 'mark_read' ? 'marked as read' : 'marked as unread') . '.';
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = 'Invalid action.';
    $_SESSION['flash_type'] = 'error';
}

// Redirect back
if ($redirect === 'view.php') {
    $notification_id = (int)($_POST['notification_id'] ?? 0);
    header('Location: ' . BASE_URL . '/notifications/view.php?id=' . $notification_id);
} else {
    header('Location: ' . BASE_URL . '/notifications/' . $redirect);
}
exit;
?>
