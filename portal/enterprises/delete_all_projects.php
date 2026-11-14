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

// Get enterprise info
$enterprise = $db->query("SELECT id, enterprise_name FROM enterprises WHERE id = $enterprise_id")->fetch_assoc();

if (!$enterprise) {
    $_SESSION['flash_message'] = 'Enterprise not found.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Get project names for audit
$projects = $db->query("SELECT id, project_name FROM enterprise_projects WHERE enterprise_id = $enterprise_id");
$project_names = [];
while ($row = $projects->fetch_assoc()) {
    $project_names[] = $row['project_name'];
}

// Delete all projects
$stmt = $db->prepare("DELETE FROM enterprise_projects WHERE enterprise_id = ?");
$stmt->bind_param("i", $enterprise_id);
$stmt->execute();

$deleted_count = $db->affected_rows;

// Log audit
$audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
              VALUES (?, 'deleted_all_enterprise_projects', 'enterprises', ?, ?, ?)";
$audit_stmt = $db->prepare($audit_sql);
$audit_stmt->bind_param("iiss", $auth->getUserId(), $enterprise_id, json_encode(['projects' => $project_names, 'count' => $deleted_count]), $_SERVER['REMOTE_ADDR']);
$audit_stmt->execute();

$_SESSION['flash_message'] = "All $deleted_count project(s) deleted successfully from '<strong>{$enterprise['enterprise_name']}</strong>'.";
$_SESSION['flash_type'] = 'success';

header('Location: ' . BASE_URL . '/enterprises/view.php?id=' . $enterprise_id . '&tab=projects');
exit;
?>