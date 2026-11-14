<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('customers.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/customers/index.php');
    exit;
}

CSRF::validateRequest();

$customer_id = (int)($_POST['customer_id'] ?? 0);

if (!$customer_id) {
    header('Location: ' . BASE_URL . '/customers/index.php');
    exit;
}

// Get customer info for audit
$customer = $db->query("SELECT id, name, customer_number FROM customers WHERE id = $customer_id")->fetch_assoc();

if ($customer) {
    // Check if customer has jobs
    $check = $db->prepare("SELECT COUNT(*) as count FROM jobs WHERE customer_id = ?");
    $check->bind_param("i", $customer_id);
    $check->execute();
    $job_count = $check->get_result()->fetch_assoc()['count'] ?? 0;
    
    if ($job_count > 0) {
        // Customer has jobs - soft delete by deactivating
        $stmt = $db->prepare("UPDATE customers SET status = 'inactive' WHERE id = ?");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Customer '<strong>{$customer['name']}</strong>' has associated jobs. They have been deactivated instead.";
        $_SESSION['flash_type'] = 'warning';
    } else {
        // Hard delete
        $stmt = $db->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Customer '<strong>{$customer['name']}</strong>' deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    }
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_customer', 'customers', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $customer_id, json_encode($customer), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
}

header('Location: ' . BASE_URL . '/customers/index.php');
exit;
?>