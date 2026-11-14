<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

$db = Database::getInstance();
$error = '';

// Get users for dropdown (excluding current user)
$users = $db->query("SELECT id, username, CONCAT(first_name, ' ', last_name) as name FROM users WHERE status = 'active' AND id != " . $auth->getUserId() . " ORDER BY first_name");

// Check for reply (if parent_id is set)
$parent_id = (int)($_GET['reply_to'] ?? 0);
$parent_message = null;
$reply_subject = '';
$reply_recipient = 0;

if ($parent_id) {
    $stmt = $db->prepare("SELECT m.*, CONCAT(u.first_name, ' ', u.last_name) as sender_name FROM messages m LEFT JOIN users u ON m.sender_id = u.id WHERE m.id = ? AND m.recipient_id = ?");
    $stmt->bind_param("ii", $parent_id, $auth->getUserId());
    $stmt->execute();
    $parent_message = $stmt->get_result()->fetch_assoc();
    if ($parent_message) {
        $reply_subject = 'Re: ' . $parent_message['subject'];
        $reply_recipient = $parent_message['sender_id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $recipient_id = (int)($_POST['recipient_id'] ?? 0);
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $parent_id = (int)($_POST['parent_id'] ?? 0);
    
    $errors = [];
    if (!$recipient_id) $errors[] = 'Please select a recipient';
    if (empty($subject)) $errors[] = 'Subject is required';
    if (empty($message)) $errors[] = 'Message is required';
    
    if (empty($errors)) {
        // FIX: Only set parent_id if it's a valid message ID, otherwise use 0 for integer binding
        $final_parent_id = ($parent_id > 0) ? $parent_id : 0;
        
        $sql = "INSERT INTO messages (sender_id, recipient_id, subject, message, parent_id) VALUES (?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("iissi", $auth->getUserId(), $recipient_id, $subject, $message, $final_parent_id);
        
        if ($stmt->execute()) {
            // Create notification for recipient
            $notif_sql = "INSERT INTO notifications (user_id, title, message, notification_type, reference_type, reference_id) 
                          VALUES (?, ?, ?, 'message', 'message', ?)";
            $notif_stmt = $db->prepare($notif_sql);
            $notif_title = 'New Message from ' . ($auth->getCurrentUser()['first_name'] ?? 'User');
            $last_id = $db->lastInsertId();
            $notif_stmt->bind_param("issi", $recipient_id, $notif_title, $subject, $last_id);
            $notif_stmt->execute();
            
            $_SESSION['flash_message'] = "Message sent successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/messages/index.php');
            exit;
        } else {
            $error = 'Database error: ' . $db->getConnection()->error;
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/messages/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pen"></i> Compose Message</h1>
            <p class="text-gray-500 text-sm">Send a new internal message</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($parent_message): ?>
<div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-4">
    <p class="text-sm text-gray-600">
        <strong>Replying to:</strong> <?php echo htmlspecialchars($parent_message['sender_name']); ?>
    </p>
    <p class="text-sm text-gray-600 mt-1">
        <strong>Original Message:</strong><br>
        <span class="text-gray-500"><?php echo htmlspecialchars(truncateText($parent_message['message'], 150)); ?></span>
    </p>
</div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <input type="hidden" name="parent_id" value="<?php echo $parent_id; ?>">
    
    <div class="form-group">
        <label class="form-label">Recipient *</label>
        <select name="recipient_id" class="form-control" required>
            <option value="">Select Recipient</option>
            <?php while ($u = $users->fetch_assoc()): ?>
            <option value="<?php echo $u['id']; ?>" <?php echo ((int)($_POST['recipient_id'] ?? $reply_recipient)) === $u['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($u['name'] . ' (@' . $u['username'] . ')'); ?>
            </option>
            <?php endwhile; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label class="form-label">Subject *</label>
        <input type="text" name="subject" class="form-control" 
               value="<?php echo htmlspecialchars($_POST['subject'] ?? $reply_subject); ?>" required>
    </div>
    
    <div class="form-group">
        <label class="form-label">Message *</label>
        <textarea name="message" rows="8" class="form-control" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-paper-plane"></i> Send Message
        </button>
        <a href="<?php echo BASE_URL; ?>/messages/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Compose Message', 'Send a new internal message', $content);
?>