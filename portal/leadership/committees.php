<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('leadership.view');

$db = Database::getInstance();

// ============================================================
// PERMISSION CHECK
// ============================================================
if (!$auth->hasPermission('leadership.view')) {
    ob_start(); ?>
    <div class="bg-red-50 border border-red-200 p-6 rounded-lg text-center">
        <div class="text-4xl text-red-500 mb-3">🔒</div>
        <h2 class="text-lg font-semibold text-red-800">Access Denied</h2>
        <p class="text-red-700 mt-2">You don't have permission to view committees.</p>
        <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
            <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
        </a>
    </div>
    <?php
    $content = ob_get_clean();
    renderPage('Committees', 'Manage organizational committees.', $content);
    exit;
}

// ============================================================
// MAIN COMMITTEES LISTING
// ============================================================

$search = sanitize($_GET['search'] ?? '');
$type = sanitize($_GET['type'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(committee_name LIKE ? OR committee_key LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($type) {
    $where_conditions[] = "committee_type = ?";
    $params[] = $type;
    $types .= 's';
}

if ($status === 'active') {
    $where_conditions[] = "is_active = 1";
} elseif ($status === 'inactive') {
    $where_conditions[] = "is_active = 0";
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM committees $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get committees
$sql = "SELECT c.*,
               CONCAT(m.first_name, ' ', m.last_name) as chairperson_name,
               m.member_number as chairperson_number,
               (SELECT COUNT(*) FROM committee_members WHERE committee_id = c.id AND is_active = 1) as member_count
        FROM committees c
        LEFT JOIN members m ON c.chairperson_id = m.id
        $where
        ORDER BY c.committee_name ASC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$committees = $stmt->get_result();

// Committee types for filter
$committee_types = ['standing', 'ad_hoc', 'executive', 'advisory'];
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('leadership.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('leadership.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('leadership.delete') || $auth->hasPermission('members.delete');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-people-group"></i> Committees</h1>
        <p class="text-gray-500 text-sm">Manage organizational committees and their members.</p>
    </div>
    <div class="flex gap-2">
        <a href="<?php echo BASE_URL; ?>/leadership/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/leadership/committee_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-plus-circle"></i> Create Committee
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by name, key, description..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="type" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Types</option>
            <?php foreach ($committee_types as $t): ?>
            <option value="<?php echo $t; ?>" <?php echo $type === $t ? 'selected' : ''; ?>>
                <?php echo ucfirst(str_replace('_', ' ', $t)); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Status</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/leadership/committees.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Committees Grid -->
<?php if ($committees->num_rows === 0): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-people-group text-4xl block mb-2 text-gray-300"></i>
    No committees found.
    <?php if ($can_create): ?>
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/leadership/committee_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
            <i class="fa-solid fa-plus-circle"></i> Create First Committee
        </a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php while ($committee = $committees->fetch_assoc()): ?>
    <div class="bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md transition">
        <div class="flex items-start justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($committee['committee_name']); ?></h3>
                <span class="text-xs bg-blue-100 text-blue-600 px-2 py-0.5 rounded">
                    <?php echo ucfirst(str_replace('_', ' ', $committee['committee_type'])); ?>
                </span>
                <?php echo $committee['is_active'] ? '<span class="text-xs bg-green-100 text-green-600 px-2 py-0.5 rounded ml-1">Active</span>' : '<span class="text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded ml-1">Inactive</span>'; ?>
            </div>
        </div>
        <?php if ($committee['description']): ?>
        <p class="text-sm text-gray-600 mt-2 line-clamp-2"><?php echo htmlspecialchars($committee['description']); ?></p>
        <?php endif; ?>
        <div class="flex flex-wrap gap-3 mt-2 text-sm text-gray-500">
            <?php if ($committee['chairperson_name']): ?>
            <span><i class="fa-solid fa-user"></i> Chair: <?php echo htmlspecialchars($committee['chairperson_name']); ?></span>
            <?php endif; ?>
            <span><i class="fa-solid fa-users"></i> <?php echo $committee['member_count']; ?> members</span>
            <span><i class="fa-regular fa-calendar"></i> <?php echo ucfirst($committee['meeting_frequency']); ?></span>
        </div>
        <div class="flex flex-wrap gap-2 mt-3 pt-3 border-t border-gray-100">
            <a href="<?php echo BASE_URL; ?>/leadership/committee_view.php?id=<?php echo $committee['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                <i class="fa-regular fa-eye"></i> View
            </a>
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/leadership/committee_edit.php?id=<?php echo $committee['id']; ?>" class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <a href="<?php echo BASE_URL; ?>/leadership/committee_members.php?committee_id=<?php echo $committee['id']; ?>" class="text-purple-600 hover:text-purple-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-users"></i> Members
            </a>
            <?php endif; ?>
            <?php if ($can_delete && $committee['member_count'] == 0): ?>
            <a href="#" onclick="confirmDelete(<?php echo $committee['id']; ?>)" class="text-red-600 hover:text-red-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-trash-can"></i>
            </a>
            <?php endif; ?>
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
        <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?>
        <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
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
        <p class="text-gray-600 mb-4">Are you sure you want to delete this committee? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/leadership/committee_delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="committee_id" id="deleteCommitteeId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id) {
    document.getElementById('deleteCommitteeId').value = id;
    document.getElementById('deleteModal').classList.add('active');
}

function closeDelete() {
    document.getElementById('deleteModal').classList.remove('active');
}

document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});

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
renderPage('Committees', 'Manage organizational committees.', $content);
?>