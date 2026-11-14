<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/jobs/service_types.php');
    exit;
}

CSRF::validateRequest();

$id = (int)($_POST['id'] ?? 0);
$current = (int)($_POST['current'] ?? 0);
$new = $current ? 0 : 1;

if ($id) {
    $stmt = $db->prepare("UPDATE service_types SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $new, $id);
    $stmt->execute();
}

header('Location: ' . BASE_URL . '/jobs/service_types.php');
exit;
?>