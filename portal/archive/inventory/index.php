<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('inventory.view');

$db = Database::getInstance();

// ============================================================
// PERMISSION CHECK
// ============================================================
if (!$auth->hasPermission('inventory.view')) {
    $perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'inventory.view'");
    if ($perm_check->num_rows === 0) {
        $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('inventory.view', 'View Inventory', 'inventory')");
        $perm_id = $db->lastInsertId();
        $db->query("INSERT INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id) ON DUPLICATE KEY UPDATE role_id = 1");
        $auth = new Auth();
        $auth->requireLogin();
        $user = $auth->getCurrentUser();
        
        if (!$auth->hasPermission('inventory.view')) {
            ob_start(); ?>
            <div class="bg-yellow-50 border border-yellow-200 p-6 rounded-lg text-center">
                <div class="text-4xl text-yellow-600 mb-3">⚠️</div>
                <h2 class="text-lg font-semibold text-yellow-800">Permission Issue</h2>
                <p class="text-yellow-700 mt-2">The inventory.view permission was not found. Please contact your administrator.</p>
                <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                    <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
                </a>
            </div>
            <?php
            $content = ob_get_clean();
            renderPage('Inventory', 'Manage inventory items and stock.', $content);
            exit;
        }
    } else {
        ob_start(); ?>
        <div class="bg-red-50 border border-red-200 p-6 rounded-lg text-center">
            <div class="text-4xl text-red-500 mb-3">🔒</div>
            <h2 class="text-lg font-semibold text-red-800">Access Denied</h2>
            <p class="text-red-700 mt-2">You don't have permission to view inventory. Please contact your administrator.</p>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
            </a>
        </div>
        <?php
        $content = ob_get_clean();
        renderPage('Inventory', 'Manage inventory items and stock.', $content);
        exit;
    }
}

// ============================================================
// MAIN INVENTORY LISTING
// ============================================================

