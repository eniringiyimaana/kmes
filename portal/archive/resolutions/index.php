<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'resolutions'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM resolutions WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Resolution deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting resolution.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/resolutions/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$resolution_type = sanitize($_GET['resolution_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(r.title LIKE ? OR r.resolution_number LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
    $types .= 'ss';
}

if ($status) {
    $where_conditions[] = "r.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($resolution_type) {
    $where_conditions[] = "r.resolution_type = ?";
    $params[] = $resolution_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM resolutions r $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$resolutions = null;
if ($table_exists) {
    $sql = "SELECT r.*, 
                   CONCAT(m1.first_name, ' ', m1.last_name) as proposed_by_name,
                   CONCAT(m2.first_name, ' ', m2.last_name) as seconded_by_name,
                   (SELECT COUNT(*) FROM resolution_action_items WHERE resolution_id = r.id) as action_item_count
            FROM resolutions r
            LEFT JOIN members m1 ON r.proposed_by = m1.id
            LEFT JOIN members m2 ON r.seconded_by = m2.id
            $where
            ORDER BY r.created_at DESC
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $resolutions = $stmt->get_result();
}

$total_resolutions = 0;
$approved_resolutions = 0;
$pending_resolutions = 0;

if ($table_exists) {
    $total_resolutions = getCount('resolutions');
    $approved_resolutions = getCount('resolutions', "status IN ('approved','implemented')");
    $pending_resolutions = getCount('resolutions', "status IN ('draft','proposed')");
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('resolutions.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('resolutions.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('resolutions.delete') || $auth->hasPermission('members.delete');

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-gavel"></i> Resolutions</h1>
            <p class="text-gray-500 text-sm">Track meeting resolutions and action items</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/resolutions/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-plus-circle"></i> Add Resolution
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
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-gavel text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_resolutions; ?></p><p class="text-xs text-gray-500">Total Resolutions</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-check-circle text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $approved_resolutions; ?></p><p class="text-xs text-gray-500">Approved</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center"><i class="fa-solid fa-clock text-yellow-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $pending_resolutions; ?></p><p class="text-xs text-gray-500">Pending</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by title or number..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>Draft</option>
            <option value="proposed" <?php echo $status === 'proposed' ? 'selected' : ''; ?>>Proposed</option>
            <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
            <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
            <option value="implemented" <?php echo $status === 'implemented' ? 'selected' : ''; ?>>Implemented</option>
            <option value="expired" <?php echo $status === 'expired' ? 'selected' : ''; ?>>Expired</option>
        </select>
        <select name="resolution_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <option value="policy" <?php echo $resolution_type === 'policy' ? 'selected' : ''; ?>>Policy</option>
            <option value="operational" <?php echo $resolution_type === 'operational' ? 'selected' : ''; ?>>Operational</option>
            <option value="financial" <?php echo $resolution_type === 'financial' ? 'selected' : ''; ?>>Financial</option>
            <option value="strategic" <?php echo $resolution_type === 'strategic' ? 'selected' : ''; ?>>Strategic</option>
            <option value="disciplinary" <?php echo $resolution_type === 'disciplinary' ? 'selected' : ''; ?>>Disciplinary</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/resolutions/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Resolutions Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Resolution #</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Proposed By</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Decision</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Resolution tables not set up yet.</td></tr>
                <?php elseif (!$resolutions || $resolutions->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-gavel text-4xl block mb-2 text-gray-300"></i>No resolutions found.</td></tr>
                <?php else: ?>
                <?php while ($resolution = $resolutions->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($resolution['resolution_number']); ?></td>
                    <td class="px-4 py-3"><div><p class="font-medium text-gray-800"><?php echo htmlspecialchars($resolution['title']); ?></p><?php if($resolution['effective_date']): ?><p class="text-xs text-gray-400">Effective: <?php echo date('M j, Y', strtotime($resolution['effective_date'])); ?></p><?php endif; ?></div></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600"><?php echo ucfirst($resolution['resolution_type']); ?></span></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($resolution['proposed_by_name'] ?? '-'); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $resolution['decision'] === 'approved' ? 'bg-green-100 text-green-600' : ($resolution['decision'] === 'rejected' ? 'bg-red-100 text-red-600' : ($resolution['decision'] === 'deferred' ? 'bg-yellow-100 text-yellow-600' : 'bg-gray-100 text-gray-600')); ?>"><?php echo ucfirst($resolution['decision']); ?></span></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $resolution['status'] === 'implemented' ? 'bg-green-100 text-green-600' : ($resolution['status'] === 'approved' ? 'bg-blue-100 text-blue-600' : ($resolution['status'] === 'rejected' ? 'bg-red-100 text-red-600' : ($resolution['status'] === 'expired' ? 'bg-gray-100 text-gray-600' : 'bg-yellow-100 text-yellow-600'))); ?>"><?php echo ucfirst($resolution['status']); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/resolutions/view.php?id=<?php echo $resolution['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/resolutions/edit.php?id=<?php echo $resolution['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/resolutions/index.php?delete=<?php echo $resolution['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this resolution?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Resolutions', 'Track meeting resolutions and action items', $content);