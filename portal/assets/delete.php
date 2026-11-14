<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('assets.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/assets/index.php');
    exit;
}

CSRF::validateRequest();

$asset_id = (int)($_POST['asset_id'] ?? 0);

if (!$asset_id) {
    header('Location: ' . BASE_URL . '/assets/index.php');
    exit;
}

// Get asset info for audit
$asset = $db->query("SELECT asset_name, asset_number FROM assets WHERE id = $asset_id")->fetch_assoc();

if ($asset) {
    // Check if asset has maintenance records
    $check = $db->prepare("SELECT COUNT(*) as count FROM asset_maintenance WHERE asset_id = ?");
    $check->bind_param("i", $asset_id);
    $check->execute();
    $count = $check->get_result()->fetch_assoc()['count'] ?? 0;
    
    if ($count > 0) {
        $_SESSION['flash_message'] = "Cannot delete asset '<strong>{$asset['asset_name']}</strong>' as it has maintenance records.";
        $_SESSION['flash_type'] = 'warning';
    } else {
        $stmt = $db->prepare("DELETE FROM assets WHERE id = ?");
        $stmt->bind_param("i", $asset_id);
        $stmt->execute();
        
        // Log audit
        $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                      VALUES (?, 'deleted_asset', 'assets', ?, ?, ?)";
        $audit_stmt = $db->prepare($audit_sql);
        $audit_stmt->bind_param("iiss", $auth->getUserId(), $asset_id, json_encode($asset), $_SERVER['REMOTE_ADDR']);
        $audit_stmt->execute();
        
        $_SESSION['flash_message'] = "Asset '<strong>{$asset['asset_name']}</strong>' deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    }
}

header('Location: ' . BASE_URL . '/assets/index.php');
exit;
?>