$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$low_stock = isset($_GET['low_stock']) ? true : false;
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(item_code LIKE ? OR item_name LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($category) {
    $where_conditions[] = "category = ?";
    $params[] = $category;
    $types .= 's';
}

if ($status) {
    $where_conditions[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($low_stock) {
    $where_conditions[] = "current_quantity <= minimum_quantity AND minimum_quantity > 0";
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM inventory_items $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get inventory items
$sql = "SELECT i.*, e.enterprise_name
        FROM inventory_items i
        LEFT JOIN enterprises e ON i.enterprise_id = e.id
        $where
        ORDER BY i.item_name ASC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$items = $stmt->get_result();

// Get categories for filter
$categories_result = $db->query("SELECT category_name FROM inventory_categories WHERE is_active = 1 ORDER BY sort_order ASC, category_name ASC");
$categories = [];
while ($cat = $categories_result->fetch_assoc()) {
    $categories[] = $cat['category_name'];
}

// Stats
$total_items = getCount('inventory_items');
$total_value = getSum('inventory_items', 'unit_cost * current_quantity');
$low_stock_count = getCount('inventory_items', "current_quantity <= minimum_quantity AND minimum_quantity > 0");
$active_items = getCount('inventory_items', "status = 'active'");

// Statuses for filter
$statuses = ['active', 'inactive', 'discontinued'];

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('inventory.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('inventory.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('inventory.delete') || $auth->hasPermission('members.delete');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-boxes"></i> Inventory</h1>
        <p class="text-gray-500 text-sm">Manage inventory items and stock.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/inventory/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-plus-circle"></i> Add Item
        </a>
        <?php endif; ?>
        <a href="<?php echo BASE_URL; ?>/inventory/transactions.php" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-history"></i> Transactions
        </a>
        <a href="<?php echo BASE_URL; ?>/inventory/reports.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-file-pie-chart"></i> Reports
        </a>
        <a href="<?php echo BASE_URL; ?>/finance/index.php" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-coins"></i> Finance
        </a>
        <?php if ($auth->hasPermission('settings.manage')): ?>
        <a href="<?php echo BASE_URL; ?>/inventory/categories.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-layer-group"></i> Categories
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Items</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_items); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Active</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($active_items); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Low Stock</p>
        <p class="text-2xl font-bold text-red-600"><?php echo number_format($low_stock_count); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Value</p>
        <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($total_value); ?></p>
    </div>
    <a href="<?php echo BASE_URL; ?>/finance/index.php" class="stat-card hover:bg-green-50 transition cursor-pointer border-2 border-green-200">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-coins text-green-500"></i> Finance</p>
        <p class="text-lg font-bold text-green-600">View Finance</p>
        <p class="text-xs text-green-400 mt-1">Income & Expenses</p>
    </a>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by code, name, description..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="category" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($cat); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Status</option>
            <?php foreach ($statuses as $s): ?>
            <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>>
                <?php echo ucfirst($s); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <label class="flex items-center gap-2 px-3 py-2 border border-gray-300 rounded-lg cursor-pointer">
            <input type="checkbox" name="low_stock" value="1" <?php echo $low_stock ? 'checked' : ''; ?>>
            <span class="text-sm text-gray-700">Low Stock Only</span>
        </label>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/inventory/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Inventory Grid -->
<?php if ($items->num_rows === 0): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-boxes text-4xl block mb-2 text-gray-300"></i>
    No inventory items found.
    <?php if ($can_create): ?>
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/inventory/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
            <i class="fa-solid fa-plus-circle"></i> Add First Item
        </a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php while ($item = $items->fetch_assoc()): 
        $is_low_stock = $item['current_quantity'] <= $item['minimum_quantity'] && $item['minimum_quantity'] > 0;
    ?>
    <div class="bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md transition <?php echo $is_low_stock ? 'border-l-4 border-l-red-500' : ''; ?>">
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-mono">
                    <?php echo htmlspecialchars($item['item_code']); ?>
                </span>
                <?php echo getStatusBadge($item['status']); ?>
                <?php if ($is_low_stock): ?>
                <span class="text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded ml-1">⚠️ Low Stock</span>
                <?php endif; ?>
            </div>
        </div>
        <h3 class="text-lg font-semibold text-gray-800 mt-2"><?php echo htmlspecialchars($item['item_name']); ?></h3>
        <p class="text-sm text-gray-600 mt-1 line-clamp-2"><?php echo htmlspecialchars(truncateText($item['description'] ?? '', 60)); ?></p>
        <div class="flex flex-wrap gap-3 mt-2 text-sm text-gray-500">
            <span><i class="fa-solid fa-tag"></i> <?php echo htmlspecialchars($item['category']); ?></span>
            <span><i class="fa-solid fa-cube"></i> <?php echo number_format($item['current_quantity']); ?> <?php echo htmlspecialchars($item['unit']); ?></span>
            <?php if ($item['minimum_quantity'] > 0): ?>
            <span class="text-gray-400">Min: <?php echo number_format($item['minimum_quantity']); ?></span>
            <?php endif; ?>
            <span><i class="fa-solid fa-coins"></i> UGX <?php echo number_format($item['unit_cost']); ?></span>
        </div>
        <?php if ($item['location']): ?>
        <p class="text-xs text-gray-400 mt-1"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($item['location']); ?></p>
        <?php endif; ?>
        <div class="flex gap-2 mt-3 pt-3 border-t border-gray-100">
            <a href="<?php echo BASE_URL; ?>/inventory/view.php?id=<?php echo $item['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                <i class="fa-regular fa-eye"></i> View
            </a>
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/inventory/edit.php?id=<?php echo $item['id']; ?>" class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <a href="<?php echo BASE_URL; ?>/inventory/transactions.php?item_id=<?php echo $item['id']; ?>" class="text-orange-600 hover:text-orange-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-arrows-rotate"></i> Transactions
            </a>
            <?php endif; ?>
            <?php if ($can_delete && $item['status'] !== 'active'): ?>
            <a href="#" onclick="confirmDelete(<?php echo $item['id']; ?>)" class="text-red-600 hover:text-red-800 text-sm flex items-center gap-1">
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
        <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $low_stock ? '&low_stock=1' : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?>
        <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $low_stock ? '&low_stock=1' : ''; ?>" 
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $low_stock ? '&low_stock=1' : ''; ?>" 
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
        <p class="text-gray-600 mb-4">Are you sure you want to delete this inventory item? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/inventory/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="item_id" id="deleteItemId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id) {
    document.getElementById('deleteItemId').value = id;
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
renderPage('Inventory', 'Manage inventory items and stock.', $content);
?>