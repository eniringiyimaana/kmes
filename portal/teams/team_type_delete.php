<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/teams/team_types.php');
    exit;
}

CSRF::validateRequest();

$id = (int)($_POST['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/teams/team_types.php');
    exit;
}

$type = $db->query("SELECT type_name FROM team_types WHERE id = $id")->fetch_assoc();

if ($type) {
    // Check if type is in use
    $check = $db->prepare("SELECT COUNT(*) as count FROM teams WHERE team_type = (SELECT type_key FROM team_types WHERE id = ?)");
    $check->bind_param("i", $id);
    $check->execute();
    $count = $check->get_result()->fetch_assoc()['count'] ?? 0;
    
    if ($count > 0) {
        // Type is in use - soft delete by deactivating
        $stmt = $db->prepare("UPDATE team_types SET is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Team type '<strong>{$type['type_name']}</strong>' is in use. It has been deactivated instead.";
        $_SESSION['flash_type'] = 'warning';
    } else {
        // Hard delete
        $stmt = $db->prepare("DELETE FROM team_types WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Team type '<strong>{$type['type_name']}</strong>' deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    }
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_team_type', 'teams', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $id, json_encode($type), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
}

header('Location: ' . BASE_URL . '/teams/team_types.php');
exit;
?>