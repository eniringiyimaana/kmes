<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// ============================================================
// PERMISSION CHECK
// ============================================================
if (!$auth->hasPermission('announcements.view')) {
    $perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'announcements.view'");
    if ($perm_check->num_rows === 0) {
        $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('announcements.view', 'View Announcements', 'announcements')");
        $perm_id = $db->lastInsertId();
        $db->query("INSERT INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id) ON DUPLICATE KEY UPDATE role_id = 1");
        $auth = new Auth();
        $auth->requireLogin();
        $user = $auth->getCurrentUser();
        
        if (!$auth->hasPermission('announcements.view')) {
            ob_start(); ?>
            <div class="bg-yellow-50 border border-yellow-200 p-6 rounded-lg text-center">
                <div class="text-4xl text-yellow-600 mb-3">⚠️</div>
                <h2 class="text-lg font-semibold text-yellow-800">Permission Issue</h2>
                <p class="text-yellow-700 mt-2">The announcements.view permission was not found. Please contact your administrator.</p>
                <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                    <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
                </a>
            </div>
            <?php
            $content = ob_get_clean();
            renderPage('Announcements', 'Create and manage organization-wide announcements.', $content);
            exit;
        }
    } else {
        ob_start(); ?>
        <div class="bg-red-50 border border-red-200 p-6 rounded-lg text-center">
            <div class="text-4xl text-red-500 mb-3">🔒</div>
            <h2 class="text-lg font-semibold text-red-800">Access Denied</h2>
            <p class="text-red-700 mt-2">You don't have permission to view announcements. Please contact your administrator.</p>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
            </a>
        </div>
        <?php
        $content = ob_get_clean();
        renderPage('Announcements', 'Create and manage organization-wide announcements.', $content);
        exit;
    }
}

