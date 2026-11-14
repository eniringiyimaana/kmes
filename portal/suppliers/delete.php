<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('suppliers.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/suppliers/index.php');
    exit;
}

CSRF::validateRequest();

$supplier_id = (int)($_POST['supplier_id'] ?? 0);

if (!$supplier_id) {
    header('Location: ' . BASE_URL . '/suppliers/index.php');
    exit;
}

// Get supplier info for audit
$supplier = $db->query("SELECT id, name FROM suppliers WHERE id = $supplier_id")->fetch_assoc();

if ($supplier) {
    // Check if supplier has procurement requests
    $check = $db->prepare("SELECT COUNT(*) as count FROM procurement_requests WHERE supplier_id = ?");
    $check->bind_param("i", $supplier_id);
    $check->execute();
    $count = $check->get_result()->fetch_assoc()['count'] ?? 0;
    
    if ($count > 0) {
        // Supplier has procurement requests - soft delete by deactivating
        $stmt = $db->prepare("UPDATE suppliers SET status = 'inactive' WHERE id = ?");
        $stmt->bind_param("i", $supplier_id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Supplier '<strong>{$supplier['name']}</strong>' has associated procurement requests. They have been deactivated instead.";
        $_SESSION['flash_type'] = 'warning';
    } else {
        // Hard delete
        $stmt = $db->prepare("DELETE FROM suppliers WHERE id = ?");
        $stmt->bind_param("i", $supplier_id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Supplier '<strong>{$supplier['name']}</strong>' deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    }
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_supplier', 'suppliers', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $supplier_id, json_encode($supplier), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
}

header('Location: ' . BASE_URL . '/suppliers/index.php');
exit;
?>