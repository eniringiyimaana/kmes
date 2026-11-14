<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('announcements.view');

$db = Database::getInstance();
$announcement_id = (int)($_GET['id'] ?? 0);

if (!$announcement_id) {
    header('Location: ' . BASE_URL . '/announcements/index.php');
    exit;
}

// Get announcement details
$sql = "SELECT a.*, 
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name
        FROM announcements a
        LEFT JOIN users u ON a.created_by = u.id
        WHERE a.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $announcement_id);
$stmt->execute();
$announcement = $stmt->get_result()->fetch_assoc();

if (!$announcement) {
    header('Location: ' . BASE_URL . '/announcements/index.php');
    exit;
}

// Get target roles names
$target_roles = [];
if ($announcement['target_roles']) {
    $role_ids = explode(',', $announcement['target_roles']);
    $placeholders = implode(',', array_fill(0, count($role_ids), '?'));
    $sql = "SELECT role_name FROM roles WHERE id IN ($placeholders)";
    $stmt = $db->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($role_ids)), ...$role_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $target_roles[] = $row['role_name'];
    }
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

$can_edit = $auth->hasPermission('announcements.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('announcements.delete') || $auth->hasPermission('members.delete');

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/announcements/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Announcements
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Announcement Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm bg-<?php 
                    echo $announcement['priority'] === 'urgent' ? 'red' : 
                        ($announcement['priority'] === 'high' ? 'orange' : 
                        ($announcement['priority'] === 'medium' ? 'yellow' : 'gray')); 
                ?>-100 text-<?php 
                    echo $announcement['priority'] === 'urgent' ? 'red' : 
                        ($announcement['priority'] === 'high' ? 'orange' : 
                        ($announcement['priority'] === 'medium' ? 'yellow' : 'gray')); 
                ?>-600 px-2 py-1 rounded">
                    <i class="fa-solid fa-flag"></i> <?php echo ucfirst($announcement['priority']); ?>
                </span>
                <?php echo getStatusBadge($announcement['status']); ?>
                <span class="text-sm bg-blue-100 text-blue-600 px-2 py-1 rounded">
                    <?php echo ucfirst($announcement['announcement_type']); ?>
                </span>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($announcement['title']); ?></h1>
            <p class="text-gray-500 text-sm">
                Created by <?php echo htmlspecialchars($announcement['created_by_name'] ?? 'System'); ?> on <?php echo formatDate($announcement['created_at'], 'M j, Y g:i A'); ?>
            </p>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <span><i class="fa-regular fa-calendar"></i> Start: <?php echo formatDate($announcement['start_date']); ?></span>
                <?php if ($announcement['end_date']): ?>
                <span><i class="fa-regular fa-calendar-check"></i> End: <?php echo formatDate($announcement['end_date']); ?></span>
                <?php else: ?>
                <span><i class="fa-regular fa-calendar-check"></i> No expiry</span>
                <?php endif; ?>
                <?php if (!empty($target_roles)): ?>
                <span><i class="fa-solid fa-users"></i> Target: <?php echo implode(', ', array_map('ucfirst', $target_roles)); ?></span>
                <?php else: ?>
                <span><i class="fa-solid fa-users"></i> Target: All Users</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/announcements/edit.php?id=<?php echo $announcement['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            
            <?php if ($announcement['status'] === 'draft'): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/announcements/publish.php" class="inline">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                <input type="hidden" name="action" value="publish">
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                    <i class="fa-solid fa-check-circle"></i> Publish
                </button>
            </form>
            <?php endif; ?>
            
            <?php if ($announcement['status'] === 'published'): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/announcements/publish.php" class="inline">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                <input type="hidden" name="action" value="unpublish">
                <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                    <i class="fa-solid fa-pause-circle"></i> Unpublish
                </button>
            </form>
            <form method="POST" action="<?php echo BASE_URL; ?>/announcements/publish.php" class="inline">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                <input type="hidden" name="action" value="archive">
                <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                    <i class="fa-solid fa-archive"></i> Archive
                </button>
            </form>
            <?php endif; ?>
            
            <?php if ($announcement['status'] === 'archived'): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/announcements/publish.php" class="inline">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                <input type="hidden" name="action" value="unpublish">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                    <i class="fa-solid fa-rotate-left"></i> Restore
                </button>
            </form>
            <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($can_delete): ?>
            <a href="#" onclick="confirmDelete(<?php echo $announcement['id']; ?>)" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-trash-can"></i> Delete
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Announcement Content -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="prose max-w-none">
        <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
    </div>
</div>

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
renderPage('Announcement Details', 'View announcement details', $content);
?>