<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('jobs.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/jobs/index.php');
    exit;
}

CSRF::validateRequest();

$job_id = (int)($_POST['job_id'] ?? 0);

if (!$job_id) {
    header('Location: ' . BASE_URL . '/jobs/index.php');
    exit;
}

// Get job info for audit
$job = $db->query("SELECT job_number FROM jobs WHERE id = $job_id")->fetch_assoc();

if ($job) {
    // Delete job (cascade will handle job_members and job_attendance)
    $stmt = $db->prepare("DELETE FROM jobs WHERE id = ?");
    $stmt->bind_param("i", $job_id);
    $stmt->execute();
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
                  VALUES (?, 'deleted_job', 'jobs', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $job_id, json_encode($job), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
    
    $_SESSION['flash_message'] = "Job deleted successfully.";
    $_SESSION['flash_type'] = 'success';
}

header('Location: ' . BASE_URL . '/jobs/index.php');
exit;