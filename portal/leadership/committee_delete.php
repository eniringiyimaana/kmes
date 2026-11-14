<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('leadership.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/leadership/committees.php');
    exit;
}

CSRF::validateRequest();

$committee_id = (int)($_POST['committee_id'] ?? 0);

if (!$committee_id) {
    header('Location: ' . BASE_URL . '/leadership/committees.php');
    exit;
}

// Check if committee has members
$check = $db->prepare("SELECT COUNT(*) as count FROM committee_members WHERE committee_id = ? AND is_active = 1");
$check->bind_param("i", $committee_id);
$check->execute();
$count = $check->get_result()->fetch_assoc()['count'] ?? 0;

if ($count > 0) {
    // Deactivate instead of delete
    $stmt = $db->prepare("UPDATE committees SET is_active = 0 WHERE id = ?");
    $stmt->bind_param("i", $committee_id);
    $stmt->execute();
    
    $_SESSION['flash_message'] = "Committee has active members. It has been deactivated instead.";
    $_SESSION['flash_type'] = 'warning';
} else {
    $stmt = $db->prepare("DELETE FROM committees WHERE id = ?");
    $stmt->bind_param("i", $committee_id);
    $stmt->execute();
    
    $_SESSION['flash_message'] = "Committee deleted successfully.";
    $_SESSION['flash_type'] = 'success';
}

header('Location: ' . BASE_URL . '/leadership/committees.php');
exit;
?>