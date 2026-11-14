<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

$db = Database::getInstance();
$user_id = $auth->getUserId();

// ============================================================
// GET PARAMETERS
// ============================================================
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// ============================================================
// BUILD QUERY
// ============================================================
$where_conditions = [
    "m.sender_id = ?",
    "m.is_deleted_by_sender = 0"
];
$params = [$user_id];
$types = 'i';

if ($search) {
    $where_conditions[] = "(m.subject LIKE ? OR m.message LIKE ? OR CONCAT(recipient.first_name, ' ', recipient.last_name) LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

$where = 'WHERE ' . implode(' AND ', $where_conditions);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM messages m
              LEFT JOIN users recipient ON m.recipient_id = recipient.id
              $where";
$count_stmt = $db->prepare($count_sql);
$count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get sent messages
$sql = "SELECT m.*, 
               CONCAT(recipient.first_name, ' ', recipient.last_name) as recipient_name,
               recipient.username as recipient_username
        FROM messages m
        LEFT JOIN users recipient ON m.recipient_id = recipient.id
        $where
        ORDER BY m.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$messages = $stmt->get_result();

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-paper-plane"></i> Sent Messages</h1>
        <p class="text-gray-500 text-sm">View messages you've sent</p>
    </div>
    <div class="flex gap-2">
        <a href="<?php echo BASE_URL; ?>/messages/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-inbox"></i> Inbox
        </a>
        <a href="<?php echo BASE_URL; ?>/messages/compose.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-pen"></i> Compose
        </a>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Search -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by subject, message, or recipient..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-search"></i> Search
        </button>
        <a href="<?php echo BASE_URL; ?>/messages/sent.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Messages List -->
<?php if ($messages->num_rows === 0): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-paper-plane text-4xl block mb-2 text-gray-300"></i>
    <p>No sent messages found.</p>
</div>
<?php endif; ?>

<?php while ($msg = $messages->fetch_assoc()): ?>
<div class="bg-white rounded-lg border border-gray-200 mb-2 hover:shadow-md transition">
    <div class="flex flex-wrap items-center justify-between p-4">
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-700 flex items-center justify-center text-xs font-bold flex-shrink-0">
                        <?php echo getInitials($msg['recipient_name'] ?? 'U', ''); ?>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($msg['recipient_name'] ?? 'Unknown User'); ?></p>
                        <p class="text-xs text-gray-500"><?php echo timeAgo($msg['created_at']); ?></p>
                    </div>
                </div>
                <?php if ($msg['is_read']): ?>
                <span class="text-xs bg-green-100 text-green-600 px-2 py-0.5 rounded">Read</span>
                <?php else: ?>
                <span class="text-xs bg-yellow-100 text-yellow-600 px-2 py-0.5 rounded">Unread</span>
                <?php endif; ?>
            </div>
            <div class="mt-1 ml-11">
                <span class="text-gray-800 font-medium"><?php echo htmlspecialchars($msg['subject']); ?></span>
                <p class="text-sm text-gray-500 truncate"><?php echo htmlspecialchars(truncateText($msg['message'], 80)); ?></p>
            </div>
        </div>
        <div class="flex gap-2 flex-shrink-0 ml-4">
            <a href="<?php echo BASE_URL; ?>/messages/view.php?id=<?php echo $msg['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                <i class="fa-regular fa-eye"></i>
            </a>
            <a href="<?php echo BASE_URL; ?>/messages/delete.php?id=<?php echo $msg['id']; ?>" class="text-red-600 hover:text-red-800 text-sm" onclick="return confirm('Delete this message?')">
                <i class="fa-solid fa-trash-can"></i>
            </a>
        </div>
    </div>
</div>
<?php endwhile; ?>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="flex flex-wrap items-center justify-between gap-2 mt-4">
    <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
    <div class="flex gap-1 flex-wrap">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Sent Messages', 'View messages you\'ve sent', $content);
?>