<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

$db = Database::getInstance();
$user_id = $auth->getUserId();

if (!isset($_GET['id'])) {
    header('Location: ' . BASE_URL . '/messages/index.php');
    exit;
}

$message_id = (int)$_GET['id'];

if (!$message_id) {
    header('Location: ' . BASE_URL . '/messages/index.php');
    exit;
}

// Check if user is recipient
$check = $db->prepare("SELECT id FROM messages WHERE id = ? AND recipient_id = ?");
$check->bind_param("ii", $message_id, $user_id);
$check->execute();
if ($check->get_result()->num_rows === 0) {
    header('Location: ' . BASE_URL . '/messages/index.php');
    exit;
}

$stmt = $db->prepare("UPDATE messages SET is_archived = 1 WHERE id = ?");
$stmt->bind_param("i", $message_id);
$stmt->execute();

$_SESSION['flash_message'] = "Message archived successfully.";
$_SESSION['flash_type'] = 'success';

header('Location: ' . BASE_URL . '/messages/index.php');
exit;
?>