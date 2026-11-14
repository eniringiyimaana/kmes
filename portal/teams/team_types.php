<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();

$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(type_name LIKE ? OR type_key LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
    $types .= 'ss';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM team_types $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get team types
$sql = "SELECT * FROM team_types $where ORDER BY sort_order ASC, type_name ASC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$team_types = $stmt->get_result();

$total_types = getCount('team_types');
$active_types = getCount('team_types', "is_active = 1");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

// Color mapping for badge display
$color_map = [
    'blue' => 'text-blue-600 bg-blue-50',
    'green' => 'text-green-600 bg-green-50',
    'yellow' => 'text-yellow-600 bg-yellow-50',
    'orange' => 'text-orange-600 bg-orange-50',
    'red' => 'text-red-600 bg-red-50',
    'purple' => 'text-purple-600 bg-purple-50',
    'pink' => 'text-pink-600 bg-pink-50',
    'gray' => 'text-gray-600 bg-gray-50',
    'black' => 'text-gray-800 bg-gray-100',
    'teal' => 'text-teal-600 bg-teal-50',
    'indigo' => 'text-indigo-600 bg-indigo-50'
];

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-tags"></i> Team Types</h1>
            <p class="text-gray-500 text-sm">Manage team types for work teams</p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/teams/team_type_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Add Team Type
            </a>
            <a href="<?php echo BASE_URL; ?>/teams/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Back to Teams
            </a>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Team Types</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_types); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Active</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($active_types); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Inactive</p>
        <p class="text-2xl font-bold text-red-600"><?php echo number_format($total_types - $active_types); ?></p>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> px-4 py-3 rounded-lg mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by name or key..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/teams/team_types.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Team Types Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Key</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Icon</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Color</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Sort</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($team_types->num_rows === 0): ?>
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-tags text-4xl block mb-2 text-gray-300"></i>
                        No team types found.
                        <div class="mt-2">
                            <a href="<?php echo BASE_URL; ?>/teams/team_type_add.php" class="text-blue-600 hover:underline">Create your first team type</a>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($type = $team_types->fetch_assoc()): 
                    $color_class = $color_map[$type['color']] ?? 'text-gray-600 bg-gray-50';
                ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800">
                        <span class="px-2 py-1 rounded <?php echo $color_class; ?>">
                            <i class="fa-solid <?php echo htmlspecialchars($type['icon'] ?? 'fa-users'); ?>"></i>
                            <?php echo htmlspecialchars($type['type_name']); ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($type['type_key']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <i class="fa-solid <?php echo htmlspecialchars($type['icon'] ?? 'fa-users'); ?>"></i>
                        <?php echo htmlspecialchars($type['icon'] ?? 'fa-users'); ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <span class="inline-block w-4 h-4 rounded-full" style="background: <?php echo $type['color']; ?>;"></span>
                        <?php echo ucfirst(htmlspecialchars($type['color'])); ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo $type['sort_order']; ?></td>
                    <td class="px-4 py-3">
                        <form method="POST" action="<?php echo BASE_URL; ?>/teams/team_type_toggle.php" class="inline">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="id" value="<?php echo $type['id']; ?>">
                            <input type="hidden" name="current" value="<?php echo $type['is_active']; ?>">
                            <button type="submit" class="text-sm <?php echo $type['is_active'] ? 'text-green-600' : 'text-red-600'; ?> hover:underline">
                                <?php echo $type['is_active'] ? '✅ Active' : '❌ Inactive'; ?>
                            </button>
                        </form>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <a href="<?php echo BASE_URL; ?>/teams/team_type_edit.php?id=<?php echo $type['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-solid fa-pencil"></i> Edit
                            </a>
                            <a href="#" onclick="confirmDelete(<?php echo $type['id']; ?>)" class="text-red-600 hover:text-red-800 text-sm">
                                <i class="fa-solid fa-trash-can"></i> Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex items-center justify-between">
        <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
        <div class="flex gap-1">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this team type? This action cannot be undone.</p>
        <form method="POST" action="<?php echo BASE_URL; ?>/teams/team_type_delete.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="id" id="deleteId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<script>
function confirmDelete(id) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDelete() {
    document.getElementById('deleteModal').classList.add('hidden');
}

document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});
</script>

<?php
$content = ob_get_clean();
renderPage('Team Types', 'Manage team types for work teams', $content);
?>