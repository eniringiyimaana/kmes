<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();

$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(service_name LIKE ? OR category LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
    $types .= 'ss';
}

if ($category) {
    $where_conditions[] = "category = ?";
    $params[] = $category;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM service_types $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get service types
$sql = "SELECT * FROM service_types $where ORDER BY category, service_name LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$service_types = $stmt->get_result();

// Get unique categories for filter
$categories_sql = "SELECT DISTINCT category FROM service_types ORDER BY category";
$categories = $db->query($categories_sql);

// Get stats
$total_services = getCount('service_types');
$active_services = getCount('service_types', "is_active = 1");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-tags"></i> Service Types</h1>
            <p class="text-gray-500 text-sm">Manage service types for jobs and work assignments</p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/jobs/service_type_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Add Service Type
            </a>
            <a href="<?php echo BASE_URL; ?>/jobs/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Back to Jobs
            </a>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Service Types</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_services); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Active</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($active_services); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Categories</p>
        <p class="text-2xl font-bold text-purple-600"><?php echo $categories->num_rows; ?></p>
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
            <input type="text" name="search" placeholder="Search by name or category..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="category" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Categories</option>
            <?php 
            $categories->data_seek(0);
            while ($cat = $categories->fetch_assoc()): ?>
            <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                <?php echo ucfirst(htmlspecialchars($cat['category'])); ?>
            </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/jobs/service_types.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Service Types Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Service Name</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Default Price</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unit</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($service_types->num_rows === 0): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-tags text-4xl block mb-2 text-gray-300"></i>
                        No service types found.
                        <div class="mt-2">
                            <a href="<?php echo BASE_URL; ?>/jobs/service_type_add.php" class="text-blue-600 hover:underline">Create your first service type</a>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($st = $service_types->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800"><?php echo htmlspecialchars($st['service_name']); ?></td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-700">
                            <?php echo ucfirst(htmlspecialchars($st['category'])); ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">UGX <?php echo number_format($st['default_price']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo ucfirst(htmlspecialchars($st['unit'])); ?></td>
                    <td class="px-4 py-3">
                        <form method="POST" action="<?php echo BASE_URL; ?>/jobs/service_type_toggle.php" class="inline">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="id" value="<?php echo $st['id']; ?>">
                            <input type="hidden" name="current" value="<?php echo $st['is_active']; ?>">
                            <button type="submit" class="text-sm <?php echo $st['is_active'] ? 'text-green-600' : 'text-red-600'; ?> hover:underline">
                                <?php echo $st['is_active'] ? '✅ Active' : '❌ Inactive'; ?>
                            </button>
                        </form>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <a href="<?php echo BASE_URL; ?>/jobs/service_type_edit.php?id=<?php echo $st['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-solid fa-pencil"></i> Edit
                            </a>
                            <a href="#" onclick="confirmDelete(<?php echo $st['id']; ?>)" class="text-red-600 hover:text-red-800 text-sm">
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
            <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?>" 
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
        <p class="text-gray-600 mb-4">Are you sure you want to delete this service type? This action cannot be undone.</p>
        <form method="POST" action="<?php echo BASE_URL; ?>/jobs/service_type_delete.php">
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

// Auto-hide flash messages after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const flashMessages = document.querySelectorAll('[class^="flash-"]');
    flashMessages.forEach(function(msg) {
        setTimeout(function() {
            msg.style.transition = 'opacity 0.5s';
            msg.style.opacity = '0';
            setTimeout(function() {
                msg.remove();
            }, 500);
        }, 5000);
    });
});
</script>

<?php
$content = ob_get_clean();
renderPage('Service Types', 'Manage service types for jobs and work assignments', $content);
?>