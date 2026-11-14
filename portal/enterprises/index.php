<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Check if enterprises table exists
$table_check = $db->query("SHOW TABLES LIKE 'enterprises'");
$table_exists = $table_check && $table_check->num_rows > 0;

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
    $where_conditions[] = "(enterprise_number LIKE ? OR enterprise_name LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($type) {
    $where_conditions[] = "enterprise_type = ?";
    $params[] = $type;
    $types .= 's';
}

if ($status) {
    $where_conditions[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM enterprises $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Get enterprises with additional data
$sql = "SELECT e.*, 
               CONCAT(m.first_name, ' ', m.last_name) as manager_name,
               m.member_number as manager_number,
               (SELECT COUNT(*) FROM enterprise_members WHERE enterprise_id = e.id AND is_active = 1) as member_count,
               (SELECT COUNT(*) FROM enterprise_projects WHERE enterprise_id = e.id) as project_count,
               (SELECT COUNT(*) FROM enterprise_projects WHERE enterprise_id = e.id AND status != 'completed') as active_projects
        FROM enterprises e
        LEFT JOIN members m ON e.manager_id = m.id
        $where
        ORDER BY 
            CASE e.status 
                WHEN 'active' THEN 1 
                WHEN 'approved' THEN 2 
                WHEN 'under_review' THEN 3 
                WHEN 'proposed' THEN 4 
                WHEN 'suspended' THEN 5 
                WHEN 'closed' THEN 6 
            END ASC,
            e.enterprise_name ASC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$enterprises = $stmt->get_result();

// Get enterprise types with counts for filter
$type_counts = [];
$type_count_sql = "SELECT enterprise_type, COUNT(*) as count FROM enterprises GROUP BY enterprise_type";
$type_count_result = $db->query($type_count_sql);
while ($row = $type_count_result->fetch_assoc()) {
    $type_counts[$row['enterprise_type']] = $row['count'];
}

// Enterprise types with icons and colors
$enterprise_type_info = [
    'agriculture' => ['icon' => '🌾', 'color' => 'green', 'label' => 'Agriculture'],
    'poultry' => ['icon' => '🐔', 'color' => 'yellow', 'label' => 'Poultry'],
    'handcrafts' => ['icon' => '✂️', 'color' => 'purple', 'label' => 'Handcrafts'],
    'digital' => ['icon' => '💻', 'color' => 'blue', 'label' => 'Digital Services'],
    'construction' => ['icon' => '🏗️', 'color' => 'orange', 'label' => 'Construction'],
    'bricklaying' => ['icon' => '🧱', 'color' => 'red', 'label' => 'Bricklaying'],
    'small_business' => ['icon' => '🏪', 'color' => 'teal', 'label' => 'Small Business'],
    'joint_enterprise' => ['icon' => '🤝', 'color' => 'indigo', 'label' => 'Joint Enterprise'],
    'other' => ['icon' => '📦', 'color' => 'gray', 'label' => 'Other']
];

// Stats
$total_enterprises = getCount('enterprises');
$active_enterprises = getCount('enterprises', "status = 'active'");
$total_revenue = getSum('enterprises', 'total_revenue');
$total_capital = getSum('enterprises', 'current_capital');
$total_members = getSum('enterprise_members', 'contribution', "is_active = 1");

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fa-solid fa-building text-blue-600"></i> Enterprises
            </h1>
            <p class="text-gray-500 text-sm">Manage all KYEDI enterprises and business units</p>
        </div>
        <div class="flex gap-2">
            <?php if ($auth->hasPermission('enterprises.create')): ?>
            <a href="<?php echo BASE_URL; ?>/enterprises/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition shadow-sm hover:shadow-md">
                <i class="fa-solid fa-plus-circle"></i> Create Enterprise
            </a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/enterprises/reports.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition shadow-sm hover:shadow-md">
                <i class="fa-solid fa-chart-pie"></i> Reports
            </a>
        </div>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> px-4 py-3 rounded-lg mb-4 flex items-center gap-3">
    <i class="fa-solid <?php echo $flash_type === 'success' ? 'fa-check-circle text-green-500' : ($flash_type === 'error' ? 'fa-exclamation-circle text-red-500' : ($flash_type === 'warning' ? 'fa-triangle-exclamation text-yellow-500' : 'fa-info-circle text-blue-500')); ?>"></i>
    <span><?php echo $flash_message; ?></span>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center">
                <i class="fa-solid fa-building text-blue-600"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500">Total Enterprises</p>
                <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_enterprises); ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                <i class="fa-solid fa-check-circle text-green-600"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500">Active</p>
                <p class="text-2xl font-bold text-green-600"><?php echo number_format($active_enterprises); ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center">
                <i class="fa-solid fa-users text-purple-600"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500">Total Members</p>
                <p class="text-2xl font-bold text-purple-600"><?php echo number_format($total_members); ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center">
                <i class="fa-solid fa-coins text-emerald-600"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500">Total Capital</p>
                <p class="text-2xl font-bold text-emerald-600">UGX <?php echo number_format($total_capital); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Enterprise Type Quick Filters -->
<div class="flex flex-wrap gap-2 mb-6">
    <a href="<?php echo BASE_URL; ?>/enterprises/index.php" 
       class="px-4 py-2 rounded-lg text-sm font-medium <?php echo !$type ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
        All (<?php echo $total_enterprises; ?>)
    </a>
    <?php foreach ($enterprise_type_info as $key => $info): 
        $count = $type_counts[$key] ?? 0;
        if ($count == 0) continue;
    ?>
    <a href="?type=<?php echo $key; ?>" 
       class="px-4 py-2 rounded-lg text-sm font-medium flex items-center gap-1 <?php echo $type === $key ? 'bg-' . $info['color'] . '-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
        <?php echo $info['icon']; ?> <?php echo $info['label']; ?> (<?php echo $count; ?>)
    </a>
    <?php endforeach; ?>
</div>

<!-- Filters -->
<div class="bg-white rounded-xl border border-gray-200 p-4 mb-6 shadow-sm">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[150px]">
            <div class="relative">
                <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" name="search" placeholder="Search enterprises..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
        </div>
        <select name="type" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
            <option value="">All Types</option>
            <?php foreach ($enterprise_type_info as $key => $info): ?>
            <option value="<?php echo $key; ?>" <?php echo $type === $key ? 'selected' : ''; ?>>
                <?php echo $info['icon']; ?> <?php echo $info['label']; ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
            <option value="">All Status</option>
            <option value="proposed" <?php echo $status === 'proposed' ? 'selected' : ''; ?>>Proposed</option>
            <option value="under_review" <?php echo $status === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
            <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="suspended" <?php echo $status === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
            <option value="closed" <?php echo $status === 'closed' ? 'selected' : ''; ?>>Closed</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/enterprises/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Enterprises Grid -->
<?php if ($enterprises->num_rows === 0): ?>
<div class="bg-white rounded-xl border border-gray-200 p-12 text-center text-gray-500">
    <i class="fa-solid fa-building text-5xl block mb-3 text-gray-300"></i>
    <p class="text-lg font-medium text-gray-400">No enterprises found</p>
    <p class="text-sm text-gray-400 mt-1">Try adjusting your filters or create a new enterprise</p>
    <?php if ($auth->hasPermission('enterprises.create')): ?>
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/enterprises/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block transition">
            <i class="fa-solid fa-plus-circle"></i> Create Enterprise
        </a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php while ($ent = $enterprises->fetch_assoc()): 
        $type_info = $enterprise_type_info[$ent['enterprise_type']] ?? $enterprise_type_info['other'];
        $icon = $type_info['icon'];
        $color = $type_info['color'];
        $total_projects = (int)($ent['project_count'] ?? 0);
        $active_projects = (int)($ent['active_projects'] ?? 0);
        $member_count = (int)($ent['member_count'] ?? 0);
        $capital = (float)($ent['current_capital'] ?? 0);
        
        // Check if enterprise can be deleted (no members and no projects)
        $can_delete = $auth->hasPermission('enterprises.delete') && $member_count === 0 && $total_projects === 0;
    ?>
    <div class="bg-white rounded-xl border border-gray-200 p-4 hover:shadow-lg transition duration-300">
        <!-- Header -->
        <div class="flex items-start justify-between">
            <div class="flex items-center gap-2">
                <span class="text-3xl"><?php echo $icon; ?></span>
                <div>
                    <span class="text-xs font-mono bg-gray-100 text-gray-600 px-2 py-0.5 rounded"><?php echo htmlspecialchars($ent['enterprise_number']); ?></span>
                    <?php echo getStatusBadge($ent['status']); ?>
                </div>
            </div>
            <span class="text-xs text-gray-400"><?php echo timeAgo($ent['created_at'] ?? ''); ?></span>
        </div>
        
        <!-- Name -->
        <h3 class="text-lg font-semibold text-gray-800 mt-2 hover:text-blue-600 transition">
            <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $ent['id']; ?>">
                <?php echo htmlspecialchars($ent['enterprise_name']); ?>
            </a>
        </h3>
        
        <!-- Type Badge -->
        <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-<?php echo $color; ?>-100 text-<?php echo $color; ?>-800 mt-1">
            <?php echo $type_info['label']; ?>
        </span>
        
        <!-- Description -->
        <?php if ($ent['description']): ?>
        <p class="text-sm text-gray-600 mt-2 line-clamp-2"><?php echo htmlspecialchars(truncateText($ent['description'], 80)); ?></p>
        <?php endif; ?>
        
        <!-- Stats -->
        <div class="grid grid-cols-3 gap-2 mt-3 pt-3 border-t border-gray-100">
            <div class="text-center">
                <p class="text-xs text-gray-500">Members</p>
                <p class="text-sm font-bold text-blue-600"><?php echo number_format($member_count); ?></p>
            </div>
            <div class="text-center">
                <p class="text-xs text-gray-500">Projects</p>
                <p class="text-sm font-bold text-purple-600">
                    <?php echo number_format($total_projects); ?>
                    <?php if ($active_projects > 0): ?>
                    <span class="text-xs text-green-600">(<?php echo $active_projects; ?> active)</span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="text-center">
                <p class="text-xs text-gray-500">Capital</p>
                <p class="text-sm font-bold text-emerald-600">UGX <?php echo number_format($capital); ?></p>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="flex flex-wrap items-center gap-1 mt-3 pt-3 border-t border-gray-100">
            <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $ent['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1 px-2 py-1 rounded hover:bg-blue-50 transition">
                <i class="fa-regular fa-eye"></i> View
            </a>
            <?php if ($auth->hasPermission('enterprises.edit')): ?>
            <a href="<?php echo BASE_URL; ?>/enterprises/edit.php?id=<?php echo $ent['id']; ?>" class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1 px-2 py-1 rounded hover:bg-green-50 transition">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <?php if ($auth->hasPermission('enterprises.create')): ?>
            <a href="<?php echo BASE_URL; ?>/enterprises/project_add.php?enterprise_id=<?php echo $ent['id']; ?>" class="text-purple-600 hover:text-purple-800 text-sm flex items-center gap-1 px-2 py-1 rounded hover:bg-purple-50 transition">
                <i class="fa-solid fa-plus"></i> Project
            </a>
            <?php endif; ?>
            <?php if ($ent['status'] === 'active' && $auth->hasPermission('enterprises.edit')): ?>
            <a href="<?php echo BASE_URL; ?>/enterprises/members.php?enterprise_id=<?php echo $ent['id']; ?>" class="text-orange-600 hover:text-orange-800 text-sm flex items-center gap-1 px-2 py-1 rounded hover:bg-orange-50 transition">
                <i class="fa-solid fa-user-plus"></i> Members
            </a>
            <?php endif; ?>
            
            <!-- Delete Button - Always visible if user has permission -->
            <?php if ($auth->hasPermission('enterprises.delete')): ?>
                <?php if ($can_delete): ?>
                <button onclick="confirmDelete(<?php echo $ent['id']; ?>, '<?php echo htmlspecialchars(addslashes($ent['enterprise_name'])); ?>')" 
                        class="text-red-600 hover:text-red-800 text-sm flex items-center gap-1 px-2 py-1 rounded hover:bg-red-50 transition ml-auto" 
                        title="Delete enterprise">
                    <i class="fa-solid fa-trash-can"></i> Delete
                </button>
                <?php else: ?>
                <button onclick="showDeleteInfo(<?php echo $member_count; ?>, <?php echo $total_projects; ?>)" 
                        class="text-gray-400 hover:text-gray-600 text-sm flex items-center gap-1 px-2 py-1 rounded hover:bg-gray-100 transition ml-auto cursor-pointer" 
                        title="Cannot delete - has <?php echo $member_count; ?> member(s) and <?php echo $total_projects; ?> project(s)">
                    <i class="fa-solid fa-trash-can"></i> <span class="text-xs">Delete</span>
                </button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="flex flex-wrap items-center justify-between gap-2 mt-4 bg-white rounded-xl border border-gray-200 p-4">
    <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?> enterprises</p>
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

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">
            Are you sure you want to delete the enterprise "<strong id="deleteEnterpriseName"></strong>"? 
            This action cannot be undone.
        </p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/enterprises/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="enterprise_id" id="deleteEnterpriseId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition">Delete Enterprise</button>
            </div>
        </form>
    </div>
</div>

<!-- Cannot Delete Info Modal -->
<div id="deleteInfoModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Cannot Delete Enterprise</h3>
        <p class="text-gray-600 mb-4">
            This enterprise cannot be deleted because it has 
            <strong id="infoMemberCount">0</strong> member(s) and 
            <strong id="infoProjectCount">0</strong> project(s).
        </p>
        <p class="text-gray-600 mb-4">
            Please remove all members and projects first, or suspend/close the enterprise instead.
        </p>
        <div class="flex gap-3">
            <button onclick="closeDeleteInfo()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">OK</button>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    document.getElementById('deleteEnterpriseId').value = id;
    document.getElementById('deleteEnterpriseName').textContent = name;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDelete() {
    document.getElementById('deleteModal').classList.add('hidden');
}

function showDeleteInfo(memberCount, projectCount) {
    document.getElementById('infoMemberCount').textContent = memberCount;
    document.getElementById('infoProjectCount').textContent = projectCount;
    document.getElementById('deleteInfoModal').classList.remove('hidden');
}

function closeDeleteInfo() {
    document.getElementById('deleteInfoModal').classList.add('hidden');
}

// Close modal on outside click
document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});

document.getElementById('deleteInfoModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDeleteInfo();
});

// Auto-hide flash messages
document.addEventListener('DOMContentLoaded', function() {
    const flashMessages = document.querySelectorAll('.flash-success, .flash-error, .flash-warning, .flash-info');
    flashMessages.forEach(function(msg) {
        setTimeout(function() {
            msg.style.transition = 'opacity 0.5s';
            msg.style.opacity = '0';
            setTimeout(function() { if (msg.parentNode) msg.remove(); }, 500);
        }, 5000);
    });
});
</script>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>

<?php
$content = ob_get_clean();
renderPage('Enterprises', 'Manage all KYEDI enterprises and business units', $content);
?>