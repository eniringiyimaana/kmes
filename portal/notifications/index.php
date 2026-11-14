<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

$db = Database::getInstance();

// ============================================================
// PERMISSION CHECK - View notifications (all users should have this)
// ============================================================
if (!$auth->hasPermission('notifications.view')) {
    // Try to auto-fix by adding the permission
    $perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'notifications.view'");
    if ($perm_check->num_rows === 0) {
        $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('notifications.view', 'View Notifications', 'notifications')");
        $perm_id = $db->lastInsertId();
        $db->query("INSERT INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id) ON DUPLICATE KEY UPDATE role_id = 1");
        $auth = new Auth();
        $auth->requireLogin();
        $user = $auth->getCurrentUser();
        
        if (!$auth->hasPermission('notifications.view')) {
            ob_start(); ?>
            <div class="bg-yellow-50 border border-yellow-200 p-6 rounded-lg text-center">
                <div class="text-4xl text-yellow-600 mb-3">⚠️</div>
                <h2 class="text-lg font-semibold text-yellow-800">Permission Issue</h2>
                <p class="text-yellow-700 mt-2">The notifications.view permission was not found. Please contact your administrator.</p>
                <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                    <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
                </a>
            </div>
            <?php
            $content = ob_get_clean();
            renderPage('Notifications', 'View and manage system notifications.', $content);
            exit;
        }
    } else {
        ob_start(); ?>
        <div class="bg-red-50 border border-red-200 p-6 rounded-lg text-center">
            <div class="text-4xl text-red-500 mb-3">🔒</div>
            <h2 class="text-lg font-semibold text-red-800">Access Denied</h2>
            <p class="text-red-700 mt-2">You don't have permission to view notifications. Please contact your administrator.</p>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
            </a>
        </div>
        <?php
        $content = ob_get_clean();
        renderPage('Notifications', 'View and manage system notifications.', $content);
        exit;
    }
}

// ============================================================
// MAIN NOTIFICATIONS LISTING
// ============================================================

