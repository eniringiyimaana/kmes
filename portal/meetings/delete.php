<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('meetings.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

CSRF::validateRequest();

$meeting_id = (int)($_POST['meeting_id'] ?? 0);

if (!$meeting_id) {
    $_SESSION['flash_message'] = 'Invalid meeting.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

// Get meeting info for audit
$meeting_stmt = $db->prepare("SELECT meeting_code, title FROM meetings WHERE id = ?");
$meeting_stmt->bind_param("i", $meeting_id);
$meeting_stmt->execute();
$meeting = $meeting_stmt->get_result()->fetch_assoc();

if ($meeting) {
    // Log audit before delete
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address)
                  VALUES (?, 'deleted_meeting', 'meetings', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_user_id = $auth->getUserId();
    $audit_values = json_encode(['title' => $meeting['title']]);
    $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $audit_stmt->bind_param("iiss", $audit_user_id, $meeting_id, $audit_values, $audit_ip);
    $audit_stmt->execute();

    // Delete meeting (cascading deletes will handle meeting_attendees, meeting_minutes, action_items)
    $stmt = $db->prepare("DELETE FROM meetings WHERE id = ?");
    $stmt->bind_param("i", $meeting_id);
    $stmt->execute();

    $_SESSION['flash_message'] = "Meeting '<strong>" . htmlspecialchars($meeting['title']) . "</strong>' deleted successfully.";
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = 'Meeting not found.';
    $_SESSION['flash_type'] = 'error';
}

header('Location: ' . BASE_URL . '/meetings/index.php');
exit;
?>
