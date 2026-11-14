<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('enterprises.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

CSRF::validateRequest();

$project_id = (int)($_POST['project_id'] ?? 0);
$enterprise_id = (int)($_POST['enterprise_id'] ?? 0);

if (!$project_id) {
    $_SESSION['flash_message'] = 'Invalid project.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/enterprises/view.php?id=' . $enterprise_id . '&tab=projects');
    exit;
}

// Get project info
$project = $db->query("SELECT id, project_name FROM enterprise_projects WHERE id = $project_id AND enterprise_id = $enterprise_id")->fetch_assoc();

if (!$project) {
    $_SESSION['flash_message'] = 'Project not found.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/enterprises/view.php?id=' . $enterprise_id . '&tab=projects');
    exit;
}

// Delete project
$stmt = $db->prepare("DELETE FROM enterprise_projects WHERE id = ?");
$stmt->bind_param("i", $project_id);
$stmt->execute();

// Log audit
$audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
              VALUES (?, 'deleted_enterprise_project', 'enterprises', ?, ?, ?)";
$audit_stmt = $db->prepare($audit_sql);
$audit_stmt->bind_param("iiss", $auth->getUserId(), $project_id, json_encode($project), $_SERVER['REMOTE_ADDR']);
$audit_stmt->execute();

$_SESSION['flash_message'] = "Project '<strong>{$project['project_name']}</strong>' deleted successfully.";
$_SESSION['flash_type'] = 'success';

header('Location: ' . BASE_URL . '/enterprises/view.php?id=' . $enterprise_id . '&tab=projects');
exit;
?>