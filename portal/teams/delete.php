<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('teams.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/teams/index.php');
    exit;
}

CSRF::validateRequest();

$team_id = (int)($_POST['team_id'] ?? 0);

if (!$team_id) {
    header('Location: ' . BASE_URL . '/teams/index.php');
    exit;
}

// Get team info for audit
$team = $db->query("SELECT team_name FROM teams WHERE id = $team_id")->fetch_assoc();

if ($team) {
    // Check if team is in use
    $check = $db->prepare("SELECT COUNT(*) as count FROM jobs WHERE team_id = ?");
    $check->bind_param("i", $team_id);
    $check->execute();
    $count = $check->get_result()->fetch_assoc()['count'] ?? 0;
    
    if ($count > 0) {
        // Team is in use - soft delete by deactivating
        $stmt = $db->prepare("UPDATE teams SET status = 'inactive' WHERE id = ?");
        $stmt->bind_param("i", $team_id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Team '<strong>{$team['team_name']}</strong>' is in use. It has been deactivated instead.";
        $_SESSION['flash_type'] = 'warning';
    } else {
        // Hard delete (cascade will handle team_members)
        $stmt = $db->prepare("DELETE FROM teams WHERE id = ?");
        $stmt->bind_param("i", $team_id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Team '<strong>{$team['team_name']}</strong>' deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    }
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_team', 'teams', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $team_id, json_encode($team), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
}

header('Location: ' . BASE_URL . '/teams/index.php');
exit;
?>