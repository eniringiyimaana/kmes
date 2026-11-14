<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('training.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

CSRF::validateRequest();

$course_id = (int)($_POST['course_id'] ?? 0);

if (!$course_id) {
    $_SESSION['flash_message'] = 'Invalid course.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

// Get course info for audit
$course = $db->query("SELECT course_code, course_name FROM training_courses WHERE id = $course_id")->fetch_assoc();

if (!$course) {
    $_SESSION['flash_message'] = 'Course not found.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

// Check if course has sessions
$session_check = $db->query("SELECT COUNT(*) as count FROM training_sessions WHERE course_id = $course_id");
$session_count = $session_check->fetch_assoc()['count'] ?? 0;

if ($session_count > 0) {
    // Check if sessions have registrations
    $reg_check = $db->query("
        SELECT COUNT(*) as count 
        FROM training_registrations tr 
        JOIN training_sessions ts ON tr.session_id = ts.id 
        WHERE ts.course_id = $course_id
    ");
    $reg_count = $reg_check->fetch_assoc()['count'] ?? 0;
    
    if ($reg_count > 0) {
        $_SESSION['flash_message'] = "Cannot delete '<strong>{$course['course_name']}</strong>'. It has $session_count session(s) with $reg_count registration(s).";
        $_SESSION['flash_type'] = 'warning';
        header('Location: ' . BASE_URL . '/training/index.php');
        exit;
    }
    
    // Delete sessions first (they'll cascade to registrations)
    $stmt = $db->prepare("DELETE FROM training_sessions WHERE course_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
}

// Delete the course
$stmt = $db->prepare("DELETE FROM training_courses WHERE id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();

// Log audit
$audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address) 
              VALUES (?, 'deleted_training_course', 'training', ?, ?, ?)";
$audit_stmt = $db->prepare($audit_sql);
$audit_stmt->bind_param("iiss", $auth->getUserId(), $course_id, json_encode($course), $_SERVER['REMOTE_ADDR']);
$audit_stmt->execute();

$_SESSION['flash_message'] = "Course '<strong>{$course['course_name']}</strong>' deleted successfully.";
$_SESSION['flash_type'] = 'success';

header('Location: ' . BASE_URL . '/training/index.php');
exit;