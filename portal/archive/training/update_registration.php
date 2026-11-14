<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$auth = new Auth();
$auth->requirePermission('training.edit');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

$registration_id = (int)($_POST['registration_id'] ?? 0);
$status = sanitize($_POST['status'] ?? '');

if (!$registration_id || !$status) {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

// Get session_id for redirect
$session_sql = "SELECT session_id FROM training_registrations WHERE id = ?";
$session_stmt = $db->prepare($session_sql);
$session_stmt->bind_param("i", $registration_id);
$session_stmt->execute();
$result = $session_stmt->get_result();
$reg = $result->fetch_assoc();

if (!$reg) {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

$sql = "UPDATE training_registrations SET attendance_status = ? WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("si", $status, $registration_id);
$stmt->execute();

$audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
              VALUES (?, 'updated_registration_status', 'training', ?, ?, ?)";
$audit_stmt = $db->prepare($audit_sql);
$audit_stmt->bind_param("iiss", $auth->getUserId(), $registration_id, json_encode(['status' => $status]), $_SERVER['REMOTE_ADDR']);
$audit_stmt->execute();

$_SESSION['flash_message'] = "Registration status updated.";
$_SESSION['flash_type'] = 'success';

header('Location: ' . BASE_URL . '/training/session_view.php?id=' . $reg['session_id']);
exit;