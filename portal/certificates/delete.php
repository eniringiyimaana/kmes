<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('certificates.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/certificates/index.php');
    exit;
}

CSRF::validateRequest();

$certificate_id = (int)($_POST['certificate_id'] ?? 0);

if (!$certificate_id) {
    header('Location: ' . BASE_URL . '/certificates/index.php');
    exit;
}

// Get certificate info for audit
$certificate = $db->query("SELECT certificate_number FROM certificates WHERE id = $certificate_id")->fetch_assoc();

if ($certificate) {
    // Delete certificate
    $stmt = $db->prepare("DELETE FROM certificates WHERE id = ?");
    $stmt->bind_param("i", $certificate_id);
    $stmt->execute();
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_certificate', 'certificates', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $certificate_id, json_encode($certificate), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
    
    $_SESSION['flash_message'] = "Certificate '<strong>{$certificate['certificate_number']}</strong>' deleted successfully.";
    $_SESSION['flash_type'] = 'success';
}

header('Location: ' . BASE_URL . '/certificates/index.php');
exit;
?>