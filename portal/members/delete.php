<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

$auth = new Auth();
$auth->requirePermission('members.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/members/index.php');
    exit;
}

CSRF::validateRequest();

$member_id = (int)($_POST['member_id'] ?? 0);

if (!$member_id) {
    header('Location: ' . BASE_URL . '/members/index.php');
    exit;
}

// Check if member exists
$check_sql = "SELECT id, first_name, last_name, member_number FROM members WHERE id = ?";
$check_stmt = $db->prepare($check_sql);
$check_stmt->bind_param("i", $member_id);
$check_stmt->execute();
$member = $check_stmt->get_result()->fetch_assoc();

if (!$member) {
    header('Location: ' . BASE_URL . '/members/index.php');
    exit;
}

// Delete member (cascade will handle related records)
$sql = "DELETE FROM members WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();

// Log audit
$audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
              VALUES (?, 'deleted_member', 'members', ?, ?, ?)";
$audit_stmt = $db->prepare($audit_sql);
$audit_stmt->bind_param("iiss", $auth->getUserId(), $member_id, json_encode($member), $_SERVER['REMOTE_ADDR']);
$audit_stmt->execute();

$_SESSION['flash_message'] = "Member <strong>{$member['first_name']} {$member['last_name']}</strong> has been deleted.";
$_SESSION['flash_type'] = 'success';

header('Location: ' . BASE_URL . '/members/index.php');
exit;