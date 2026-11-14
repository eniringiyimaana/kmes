<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'assets'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM assets WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Asset deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting asset.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/assets/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$asset_type = sanitize($_GET['asset_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(a.asset_code LIKE ? OR a.name LIKE ? OR a.serial_number LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "a.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($asset_type) {
    $where_conditions[] = "a.asset_type = ?";
    $params[] = $asset_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM assets a $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$assets = null;
if ($table_exists) {
    $sql = "SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) as assignee_name, CONCAT(c.first_name, ' ', c.last_name) as creator_name
            FROM assets a 
            LEFT JOIN users u ON a.assigned_to = u.id 
            LEFT JOIN users c ON a.created_by = c.id 
            $where 
            ORDER BY a.created_at DESC 
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $assets = $stmt->get_result();
}

$total_assets = 0;
$available_assets = 0;
$in_use_assets = 0;
$type_counts = [];

if ($table_exists) {
    $total_assets = getCount('assets');
    $available_assets = getCount('assets', "status = 'available'");
    $in_use_assets = getCount('assets', "status = 'in_use'");
    
    $type_result = $db->query("SELECT asset_type, COUNT(*) as count FROM assets GROUP BY asset_type");
    while ($row = $type_result->fetch_assoc()) {
        $type_counts[$row['asset_type']] = $row['count'];
    }
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('assets.create') || $auth->hasPermission('inventory.create');
$can_edit = $auth->hasPermission('assets.edit') || $auth->hasPermission('inventory.edit');
$can_delete = $auth->hasPermission('assets.delete') || $auth->hasPermission('inventory.delete');

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-box"></i> Assets & Inventory</h1>
            <p class="text-gray-500 text-sm">Manage assets, equipment, and inventory items</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/assets/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-plus-circle"></i> Add Asset
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $flash_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : ($flash_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-blue-50 border border-blue-200 text-blue-700'); ?>">
    <?php echo htmlspecialchars($flash_message); ?>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-box text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_assets; ?></p><p class="text-xs text-gray-500">Total</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-check-circle text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $available_assets; ?></p><p class="text-xs text-gray-500">Available</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center"><i class="fa-solid fa-user-check text-yellow-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $in_use_assets; ?></p><p class="text-xs text-gray-500">In Use</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center"><i class="fa-solid fa-boxes-stacked text-purple-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['inventory'] ?? 0; ?></p><p class="text-xs text-gray-500">Inventory</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-orange-100 flex items-center justify-center"><i class="fa-solid fa-toolbox text-orange-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['equipment'] ?? 0; ?></p><p class="text-xs text-gray-500">Equipment</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-cyan-100 flex items-center justify-center"><i class="fa-solid fa-laptop text-cyan-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['electronics'] ?? 0; ?></p><p class="text-xs text-gray-500">Electronics</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by code, name, or serial number..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="asset_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <option value="asset" <?php echo $asset_type === 'asset' ? 'selected' : ''; ?>>Asset</option>
            <option value="inventory" <?php echo $asset_type === 'inventory' ? 'selected' : ''; ?>>Inventory</option>
            <option value="equipment" <?php echo $asset_type === 'equipment' ? 'selected' : ''; ?>>Equipment</option>
            <option value="furniture" <?php echo $asset_type === 'furniture' ? 'selected' : ''; ?>>Furniture</option>
            <option value="vehicle" <?php echo $asset_type === 'vehicle' ? 'selected' : ''; ?>>Vehicle</option>
            <option value="electronics" <?php echo $asset_type === 'electronics' ? 'selected' : ''; ?>>Electronics</option>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="available" <?php echo $status === 'available' ? 'selected' : ''; ?>>Available</option>
            <option value="in_use" <?php echo $status === 'in_use' ? 'selected' : ''; ?>>In Use</option>
            <option value="under_repair" <?php echo $status === 'under_repair' ? 'selected' : ''; ?>>Under Repair</option>
            <option value="disposed" <?php echo $status === 'disposed' ? 'selected' : ''; ?>>Disposed</option>
            <option value="lost" <?php echo $status === 'lost' ? 'selected' : ''; ?>>Lost</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/assets/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Assets Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Serial Number</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Assets table not set up yet. Run the migration first.</td></tr>
                <?php elseif (!$assets || $assets->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-box text-4xl block mb-2 text-gray-300"></i>No assets found.</td></tr>
                <?php else: ?>
                <?php while ($asset = $assets->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($asset['asset_code']); ?></td>
                    <td class="px-4 py-3">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($asset['name']); ?></p>
                            <?php if($asset['model']): ?>
                            <p class="text-xs text-gray-400"><?php echo htmlspecialchars($asset['model']); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full <?php 
                            echo $asset['asset_type'] === 'asset' ? 'bg-blue-100 text-blue-600' : 
                                ($asset['asset_type'] === 'inventory' ? 'bg-green-100 text-green-600' : 
                                ($asset['asset_type'] === 'equipment' ? 'bg-yellow-100 text-yellow-600' : 
                                ($asset['asset_type'] === 'furniture' ? 'bg-purple-100 text-purple-600' : 
                                ($asset['asset_type'] === 'vehicle' ? 'bg-red-100 text-red-600' : 
                                ($asset['asset_type'] === 'electronics' ? 'bg-cyan-100 text-cyan-600' : 'bg-gray-100 text-gray-600'))))); 
                        ?>"><?php echo ucfirst($asset['asset_type']); ?></span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($asset['serial_number'] ?? '-'); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($asset['location'] ?? '-'); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $asset['status'] === 'available' ? 'bg-green-100 text-green-600' : ($asset['status'] === 'in_use' ? 'bg-blue-100 text-blue-600' : ($asset['status'] === 'under_repair' ? 'bg-yellow-100 text-yellow-600' : 'bg-red-100 text-red-600')); ?>"><?php echo ucfirst(str_replace('_', ' ', $asset['status'])); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/assets/view.php?id=<?php echo $asset['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/assets/edit.php?id=<?php echo $asset['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/assets/index.php?delete=<?php echo $asset['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this asset?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Assets & Inventory', 'Manage all assets', $content);