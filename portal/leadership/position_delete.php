<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('leadership.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/leadership/positions.php');
    exit;
}

CSRF::validateRequest();

$position_id = (int)($_POST['position_id'] ?? 0);

if (!$position_id) {
    header('Location: ' . BASE_URL . '/leadership/positions.php');
    exit;
}

// Check if position has assignments
$check = $db->prepare("SELECT COUNT(*) as count FROM leadership_assignments WHERE position_id = ? AND status = 'active'");
$check->bind_param("i", $position_id);
$check->execute();
$count = $check->get_result()->fetch_assoc()['count'] ?? 0;

if ($count > 0) {
    // Deactivate instead of delete
    $stmt = $db->prepare("UPDATE leadership_positions SET is_active = 0 WHERE id = ?");
    $stmt->bind_param("i", $position_id);
    $stmt->execute();
    
    $_SESSION['flash_message'] = "Position has active assignments. It has been deactivated instead.";
    $_SESSION['flash_type'] = 'warning';
} else {
    $stmt = $db->prepare("DELETE FROM leadership_positions WHERE id = ?");
    $stmt->bind_param("i", $position_id);
    $stmt->execute();
    
    $_SESSION['flash_message'] = "Position deleted successfully.";
    $_SESSION['flash_type'] = 'success';
}

header('Location: ' . BASE_URL . '/leadership/positions.php');
exit;
?>