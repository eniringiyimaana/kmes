<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Check if table exists
$table_check = $db->query("SHOW TABLES LIKE 'savings_groups'");
$table_exists = $table_check && $table_check->num_rows > 0;
$total = 0; $total_pages = 0; $groups = null; $total_groups = 0; $active_groups = 0;
if (!$table_exists) { $table_exists = false; } else {

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "group_name LIKE ?";
    $params[] = "%$search%";
    $types .= 's';
}

if ($status) {
    $where_conditions[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM savings_groups $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Get groups
$sql = "SELECT sg.*,
               (SELECT COUNT(*) FROM savings_group_members WHERE group_id = sg.id AND is_active = 1) as member_count
        FROM savings_groups sg
        $where
        ORDER BY sg.group_name ASC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$groups = $stmt->get_result();

// Stats
$total_groups = getCount('savings_groups');
$active_groups = getCount('savings_groups', "status = 'active'");
} // end if table_exists

$can_create = $auth->hasPermission('savings.deposit') || $auth->hasPermission('members.create');

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-people-group"></i> Savings Groups</h1>
            <p class="text-gray-500 text-sm">Manage group-based savings and contributions</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/savings/group_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
            <i class="fa-solid fa-plus-circle"></i> Create Group
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Groups</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_groups); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Active Groups</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($active_groups); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Inactive Groups</p>
        <p class="text-2xl font-bold text-red-600"><?php echo number_format($total_groups - $active_groups); ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search groups..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Status</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/savings/groups.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Groups Grid -->
<?php if (!$table_exists): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-800 p-4 rounded-lg mb-4">Savings Groups feature is not installed in this database (missing <code>savings_groups</code> table). Individual savings accounts still work via Savings menu.</div>
<?php endif; ?>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php if ($table_exists && $groups && $groups->num_rows === 0): ?>
    <div class="col-span-full bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
        <i class="fa-solid fa-people-group text-4xl block mb-2 text-gray-300"></i>
        No savings groups found.
        <?php if ($can_create): ?>
        <div class="mt-4">
            <a href="<?php echo BASE_URL; ?>/savings/group_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
                <i class="fa-solid fa-plus-circle"></i> Create First Group
            </a>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php if ($table_exists && $groups): while ($group = $groups->fetch_assoc()): ?>
    <div class="bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md transition">
        <div class="flex items-start justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($group['group_name']); ?></h3>
                <?php if ($group['status'] === 'active'): ?>
                <span class="text-xs bg-green-100 text-green-600 px-2 py-0.5 rounded">Active</span>
                <?php else: ?>
                <span class="text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded">Inactive</span>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($group['group_description']): ?>
        <p class="text-sm text-gray-600 mt-2"><?php echo htmlspecialchars(truncateText($group['group_description'], 80)); ?></p>
        <?php endif; ?>
        <div class="flex items-center gap-4 mt-3 text-sm text-gray-500">
            <span><i class="fa-solid fa-users"></i> <?php echo $group['member_count']; ?> members</span>
            <span><i class="fa-solid fa-wallet"></i> UGX <?php echo number_format($group['group_balance']); ?></span>
        </div>
        <div class="flex gap-2 mt-3 pt-3 border-t border-gray-100">
            <a href="<?php echo BASE_URL; ?>/savings/group_view.php?id=<?php echo $group['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                <i class="fa-regular fa-eye"></i> View
            </a>
            <?php if ($can_create && $group['status'] === 'active'): ?>
            <a href="<?php echo BASE_URL; ?>/savings/group_deposit.php?id=<?php echo $group['id']; ?>" class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-plus"></i> Deposit
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endwhile; endif; ?>
</div>

<?php if ($total_pages > 1): ?>
<div class="flex flex-wrap items-center justify-between gap-2 mt-4">
    <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
    <div class="flex gap-1 flex-wrap">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?>
        <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Savings Groups', 'Manage group-based savings and contributions', $content);
?>