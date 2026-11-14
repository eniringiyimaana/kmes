<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('procurement.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/procurement/index.php');
    exit;
}

CSRF::validateRequest();

$request_id = (int)($_POST['request_id'] ?? 0);

if (!$request_id) {
    header('Location: ' . BASE_URL . '/procurement/index.php');
    exit;
}

// Get request info for audit
$request = $db->query("SELECT request_ref, title FROM procurement_requests WHERE id = $request_id")->fetch_assoc();

if ($request) {
    // Check if request is in a state that allows deletion
    $allowed_statuses = ['draft', 'submitted'];
    $status_check = $db->query("SELECT status FROM procurement_requests WHERE id = $request_id")->fetch_assoc();
    
    if (!in_array($status_check['status'], $allowed_statuses)) {
        $_SESSION['flash_message'] = "Cannot delete a request that is already reviewed, approved, or ordered.";
        $_SESSION['flash_type'] = 'warning';
        header('Location: ' . BASE_URL . '/procurement/view.php?id=' . $request_id);
        exit;
    }
    
    // Delete items first (cascade should handle this, but let's be safe)
    $db->query("DELETE FROM procurement_items WHERE request_id = $request_id");
    
    // Delete request
    $stmt = $db->prepare("DELETE FROM procurement_requests WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_procurement_request', 'procurement', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $request_id, json_encode($request), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
    
    $_SESSION['flash_message'] = "Procurement request deleted successfully.";
    $_SESSION['flash_type'] = 'success';
}

header('Location: ' . BASE_URL . '/procurement/index.php');
exit;
?>