<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: index.php');
    exit;
}

// Get current user ID - only allow viewing own notifications unless admin
$user_id = $auth->getUserId();
$is_admin = $auth->hasPermission('settings.manage');

if ($is_admin) {
    $row = $db->query("SELECT n.*, u.first_name, u.last_name, u.username
                       FROM notifications n
                       LEFT JOIN users u ON n.user_id = u.id
                       WHERE n.id = $id")->fetch_assoc();
} else {
    $stmt = $db->prepare("SELECT n.*, u.first_name, u.last_name, u.username
                          FROM notifications n
                          LEFT JOIN users u ON n.user_id = u.id
                          WHERE n.id = ? AND n.user_id = ?");
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
}

if (!$row) {
    header('Location: index.php');
    exit;
}

// Mark as read when viewing
if ($row['is_read'] == 0) {
    $mark_stmt = $db->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ?");
    $mark_stmt->bind_param("i", $id);
    $mark_stmt->execute();
    $row['is_read'] = 1;
    $row['read_at'] = date('Y-m-d H:i:s');
}

$can_delete = $is_admin;

// Get reference data if available
$reference_info = null;
if ($row['reference_type'] && $row['reference_id']) {
    $ref_table_map = [
        'announcement' => 'announcements',
        'meeting' => 'meetings',
        'member' => 'members',
        'finance' => 'financial_transactions',
        'inventory' => 'inventory_items',
        'job' => 'jobs',
        'loan' => 'loans',
    ];
    $ref_table = $ref_table_map[$row['reference_type']] ?? null;
    if ($ref_table) {
        $ref_row = $db->query("SELECT * FROM $ref_table WHERE id = " . (int)$row['reference_id'])->fetch_assoc();
        if ($ref_row) {
            $reference_info = $ref_row;
        }
    }
}

ob_start(); ?>

<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/notifications/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fa-solid fa-bell"></i> <?php echo htmlspecialchars($row['title']); ?>
            </h1>
            <p class="text-gray-500 text-sm">
                Notification Details
                <?php echo $row['is_read'] == 1 ? '<span class="mx-2">•</span><span class="text-green-600">Read</span>' : '<span class="mx-2">•</span><span class="text-red-600">Unread</span>'; ?>
            </p>
        </div>
    </div>
</div>

<?php
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);
?>
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Main Notification Content -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Notification Card -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <div class="flex items-start gap-4 mb-4">
                <?php
                $notif_icons = [
                    'system' => 'fa-cog', 'info' => 'fa-info-circle',
                    'warning' => 'fa-triangle-exclamation', 'success' => 'fa-check-circle',
                    'error' => 'fa-circle-xmark', 'announcement' => 'fa-bullhorn',
                    'meeting' => 'fa-users', 'finance' => 'fa-piggy-bank',
                    'inventory' => 'fa-boxes', 'procurement' => 'fa-shopping-cart',
                ];
                $icon = $notif_icons[$row['notification_type']] ?? 'fa-bell';
                $type_colors = [
                    'system' => 'blue', 'info' => 'blue',
                    'warning' => 'yellow', 'success' => 'green',
                    'error' => 'red', 'announcement' => 'purple',
                    'meeting' => 'indigo', 'finance' => 'emerald',
                    'inventory' => 'orange', 'procurement' => 'teal',
                ];
                $color = $type_colors[$row['notification_type']] ?? 'gray';
                ?>
                <div class="flex-shrink-0">
                    <div class="w-12 h-12 bg-<?php echo $color; ?>-100 rounded-full flex items-center justify-center">
                        <i class="fa-solid <?php echo $icon; ?> text-<?php echo $color; ?>-600 text-xl"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h2 class="text-xl font-semibold text-gray-800 mb-2"><?php echo htmlspecialchars($row['title']); ?></h2>
                    <span class="text-xs px-2 py-1 bg-gray-100 text-gray-600 rounded"><?php echo ucfirst($row['notification_type'] ?? 'system'); ?></span>
                </div>
            </div>
            <div class="prose max-w-none">
                <p class="text-gray-700 leading-relaxed whitespace-pre-wrap"><?php echo nl2br(htmlspecialchars($row['message'])); ?></p>
            </div>
        </div>

        <!-- Reference Info -->
        <?php if ($reference_info): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">
                <i class="fa-solid fa-link"></i> Related Record
            </h3>
            <table class="w-full">
                <tbody>
                    <?php foreach ($reference_info as $k => $v):
                        if ($v === null || $v === '') continue;
                        if (in_array($k, ['password', 'created_at', 'updated_at'])) continue;
                    ?>
                    <tr>
                        <th class="text-left py-2 text-sm font-medium text-gray-500"><?php echo ucfirst(str_replace('_', ' ', $k)); ?></th>
                        <td class="text-left py-2 text-sm text-gray-700"><?php echo htmlspecialchars(truncateText($v ?? '', 100)); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Actions -->
        <div class="flex gap-3">
            <?php if ($row['is_read'] == 1): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/notifications/mark_read.php" class="inline">
                <?php echo CSRF::getTokenField(); ?>
                <input type="hidden" name="notification_id" value="<?php echo $row['id']; ?>">
                <input type="hidden" name="action" value="mark_unread">
                <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg flex items-center gap-2 transition">
                    <i class="fa-solid fa-envelope"></i> Mark as Unread
                </button>
            </form>
            <?php else: ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/notifications/mark_read.php" class="inline">
                <?php echo CSRF::getTokenField(); ?>
                <input type="hidden" name="notification_id" value="<?php echo $row['id']; ?>">
                <input type="hidden" name="action" value="mark_read">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
                    <i class="fa-solid fa-check"></i> Mark as Read
                </button>
            </form>
            <?php endif; ?>

            <?php if ($can_delete): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/notifications/delete.php" class="inline">
                <?php echo CSRF::getTokenField(); ?>
                <input type="hidden" name="notification_id" value="<?php echo $row['id']; ?>">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition" onclick="return confirm('Delete this notification? This action cannot be undone.')">
                    <i class="fa-solid fa-trash-can"></i> Delete
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Sidebar: Notification Info -->
    <div class="space-y-6">
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Notification Info</h3>
            <table class="w-full text-sm">
                <tbody>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Notification ID</th>
                        <td class="text-left py-2 text-gray-700">#<?php echo $row['id']; ?></td>
                    </tr>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Recipient</th>
                        <td class="text-left py-2 text-gray-700">
                            <?php echo htmlspecialchars(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '') ?: ($row['username'] ?? 'Unknown User')); ?>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Type</th>
                        <td class="text-left py-2 text-gray-700"><?php echo ucfirst($row['notification_type'] ?? 'system'); ?></td>
                    </tr>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Status</th>
                        <td class="text-left py-2">
                            <?php if ($row['is_read'] == 1): ?>
                                <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">Read</span>
                            <?php else: ?>
                                <span class="px-2 py-1 text-xs bg-red-100 text-red-800 rounded-full">Unread</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Created</th>
                        <td class="text-left py-2 text-gray-700"><?php echo formatDate($row['created_at'], 'M j, Y g:i A'); ?></td>
                    </tr>
                    <?php if ($row['read_at']): ?>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Read At</th>
                        <td class="text-left py-2 text-gray-700"><?php echo formatDate($row['read_at'], 'M j, Y g:i A'); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($row['reference_type']): ?>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Reference</th>
                        <td class="text-left py-2 text-gray-700"><?php echo ucfirst($row['reference_type']) . ' #' . $row['reference_id']; ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('View Notification', 'Notification details for ' . ($row['title'] ?? ''), $content);
?>
