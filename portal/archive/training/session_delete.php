<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('training.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

CSRF::validateRequest();

$session_id = (int)($_POST['session_id'] ?? 0);
$course_id = (int)($_POST['course_id'] ?? 0);

if (!$session_id) {
    $_SESSION['flash_message'] = 'Invalid session.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/training/view.php?id=' . $course_id);
    exit;
}

// Get session info for audit
$session = $db->query("SELECT session_code FROM training_sessions WHERE id = $session_id")->fetch_assoc();

if (!$session) {
    $_SESSION['flash_message'] = 'Session not found.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/training/view.php?id=' . $course_id);
    exit;
}

// Check if session has registrations
$reg_check = $db->query("SELECT COUNT(*) as count FROM training_registrations WHERE session_id = $session_id");
$reg_count = $reg_check->fetch_assoc()['count'] ?? 0;

if ($reg_count > 0) {
    $_SESSION['flash_message'] = "Cannot delete session '<strong>{$session['session_code']}</strong>'. It has $reg_count registration(s).";
    $_SESSION['flash_type'] = 'warning';
    header('Location: ' . BASE_URL . '/training/view.php?id=' . $course_id . '&tab=sessions');
    exit;
}

// Delete session
$stmt = $db->prepare("DELETE FROM training_sessions WHERE id = ?");
$stmt->bind_param("i", $session_id);
$stmt->execute();

// Log audit
$audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
              VALUES (?, 'deleted_training_session', 'training', ?, ?, ?)";
$audit_stmt = $db->prepare($audit_sql);
$audit_stmt->bind_param("iiss", $auth->getUserId(), $session_id, json_encode($session), $_SERVER['REMOTE_ADDR']);
$audit_stmt->execute();

$_SESSION['flash_message'] = "Session '<strong>{$session['session_code']}</strong>' deleted successfully.";
$_SESSION['flash_type'] = 'success';

header('Location: ' . BASE_URL . '/training/view.php?id=' . $course_id . '&tab=sessions');
exit;
?>