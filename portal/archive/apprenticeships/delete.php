<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('apprenticeships.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/apprenticeships/index.php');
    exit;
}

CSRF::validateRequest();

$apprenticeship_id = (int)($_POST['apprenticeship_id'] ?? 0);

if (!$apprenticeship_id) {
    $_SESSION['flash_message'] = 'Invalid apprenticeship.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/apprenticeships/index.php');
    exit;
}

// Get apprenticeship info for audit
$apprenticeship = $db->query("
    SELECT a.*, CONCAT(m.first_name, ' ', m.last_name) as apprentice_name 
    FROM apprenticeships a 
    LEFT JOIN members m ON a.apprentice_id = m.id 
    WHERE a.id = $apprenticeship_id
")->fetch_assoc();

if ($apprenticeship) {
    // Delete apprenticeship
    $stmt = $db->prepare("DELETE FROM apprenticeships WHERE id = ?");
    $stmt->bind_param("i", $apprenticeship_id);
    $stmt->execute();
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_apprenticeship', 'apprenticeships', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $apprenticeship_id, json_encode(['apprentice' => $apprenticeship['apprentice_name']]), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
    
    $_SESSION['flash_message'] = "Apprenticeship for '<strong>{$apprenticeship['apprentice_name']}</strong>' deleted successfully.";
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = 'Apprenticeship not found.';
    $_SESSION['flash_type'] = 'error';
}

header('Location: ' . BASE_URL . '/apprenticeships/index.php');
exit;
?>