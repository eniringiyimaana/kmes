<?php
// ============================================================
// REMOVED DEBUG CODE - These lines were removed:
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
// ============================================================

require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

$db = Database::getInstance();
$user_id = $auth->getUserId();

// ============================================================
// GET PARAMETERS
// ============================================================
$search = sanitize($_GET['search'] ?? '');
$filter = sanitize($_GET['filter'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// ============================================================
// BUILD QUERY
// ============================================================
$where_conditions = [
    "m.recipient_id = ?",
    "m.is_deleted_by_recipient = 0"
];
$params = [$user_id];
$types = 'i';

if ($search) {
    $where_conditions[] = "(m.subject LIKE ? OR m.message LIKE ? OR CONCAT(sender.first_name, ' ', sender.last_name) LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($filter === 'unread') {
    $where_conditions[] = "m.is_read = 0";
} elseif ($filter === 'archived') {
    $where_conditions[] = "m.is_archived = 1";
} elseif ($filter === 'read') {
    $where_conditions[] = "m.is_read = 1 AND m.is_archived = 0";
}

$where = 'WHERE ' . implode(' AND ', $where_conditions);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM messages m $where";
$count_stmt = $db->prepare($count_sql);
if ($count_stmt && !empty($params)) {
    $count_stmt->bind_param($types, ...$params);
    $count_stmt->execute();
    $total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
} else {
    $total = 0;
}
$total_pages = ceil($total / $limit);

// Get messages
$sql = "SELECT m.*, 
               CONCAT(sender.first_name, ' ', sender.last_name) as sender_name,
               sender.username as sender_username
        FROM messages m
        LEFT JOIN users sender ON m.sender_id = sender.id
        $where
        ORDER BY m.created_at DESC
        LIMIT ? OFFSET ?";

// Prepare parameters for the main query
$main_params = $params;
$main_params[] = $limit;
$main_params[] = $offset;
$main_types = $types . 'ii';

$stmt = $db->prepare($sql);
$messages = null;

if ($stmt) {
    // Bind all parameters including limit and offset
    if (!empty($main_params)) {
        $stmt->bind_param($main_types, ...$main_params);
    } else {
        $stmt->bind_param('ii', $limit, $offset);
    }
    $stmt->execute();
    $messages = $stmt->get_result();
} else {
    // Fallback if prepare fails
    $messages = null;
}

// Get counts - safe with error handling
$unread_count = 0;
$total_count = 0;
$sent_count = 0;

try {
    $unread_count = getCount('messages', "recipient_id = $user_id AND is_read = 0 AND is_deleted_by_recipient = 0");
} catch (Exception $e) {
    $unread_count = 0;
}
try {
    $total_count = getCount('messages', "recipient_id = $user_id AND is_deleted_by_recipient = 0");
} catch (Exception $e) {
    $total_count = 0;
}
try {
    $sent_count = getCount('messages', "sender_id = $user_id AND is_deleted_by_sender = 0");
} catch (Exception $e) {
    $sent_count = 0;
}

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-inbox"></i> Inbox</h1>
        <p class="text-gray-500 text-sm">Manage your internal messages</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a href="<?php echo BASE_URL; ?>/messages/compose.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-pen"></i> Compose
        </a>
        <a href="<?php echo BASE_URL; ?>/messages/sent.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-paper-plane"></i> Sent
        </a>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Messages</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_count); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Unread</p>
        <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($unread_count); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Sent</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($sent_count); ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by subject, message, or sender..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="filter" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Messages</option>
            <option value="unread" <?php echo $filter === 'unread' ? 'selected' : ''; ?>>Unread</option>
            <option value="read" <?php echo $filter === 'read' ? 'selected' : ''; ?>>Read</option>
            <option value="archived" <?php echo $filter === 'archived' ? 'selected' : ''; ?>>Archived</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/messages/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Messages List -->
<?php if (!$messages || $messages->num_rows === 0): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-inbox text-4xl block mb-2 text-gray-300"></i>
    <p>No messages found.</p>
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/messages/compose.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
            <i class="fa-solid fa-pen"></i> Compose New Message
        </a>
    </div>
</div>
<?php endif; ?>

<?php if ($messages): while ($msg = $messages->fetch_assoc()): 
    $is_unread = !$msg['is_read'];
    $is_archived = $msg['is_archived'];
?>
<div class="bg-white rounded-lg border border-gray-200 mb-2 hover:shadow-md transition <?php echo $is_unread ? 'border-l-4 border-l-blue-600' : ''; ?>">
    <div class="flex flex-wrap items-center justify-between p-4">
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-3">
                <?php if ($is_unread): ?>
                <span class="w-2 h-2 bg-blue-600 rounded-full flex-shrink-0"></span>
                <?php endif; ?>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-700 flex items-center justify-center text-xs font-bold flex-shrink-0">
                        <?php echo getInitials($msg['sender_name'] ?? 'U', ''); ?>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800 <?php echo $is_unread ? 'font-semibold' : ''; ?>">
                            <?php echo htmlspecialchars($msg['sender_name'] ?? 'Unknown User'); ?>
                        </p>
                        <p class="text-xs text-gray-500"><?php echo timeAgo($msg['created_at']); ?></p>
                    </div>
                </div>
                <?php if ($is_archived): ?>
                <span class="text-xs bg-gray-200 text-gray-600 px-2 py-0.5 rounded">Archived</span>
                <?php endif; ?>
            </div>
            <div class="mt-1 ml-11">
                <a href="<?php echo BASE_URL; ?>/messages/view.php?id=<?php echo $msg['id']; ?>" class="text-gray-800 hover:text-blue-600 <?php echo $is_unread ? 'font-semibold' : ''; ?>">
                    <?php echo htmlspecialchars($msg['subject']); ?>
                </a>
                <p class="text-sm text-gray-500 truncate"><?php echo htmlspecialchars(truncateText($msg['message'], 80)); ?></p>
            </div>
        </div>
        <div class="flex gap-2 flex-shrink-0 ml-4">
            <a href="<?php echo BASE_URL; ?>/messages/view.php?id=<?php echo $msg['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm" title="View">
                <i class="fa-regular fa-eye"></i>
            </a>
            <a href="<?php echo BASE_URL; ?>/messages/reply.php?id=<?php echo $msg['id']; ?>" class="text-green-600 hover:text-green-800 text-sm" title="Reply">
                <i class="fa-solid fa-reply"></i>
            </a>
            <?php if (!$is_archived): ?>
            <a href="<?php echo BASE_URL; ?>/messages/archive.php?id=<?php echo $msg['id']; ?>" class="text-gray-600 hover:text-gray-800 text-sm" title="Archive" onclick="return confirm('Archive this message?')">
                <i class="fa-solid fa-archive"></i>
            </a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/messages/delete.php?id=<?php echo $msg['id']; ?>&return=index.php" class="text-red-600 hover:text-red-800 text-sm" title="Delete" onclick="return confirm('Delete this message?')">
                <i class="fa-solid fa-trash-can"></i>
            </a>
        </div>
    </div>
</div>
<?php endwhile; endif; ?>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="flex flex-wrap items-center justify-between gap-2 mt-4">
    <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
    <div class="flex gap-1 flex-wrap">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter ? '&filter=' . urlencode($filter) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?>
        <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter ? '&filter=' . urlencode($filter) : ''; ?>" 
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter ? '&filter=' . urlencode($filter) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Inbox', 'Manage your internal messages', $content);
?>