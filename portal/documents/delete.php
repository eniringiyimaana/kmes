<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('documents.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/documents/index.php');
    exit;
}

CSRF::validateRequest();

$document_id = (int)($_POST['document_id'] ?? 0);

if (!$document_id) {
    header('Location: ' . BASE_URL . '/documents/index.php');
    exit;
}

// Get document info
$document = $db->query("SELECT title, file_path FROM documents WHERE id = $document_id")->fetch_assoc();

if ($document) {
    // Delete local file from server (external links have nothing on disk)
    if (!empty($document['file_path']) && preg_match('#^https?://#i', (string)$document['file_path']) !== 1 && file_exists(BASE_PATH . '/' . $document['file_path'])) {
        unlink(BASE_PATH . '/' . $document['file_path']);
    }
    
    // Delete from database
    $stmt = $db->prepare("DELETE FROM documents WHERE id = ?");
    $stmt->bind_param("i", $document_id);
    $stmt->execute();
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_document', 'documents', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $document_id, json_encode($document), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
    
    $_SESSION['flash_message'] = "Document '<strong>{$document['title']}</strong>' deleted successfully.";
    $_SESSION['flash_type'] = 'success';
}

header('Location: ' . BASE_URL . '/documents/index.php');
exit;
?>