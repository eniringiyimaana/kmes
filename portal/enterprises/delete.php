<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('enterprises.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

CSRF::validateRequest();

$enterprise_id = (int)($_POST['enterprise_id'] ?? 0);

if (!$enterprise_id) {
    $_SESSION['flash_message'] = 'Invalid enterprise.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Get enterprise info for audit
$enterprise = $db->query("SELECT id, enterprise_name, enterprise_number FROM enterprises WHERE id = $enterprise_id")->fetch_assoc();

if (!$enterprise) {
    $_SESSION['flash_message'] = 'Enterprise not found.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Check if enterprise has members or projects
$check_members = $db->prepare("SELECT COUNT(*) as count FROM enterprise_members WHERE enterprise_id = ? AND is_active = 1");
$check_members->bind_param("i", $enterprise_id);
$check_members->execute();
$member_count = $check_members->get_result()->fetch_assoc()['count'] ?? 0;

$check_projects = $db->prepare("SELECT COUNT(*) as count FROM enterprise_projects WHERE enterprise_id = ?");
$check_projects->bind_param("i", $enterprise_id);
$check_projects->execute();
$project_count = $check_projects->get_result()->fetch_assoc()['count'] ?? 0;

// Check if enterprise has transactions
$check_transactions = $db->prepare("SELECT COUNT(*) as count FROM enterprise_transactions WHERE enterprise_id = ?");
$check_transactions->bind_param("i", $enterprise_id);
$check_transactions->execute();
$transaction_count = $check_transactions->get_result()->fetch_assoc()['count'] ?? 0;

if ($member_count > 0 || $project_count > 0 || $transaction_count > 0) {
    $message = "Cannot delete '<strong>{$enterprise['enterprise_name']}</strong>'. It has:";
    if ($member_count > 0) $message .= " $member_count member(s),";
    if ($project_count > 0) $message .= " $project_count project(s),";
    if ($transaction_count > 0) $message .= " $transaction_count transaction(s)";
    $message = rtrim($message, ',') . '. Please delete these first.';
    
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = 'warning';
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Delete enterprise
$stmt = $db->prepare("DELETE FROM enterprises WHERE id = ?");
$stmt->bind_param("i", $enterprise_id);
$stmt->execute();

// Log audit
$audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
              VALUES (?, 'deleted_enterprise', 'enterprises', ?, ?, ?)";
$audit_stmt = $db->prepare($audit_sql);
$audit_stmt->bind_param("iiss", $auth->getUserId(), $enterprise_id, json_encode($enterprise), $_SERVER['REMOTE_ADDR']);
$audit_stmt->execute();

$_SESSION['flash_message'] = "Enterprise '<strong>{$enterprise['enterprise_name']}</strong>' deleted successfully.";
$_SESSION['flash_type'] = 'success';

header('Location: ' . BASE_URL . '/enterprises/index.php');
exit;
?>