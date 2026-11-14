<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/skills/index.php');
    exit;
}

CSRF::validateRequest();

$skill_id = (int)($_POST['skill_id'] ?? 0);

if (!$skill_id) {
    header('Location: ' . BASE_URL . '/skills/index.php');
    exit;
}

// Get skill info for audit
$skill = $db->query("SELECT skill_name FROM skills WHERE id = $skill_id")->fetch_assoc();

if ($skill) {
    // Check if skill is in use
    $check = $db->prepare("SELECT COUNT(*) as count FROM member_skills WHERE skill_id = ?");
    $check->bind_param("i", $skill_id);
    $check->execute();
    $count = $check->get_result()->fetch_assoc()['count'] ?? 0;
    
    if ($count > 0) {
        // Skill is in use - soft delete by deactivating
        $stmt = $db->prepare("UPDATE skills SET is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $skill_id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Skill '<strong>{$skill['skill_name']}</strong>' is assigned to $count member(s). It has been deactivated instead.";
        $_SESSION['flash_type'] = 'warning';
    } else {
        // Hard delete
        $stmt = $db->prepare("DELETE FROM skills WHERE id = ?");
        $stmt->bind_param("i", $skill_id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Skill '<strong>{$skill['skill_name']}</strong>' deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    }
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_skill', 'skills', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $skill_id, json_encode($skill), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
}

header('Location: ' . BASE_URL . '/skills/index.php');
exit;
?>