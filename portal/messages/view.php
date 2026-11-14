<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

$db = Database::getInstance();
$user_id = $auth->getUserId();
$message_id = (int)($_GET['id'] ?? 0);

if (!$message_id) {
    header('Location: ' . BASE_URL . '/messages/index.php');
    exit;
}

// Get message details
$sql = "SELECT m.*, 
               CONCAT(sender.first_name, ' ', sender.last_name) as sender_name,
               sender.username as sender_username,
               CONCAT(recipient.first_name, ' ', recipient.last_name) as recipient_name,
               recipient.username as recipient_username
        FROM messages m
        LEFT JOIN users sender ON m.sender_id = sender.id
        LEFT JOIN users recipient ON m.recipient_id = recipient.id
        WHERE m.id = ? AND (m.recipient_id = ? OR m.sender_id = ?)";
$stmt = $db->prepare($sql);
$stmt->bind_param("iii", $message_id, $user_id, $user_id);
$stmt->execute();
$message = $stmt->get_result()->fetch_assoc();

if (!$message) {
    $_SESSION['flash_message'] = "Message not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/messages/index.php');
    exit;
}

// Mark as read if recipient
if ($message['recipient_id'] == $user_id && !$message['is_read']) {
    $stmt = $db->prepare("UPDATE messages SET is_read = 1, read_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $message_id);
    $stmt->execute();
}

// Get thread (replies)
$thread_sql = "SELECT m.*, 
                      CONCAT(sender.first_name, ' ', sender.last_name) as sender_name,
                      sender.username as sender_username
               FROM messages m
               LEFT JOIN users sender ON m.sender_id = sender.id
               WHERE m.parent_id = ? OR m.id = ?
               ORDER BY m.created_at ASC";
$thread_stmt = $db->prepare($thread_sql);
$thread_stmt->bind_param("ii", $message_id, $message_id);
$thread_stmt->execute();
$thread = $thread_stmt->get_result();

$can_reply = $message['recipient_id'] == $user_id || $message['sender_id'] == $user_id;

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>

<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/messages/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Inbox
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Message Thread -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <?php $first = true; while ($msg = $thread->fetch_assoc()): 
        $is_own = $msg['sender_id'] == $user_id;
        $is_parent = $msg['id'] == $message_id;
    ?>
    <div class="p-6 <?php echo !$first ? 'border-t border-gray-200' : ''; ?> <?php echo $is_parent ? 'bg-blue-50' : 'bg-gray-50'; ?>">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-full <?php echo $is_own ? 'bg-green-600' : 'bg-blue-600'; ?> text-white flex items-center justify-center font-bold flex-shrink-0">
                <?php echo getInitials($msg['sender_name'] ?? 'U', ''); ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($msg['sender_name'] ?? 'Unknown User'); ?></span>
                    <?php if ($is_own): ?>
                    <span class="text-xs bg-green-100 text-green-600 px-2 py-0.5 rounded">You</span>
                    <?php endif; ?>
                    <span class="text-xs text-gray-400">• <?php echo timeAgo($msg['created_at']); ?></span>
                </div>
                <?php if ($is_parent): ?>
                <h2 class="text-xl font-bold text-gray-800 mt-1"><?php echo htmlspecialchars($msg['subject']); ?></h2>
                <?php else: ?>
                <p class="text-sm text-gray-500">Re: <?php echo htmlspecialchars($msg['subject']); ?></p>
                <?php endif; ?>
                <div class="mt-3 text-gray-700 leading-relaxed whitespace-pre-wrap">
                    <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                </div>
                <?php if (!$is_parent && $msg['parent_id']): ?>
                <div class="mt-2 text-xs text-gray-400">
                    <a href="<?php echo BASE_URL; ?>/messages/view.php?id=<?php echo $msg['parent_id']; ?>" class="text-blue-600 hover:underline">View parent message</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php 
    $first = false;
    endwhile; 
    ?>
</div>

<!-- Actions -->
<div class="flex flex-wrap gap-3 mt-6">
    <?php if ($can_reply): ?>
    <a href="<?php echo BASE_URL; ?>/messages/reply.php?id=<?php echo $message_id; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium flex items-center gap-2">
        <i class="fa-solid fa-reply"></i> Reply
    </a>
    <?php endif; ?>
    <?php if (!$message['is_archived'] && $message['recipient_id'] == $user_id): ?>
    <a href="<?php echo BASE_URL; ?>/messages/archive.php?id=<?php echo $message_id; ?>" class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg font-medium flex items-center gap-2">
        <i class="fa-solid fa-archive"></i> Archive
    </a>
    <?php endif; ?>
    <a href="<?php echo BASE_URL; ?>/messages/delete.php?id=<?php echo $message_id; ?>" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-medium flex items-center gap-2" onclick="return confirm('Delete this message?')">
        <i class="fa-solid fa-trash-can"></i> Delete
    </a>
</div>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Message Details', 'View message details', $content);
?>