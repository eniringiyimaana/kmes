<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('apprenticeships.edit');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/apprenticeships/index.php');
    exit;
}

CSRF::validateRequest();

$apprenticeship_id = (int)($_POST['apprenticeship_id'] ?? 0);
$status = sanitize($_POST['status'] ?? '');

if (!$apprenticeship_id || !$status) {
    $_SESSION['flash_message'] = 'Invalid request.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/apprenticeships/index.php');
    exit;
}

$valid_statuses = ['active', 'completed', 'withdrawn', 'suspended'];
if (!in_array($status, $valid_statuses)) {
    $_SESSION['flash_message'] = 'Invalid status.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/apprenticeships/view.php?id=' . $apprenticeship_id);
    exit;
}

$stmt = $db->prepare("UPDATE apprenticeships SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $apprenticeship_id);
$stmt->execute();

// Log audit
$audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
              VALUES (?, 'updated_apprenticeship_status', 'apprenticeships', ?, ?, ?)";
$audit_stmt = $db->prepare($audit_sql);
$audit_stmt->bind_param("iiss", $auth->getUserId(), $apprenticeship_id, json_encode(['status' => $status]), $_SERVER['REMOTE_ADDR']);
$audit_stmt->execute();

$_SESSION['flash_message'] = "Apprenticeship status updated to <strong>$status</strong>.";
$_SESSION['flash_type'] = 'success';

header('Location: ' . BASE_URL . '/apprenticeships/view.php?id=' . $apprenticeship_id);
exit;
?>