// ============================================================
// MAIN ANNOUNCEMENTS LISTING
// ============================================================

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$type = sanitize($_GET['type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(title LIKE ? OR content LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
    $types .= 'ss';
}

if ($status) {
    $where_conditions[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($type) {
    $where_conditions[] = "announcement_type = ?";
    $params[] = $type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM announcements $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get announcements
$sql = "SELECT a.*, 
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name
        FROM announcements a
        LEFT JOIN users u ON a.created_by = u.id
        $where
        ORDER BY 
            CASE a.priority 
                WHEN 'urgent' THEN 1 
                WHEN 'high' THEN 2 
                WHEN 'medium' THEN 3 
                WHEN 'low' THEN 4 
            END ASC,
            a.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$announcements = $stmt->get_result();

// Stats
$total_announcements = getCount('announcements');
$published_announcements = getCount('announcements', "status = 'published'");
$draft_announcements = getCount('announcements', "status = 'draft'");
$archived_announcements = getCount('announcements', "status = 'archived'");

// Types for filter
$announcement_types = ['general', 'urgent', 'event', 'policy', 'update'];
$statuses = ['draft', 'published', 'archived'];

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('announcements.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('announcements.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('announcements.delete') || $auth->hasPermission('members.delete');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-bullhorn"></i> Announcements</h1>
        <p class="text-gray-500 text-sm">Create and manage organization-wide announcements.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/announcements/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-plus-circle"></i> Create Announcement
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_announcements); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Published</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($published_announcements); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Draft</p>
        <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($draft_announcements); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Archived</p>
        <p class="text-2xl font-bold text-gray-600"><?php echo number_format($archived_announcements); ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by title or content..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Status</option>
            <?php foreach ($statuses as $s): ?>
            <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>>
                <?php echo ucfirst($s); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="type" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Types</option>
            <?php foreach ($announcement_types as $t): ?>
            <option value="<?php echo $t; ?>" <?php echo $type === $t ? 'selected' : ''; ?>>
                <?php echo ucfirst($t); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/announcements/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Announcements Cards -->
<?php if ($announcements->num_rows === 0): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-bullhorn text-4xl block mb-2 text-gray-300"></i>
    No announcements found.
    <?php if ($can_create): ?>
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/announcements/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
            <i class="fa-solid fa-plus-circle"></i> Create First Announcement
        </a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="space-y-4">
    <?php while ($ann = $announcements->fetch_assoc()): 
        $priority_color = $ann['priority'] === 'urgent' ? 'red' : 
                         ($ann['priority'] === 'high' ? 'orange' : 
                         ($ann['priority'] === 'medium' ? 'yellow' : 'gray'));
        $priority_icon = $ann['priority'] === 'urgent' ? 'fa-circle-exclamation' : 
                         ($ann['priority'] === 'high' ? 'fa-arrow-up' : 
                         ($ann['priority'] === 'medium' ? 'fa-minus' : 'fa-arrow-down'));
    ?>
    <div class="bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md transition">
        <div class="flex items-start justify-between">
            <div class="flex-1">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <a href="<?php echo BASE_URL; ?>/announcements/view.php?id=<?php echo $ann['id']; ?>" 
                       class="text-lg font-semibold text-gray-800 hover:text-blue-600 hover:underline">
                        <?php echo htmlspecialchars($ann['title']); ?>
                    </a>
                    <span class="text-xs bg-<?php echo $priority_color; ?>-100 text-<?php echo $priority_color; ?>-600 px-2 py-0.5 rounded flex items-center gap-1">
                        <i class="fa-solid <?php echo $priority_icon; ?>"></i>
                        <?php echo ucfirst($ann['priority']); ?>
                    </span>
                    <?php echo getStatusBadge($ann['status']); ?>
                    <span class="text-xs bg-blue-100 text-blue-600 px-2 py-0.5 rounded">
                        <?php echo ucfirst($ann['announcement_type']); ?>
                    </span>
                </div>
                <p class="text-sm text-gray-600 mt-1 line-clamp-2"><?php echo htmlspecialchars(truncateText($ann['content'], 120)); ?></p>
                <div class="flex flex-wrap gap-3 mt-2 text-xs text-gray-500">
                    <span><i class="fa-regular fa-calendar"></i> <?php echo formatDate($ann['start_date']); ?></span>
                    <?php if ($ann['end_date']): ?>
                    <span><i class="fa-regular fa-calendar-check"></i> <?php echo formatDate($ann['end_date']); ?></span>
                    <?php endif; ?>
                    <span><i class="fa-regular fa-clock"></i> <?php echo timeAgo($ann['created_at']); ?></span>
                    <?php if ($ann['created_by_name']): ?>
                    <span><i class="fa-regular fa-user"></i> <?php echo htmlspecialchars($ann['created_by_name']); ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="flex flex-wrap gap-1 flex-shrink-0 ml-4">
                <a href="<?php echo BASE_URL; ?>/announcements/view.php?id=<?php echo $ann['id']; ?>" 
                   class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                    <i class="fa-regular fa-eye"></i>
                </a>
                <?php if ($can_edit): ?>
                <a href="<?php echo BASE_URL; ?>/announcements/edit.php?id=<?php echo $ann['id']; ?>" 
                   class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-pencil"></i>
                </a>
                <?php endif; ?>
                
                <!-- Publish/Unpublish/Archive Buttons -->
                <?php if ($can_edit): ?>
                    <?php if ($ann['status'] === 'draft'): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>/announcements/publish.php" class="inline">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="announcement_id" value="<?php echo $ann['id']; ?>">
                        <input type="hidden" name="action" value="publish">
                        <button type="submit" class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1">
                            <i class="fa-solid fa-check-circle"></i>
                        </button>
                    </form>
                    <?php endif; ?>
                    
                    <?php if ($ann['status'] === 'published'): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>/announcements/publish.php" class="inline">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="announcement_id" value="<?php echo $ann['id']; ?>">
                        <input type="hidden" name="action" value="unpublish">
                        <button type="submit" class="text-yellow-600 hover:text-yellow-800 text-sm flex items-center gap-1">
                            <i class="fa-solid fa-pause-circle"></i>
                        </button>
                    </form>
                    <form method="POST" action="<?php echo BASE_URL; ?>/announcements/publish.php" class="inline">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="announcement_id" value="<?php echo $ann['id']; ?>">
                        <input type="hidden" name="action" value="archive">
                        <button type="submit" class="text-gray-600 hover:text-gray-800 text-sm flex items-center gap-1">
                            <i class="fa-solid fa-archive"></i>
                        </button>
                    </form>
                    <?php endif; ?>
                    
                    <?php if ($ann['status'] === 'archived'): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>/announcements/publish.php" class="inline">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="announcement_id" value="<?php echo $ann['id']; ?>">
                        <input type="hidden" name="action" value="unpublish">
                        <button type="submit" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                            <i class="fa-solid fa-rotate-left"></i>
                        </button>
                    </form>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($can_delete): ?>
                <a href="#" onclick="confirmDelete(<?php echo $ann['id']; ?>)" 
                   class="text-red-600 hover:text-red-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-trash-can"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="flex flex-wrap items-center justify-between gap-2 mt-4">
    <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
    <div class="flex gap-1 flex-wrap">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?>
        <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?>" 
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this announcement? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/announcements/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="announcement_id" id="deleteAnnouncementId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id) {
    document.getElementById('deleteAnnouncementId').value = id;
    document.getElementById('deleteModal').classList.add('active');
}

function closeDelete() {
    document.getElementById('deleteModal').classList.remove('active');
}

document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});

// Auto-hide flash messages
document.addEventListener('DOMContentLoaded', function() {
    const flashMessages = document.querySelectorAll('.flash-success, .flash-error, .flash-warning, .flash-info');
    flashMessages.forEach(function(msg) {
        setTimeout(function() {
            msg.style.transition = 'opacity 0.5s';
            msg.style.opacity = '0';
            setTimeout(function() { msg.remove(); }, 500);
        }, 5000);
    });
});
</script>

<style>
.modal { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none; align-items: center; justify-content: center; }
.modal.active { display: flex; }
.modal-content { background: white; border-radius: 12px; padding: 24px; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Announcements', 'Create and manage organization-wide announcements.', $content);
?>