<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

$db = Database::getInstance();
$user_id = $auth->getUserId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['id'])) {
    header('Location: ' . BASE_URL . '/messages/index.php');
    exit;
}

$message_id = (int)($_GET['id'] ?? $_POST['message_id'] ?? 0);
$return_to = sanitize($_GET['return'] ?? 'index.php');

if (!$message_id) {
    header('Location: ' . BASE_URL . '/messages/' . $return_to);
    exit;
}

// Check if user is sender or recipient
$check = $db->prepare("SELECT sender_id, recipient_id FROM messages WHERE id = ?");
$check->bind_param("i", $message_id);
$check->execute();
$msg = $check->get_result()->fetch_assoc();

if (!$msg) {
    header('Location: ' . BASE_URL . '/messages/' . $return_to);
    exit;
}

// Determine which flag to set
if ($msg['sender_id'] == $user_id) {
    $stmt = $db->prepare("UPDATE messages SET is_deleted_by_sender = 1 WHERE id = ?");
} else if ($msg['recipient_id'] == $user_id) {
    $stmt = $db->prepare("UPDATE messages SET is_deleted_by_recipient = 1 WHERE id = ?");
} else {
    header('Location: ' . BASE_URL . '/messages/' . $return_to);
    exit;
}

$stmt->bind_param("i", $message_id);
$stmt->execute();

$_SESSION['flash_message'] = "Message deleted successfully.";
$_SESSION['flash_type'] = 'success';

header('Location: ' . BASE_URL . '/messages/' . $return_to);
exit;
?>