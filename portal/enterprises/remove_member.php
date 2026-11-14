<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('enterprises.edit');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

CSRF::validateRequest();

$enterprise_id = (int)($_POST['enterprise_id'] ?? 0);
$member_id = (int)($_POST['member_id'] ?? 0);

if (!$enterprise_id || !$member_id) {
    $_SESSION['flash_message'] = 'Invalid request.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/enterprises/view.php?id=' . $enterprise_id);
    exit;
}

// Get member contribution to subtract from capital
$contribution_sql = "SELECT contribution FROM enterprise_members WHERE enterprise_id = ? AND member_id = ? AND is_active = 1";
$contribution_stmt = $db->prepare($contribution_sql);
$contribution_stmt->bind_param("ii", $enterprise_id, $member_id);
$contribution_stmt->execute();
$contrib = $contribution_stmt->get_result()->fetch_assoc();
$contribution_amount = $contrib['contribution'] ?? 0;

// Remove member (soft delete)
$sql = "UPDATE enterprise_members SET is_active = 0 WHERE enterprise_id = ? AND member_id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("ii", $enterprise_id, $member_id);

if ($stmt->execute()) {
    // Update enterprise current capital
    if ($contribution_amount > 0) {
        $update_capital = "UPDATE enterprises SET current_capital = current_capital - ? WHERE id = ?";
        $update_stmt = $db->prepare($update_capital);
        $update_stmt->bind_param("di", $contribution_amount, $enterprise_id);
        $update_stmt->execute();
    }
    
    $_SESSION['flash_message'] = "Member removed from enterprise successfully.";
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = 'Error removing member: ' . $db->getConnection()->error;
    $_SESSION['flash_type'] = 'error';
}

header('Location: ' . BASE_URL . '/enterprises/view.php?id=' . $enterprise_id . '&tab=members');
exit;
?>