$user_id = $auth->getUserId();
$search = sanitize($_GET['search'] ?? '');
$filter = sanitize($_GET['filter'] ?? ''); // 'unread', 'read', 'all'
$type_filter = sanitize($_GET['type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = ["user_id = ?"];
$params = [$user_id];
$types = 'i';

if ($search) {
    $where_conditions[] = "(title LIKE ? OR message LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

if ($filter === 'unread') {
    $where_conditions[] = "is_read = 0";
} elseif ($filter === 'read') {
    $where_conditions[] = "is_read = 1";
}

if ($type_filter) {
    $where_conditions[] = "notification_type = ?";
    $params[] = $type_filter;
    $types .= 's';
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM notifications $where_clause";
$count_stmt = $db->prepare($count_sql);
$count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get notifications
$sql = "SELECT n.*, u.first_name, u.last_name
        FROM notifications n
        LEFT JOIN users u ON n.user_id = u.id
        $where_clause
        ORDER BY n.is_read ASC, n.created_at DESC
        LIMIT ? OFFSET ?";
$all_params = array_merge($params, [$limit, $offset]);
$all_types = $types . 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($all_types, ...$all_params);
$stmt->execute();
$notifications = $stmt->get_result();

// Stats
$total_notifications = getCount('notifications', 'user_id = ' . (int)$user_id);
$unread_count = getCount('notifications', "user_id = " . (int)$user_id . " AND is_read = 0");
$read_count = getCount('notifications', "user_id = " . (int)$user_id . " AND is_read = 1");

// Notification types for filter
$notification_types = ['system', 'info', 'warning', 'success', 'error', 'announcement', 'meeting', 'finance', 'inventory', 'procurement'];

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

// Check permissions for actions
$can_send = $auth->hasPermission('notifications.create');
$can_delete = $auth->hasPermission('settings.manage') || $auth->hasPermission('notifications.delete');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-bell"></i> Notifications</h1>
        <p class="text-gray-500 text-sm">View and manage your system notifications.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <?php if ($can_send): ?>
        <a href="<?php echo BASE_URL; ?>/notifications/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-plus-circle"></i> Send Notification
        </a>
        <?php endif; ?>
        <form method="POST" action="<?php echo BASE_URL; ?>/notifications/mark_read.php" class="inline">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="action" value="mark_all_read">
            <input type="hidden" name="redirect" value="index.php">
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition" <?php echo $unread_count == 0 ? 'disabled' : ''; ?>>
                <i class="fa-solid fa-check-double"></i> Mark All Read
            </button>
        </form>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_notifications); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Unread</p>
        <p class="text-2xl font-bold text-red-600"><?php echo number_format($unread_count); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Read</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($read_count); ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by title or message..."
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="filter" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Notifications</option>
            <option value="unread" <?php echo $filter === 'unread' ? 'selected' : ''; ?>>Unread Only</option>
            <option value="read" <?php echo $filter === 'read' ? 'selected' : ''; ?>>Read Only</option>
        </select>
        <select name="type" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Types</option>
            <?php foreach ($notification_types as $t): ?>
            <option value="<?php echo $t; ?>" <?php echo $type_filter === $t ? 'selected' : ''; ?>>
                <?php echo ucfirst($t); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/notifications/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Notifications List -->
<?php if ($notifications->num_rows === 0): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-bell-slash text-4xl block mb-2 text-gray-300"></i>
    <p>No notifications found.</p>
    <?php if ($can_send): ?>
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/notifications/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
            <i class="fa-solid fa-plus-circle"></i> Send First Notification
        </a>
    </div>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="space-y-3">
    <?php while ($notif = $notifications->fetch_assoc()): ?>
    <div class="bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md transition flex items-start gap-3 <?php echo $notif['is_read'] == 1 ? '' : 'border-l-4 border-l-blue-500 bg-blue-50/30'; ?>">
        <div class="flex-shrink-0 mt-1">
            <?php
            $notif_icons = [
                'system' => 'fa-cog',
                'info' => 'fa-info-circle',
                'warning' => 'fa-triangle-exclamation',
                'success' => 'fa-check-circle',
                'error' => 'fa-circle-xmark',
                'announcement' => 'fa-bullhorn',
                'meeting' => 'fa-users',
                'finance' => 'fa-piggy-bank',
                'inventory' => 'fa-boxes',
                'procurement' => 'fa-shopping-cart',
            ];
            $icon = $notif_icons[$notif['notification_type']] ?? 'fa-bell';
            ?>
            <i class="fa-solid <?php echo $icon; ?> text-lg <?php echo $notif['is_read'] == 1 ? 'text-gray-400' : 'text-blue-600'; ?>"></i>
        </div>
        <div class="flex-1 min-w-0">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-gray-800 <?php echo $notif['is_read'] == 1 ? '' : 'font-bold'; ?>">
                        <?php echo htmlspecialchars($notif['title']); ?>
                    </h3>
                    <p class="text-sm text-gray-600 mt-1 line-clamp-2"><?php echo htmlspecialchars(truncateText($notif['message'], 120)); ?></p>
                    <div class="flex flex-wrap gap-3 mt-2 text-xs text-gray-500">
                        <span class="px-2 py-0.5 bg-gray-100 rounded"><?php echo ucfirst($notif['notification_type'] ?? 'system'); ?></span>
                        <span><i class="fa-regular fa-clock"></i> <?php echo timeAgo($notif['created_at']); ?></span>
                        <?php if ($notif['reference_type'] && $notif['reference_id']): ?>
                        <span><i class="fa-solid fa-link"></i> Reference: <?php echo htmlspecialchars($notif['reference_type']) . ' #' . $notif['reference_id']; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex gap-1 flex-shrink-0 ml-3">
                    <?php if ($notif['is_read'] == 1): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>/notifications/mark_read.php" class="inline">
                        <?php echo CSRF::getTokenField(); ?>
                        <input type="hidden" name="notification_id" value="<?php echo $notif['id']; ?>">
                        <input type="hidden" name="action" value="mark_unread">
                        <input type="hidden" name="redirect" value="index.php<?php echo $filter || $type_filter || $search ? '?'.http_build_query(array_filter($_GET)) : ''; ?>">
                        <button type="submit" class="text-gray-500 hover:text-gray-800 text-xs" title="Mark as unread">
                            <i class="fa-solid fa-envelope"></i>
                        </button>
                    </form>
                    <?php else: ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>/notifications/mark_read.php" class="inline">
                        <?php echo CSRF::getTokenField(); ?>
                        <input type="hidden" name="notification_id" value="<?php echo $notif['id']; ?>">
                        <input type="hidden" name="action" value="mark_read">
                        <input type="hidden" name="redirect" value="index.php<?php echo $filter || $type_filter || $search ? '?'.http_build_query(array_filter($_GET)) : ''; ?>">
                        <button type="submit" class="text-blue-600 hover:text-blue-800 text-xs" title="Mark as read">
                            <i class="fa-solid fa-envelope-open"></i>
                        </button>
                    </form>
                    <?php endif; ?>
                    <a href="<?php echo BASE_URL; ?>/notifications/view.php?id=<?php echo $notif['id']; ?>" class="text-blue-600 hover:text-blue-800 text-xs" title="View">
                        <i class="fa-regular fa-eye"></i>
                    </a>
                    <?php if ($can_delete): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>/notifications/delete.php" class="inline">
                        <?php echo CSRF::getTokenField(); ?>
                        <input type="hidden" name="notification_id" value="<?php echo $notif['id']; ?>">
                        <input type="hidden" name="redirect" value="index.php<?php echo $filter || $type_filter || $search ? '?'.http_build_query(array_filter($_GET)) : ''; ?>">
                        <button type="submit" class="text-red-600 hover:text-red-800 text-xs" title="Delete" onclick="return confirm('Delete this notification?');">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="flex flex-wrap items-center justify-between gap-2 mt-4">
    <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
    <div class="flex gap-1 flex-wrap">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter ? '&filter=' . urlencode($filter) : ''; ?><?php echo $type_filter ? '&type=' . urlencode($type_filter) : ''; ?>"
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        for ($i = $start_page; $i <= $end_page; $i++):
        ?>
        <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter ? '&filter=' . urlencode($filter) : ''; ?><?php echo $type_filter ? '&type=' . urlencode($type_filter) : ''; ?>"
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter ? '&filter=' . urlencode($filter) : ''; ?><?php echo $type_filter ? '&type=' . urlencode($type_filter) : ''; ?>"
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<script>
function confirmDelete() {
    return confirm('Delete this notification? This action cannot be undone.');
}
</script>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>

<?php
$content = ob_get_clean();
renderPage('Notifications', 'View and manage system notifications.', $content);
?>