<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

$db = Database::getInstance();
$message_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$message_id) {
    header('Location: ' . BASE_URL . '/messages/index.php');
    exit;
}

// Get original message
$sql = "SELECT m.*, CONCAT(sender.first_name, ' ', sender.last_name) as sender_name
        FROM messages m
        LEFT JOIN users sender ON m.sender_id = sender.id
        WHERE m.id = ? AND (m.recipient_id = ? OR m.sender_id = ?)";
$stmt = $db->prepare($sql);
$stmt->bind_param("iii", $message_id, $auth->getUserId(), $auth->getUserId());
$stmt->execute();
$original = $stmt->get_result()->fetch_assoc();

if (!$original) {
    header('Location: ' . BASE_URL . '/messages/index.php');
    exit;
}

// Determine recipient (the other person)
$recipient_id = ($original['sender_id'] == $auth->getUserId()) ? $original['recipient_id'] : $original['sender_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $message = sanitize($_POST['message'] ?? '');
    
    if (empty($message)) {
        $error = 'Message is required';
    } else {
        $subject = 'Re: ' . $original['subject'];
        $sql = "INSERT INTO messages (sender_id, recipient_id, subject, message, parent_id) VALUES (?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("iissi", $auth->getUserId(), $recipient_id, $subject, $message, $message_id);
        
        if ($stmt->execute()) {
            // Create notification
            $notif_sql = "INSERT INTO notifications (user_id, title, message, notification_type, reference_type, reference_id) 
                          VALUES (?, ?, ?, 'message', 'message', ?)";
            $notif_stmt = $db->prepare($notif_sql);
            $user = $auth->getCurrentUser();
            $notif_title = 'Reply from ' . ($user['first_name'] ?? 'User');
            $notif_stmt->bind_param("issi", $recipient_id, $notif_title, $subject, $db->lastInsertId());
            $notif_stmt->execute();
            
            $_SESSION['flash_message'] = "Reply sent successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/messages/view.php?id=' . $message_id);
            exit;
        } else {
            $error = 'Database error: ' . $db->getConnection()->error;
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/messages/view.php?id=<?php echo $message_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Message
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-reply"></i> Reply to Message</h1>
    <p class="text-gray-500 text-sm">Re: <?php echo htmlspecialchars($original['subject']); ?></p>
</div>

<div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-4">
    <p class="text-sm text-gray-600">
        <strong>Original message from <?php echo htmlspecialchars($original['sender_name'] ?? 'Unknown User'); ?>:</strong>
    </p>
    <p class="text-sm text-gray-500 mt-1"><?php echo nl2br(htmlspecialchars(truncateText($original['message'], 200))); ?></p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-group">
        <label class="form-label">Your Reply *</label>
        <textarea name="message" rows="6" class="form-control" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-paper-plane"></i> Send Reply
        </button>
        <a href="<?php echo BASE_URL; ?>/messages/view.php?id=<?php echo $message_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
</style>

<?php
$content = ob_get_clean();
renderPage('Reply to Message', 'Reply to a message', $content);
?>