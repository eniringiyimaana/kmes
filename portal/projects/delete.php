<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('projects.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/projects/index.php');
    exit;
}

CSRF::validateRequest();

$project_id = (int)($_POST['project_id'] ?? 0);

if (!$project_id) {
    header('Location: ' . BASE_URL . '/projects/index.php');
    exit;
}

// Get project info for audit
$project = $db->query("SELECT project_code, project_name FROM projects WHERE id = $project_id")->fetch_assoc();

if ($project) {
    // Check if project has activities or members
    $check_activities = $db->prepare("SELECT COUNT(*) as count FROM project_activities WHERE project_id = ?");
    $check_activities->bind_param("i", $project_id);
    $check_activities->execute();
    $activities_count = $check_activities->get_result()->fetch_assoc()['count'] ?? 0;
    
    $check_members = $db->prepare("SELECT COUNT(*) as count FROM project_members WHERE project_id = ?");
    $check_members->bind_param("i", $project_id);
    $check_members->execute();
    $members_count = $check_members->get_result()->fetch_assoc()['count'] ?? 0;
    
    if ($activities_count > 0 || $members_count > 0) {
        // Project has data - soft delete by closing
        $stmt = $db->prepare("UPDATE projects SET status = 'closed' WHERE id = ?");
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Project '<strong>{$project['project_name']}</strong>' has associated data. It has been closed instead.";
        $_SESSION['flash_type'] = 'warning';
    } else {
        // Hard delete
        $stmt = $db->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Project '<strong>{$project['project_name']}</strong>' deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    }
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_organization_project', 'projects', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $project_id, json_encode($project), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
}

header('Location: ' . BASE_URL . '/projects/index.php');
exit;
?>