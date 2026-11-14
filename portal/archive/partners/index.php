<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'partners'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM partners WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) { $_SESSION['flash_message'] = "Partner deleted."; $_SESSION['flash_type'] = 'success'; }
    else { $_SESSION['flash_message'] = "Error deleting."; $_SESSION['flash_type'] = 'error'; }
    header('Location: ' . BASE_URL . '/partners/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$type = sanitize($_GET['type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;
$where_conditions = []; $params = []; $types = '';

if ($search) { $where_conditions[] = "(p.organization_name LIKE ? OR p.partner_number LIKE ?)"; $s = "%$search%"; $params[] = $s; $params[] = $s; $types .= 'ss'; }
if ($status) { $where_conditions[] = "p.status = ?"; $params[] = $status; $types .= 's'; }
if ($type) { $where_conditions[] = "p.partner_type = ?"; $params[] = $type; $types .= 's'; }
$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_stmt = $db->prepare("SELECT COUNT(*) as total FROM partners p $where");
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$partners = null;
if ($table_exists) {
    $sql = "SELECT p.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name FROM partners p LEFT JOIN users u ON p.created_by = u.id $where ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit; $params[] = $offset; $types .= 'ii';
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $partners = $stmt->get_result();
}

$total_partners = $table_exists ? getCount('partners') : 0;
$active_partners = $table_exists ? getCount('partners', "status = 'active'") : 0;
$can_edit = $auth->hasPermission('partners.edit');
$can_add = $auth->hasPermission('partners.add');
$can_delete = $auth->hasPermission('partners.delete');

ob_start();
?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <div class="bg-white rounded-lg border border-gray-200 p-4"><div class="flex items-center gap-3"><div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center"><i class="fa-solid fa-handshake text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_partners; ?></p><p class="text-xs text-gray-500">Total Partners</p></div></div></div>
    <div class="bg-white rounded-lg border border-gray-200 p-4"><div class="flex items-center gap-3"><div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center"><i class="fa-solid fa-check-circle text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $active_partners; ?></p><p class="text-xs text-gray-500">Active</p></div></div></div>
</div>
<div class="bg-white rounded-lg border border-gray-200 p-4 mb-6"><form method="GET" class="flex flex-wrap gap-4 items-end"><div class="flex-1 min-w-[200px]"><input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search..." class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div class="w-32"><select name="type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">All Types</option><option value="government" <?php echo $type==='government'?'selected':''; ?>>Gov</option><option value="ngo" <?php echo $type==='ngo'?'selected':''; ?>>NGO</option></select></div><div class="w-32"><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">All</option><option value="active" <?php echo $status==='active'?'selected':''; ?>>Active</option></select></div><button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg">Filter</button><?php if ($can_add): ?><a href="<?php echo BASE_URL; ?>/partners/add.php" class="bg-green-600 text-white px-4 py-2 rounded-lg">Add</a><?php endif; ?></form></div>
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden"><div class="px-4 py-3 border-b border-gray-200 flex justify-between items-center"><h3 class="font-semibold text-gray-800">Partners</h3><span class="text-sm text-gray-500"><?php echo $total; ?> total</span></div>
<?php if (!$table_exists): ?><div class="p-8 text-center"><p class="text-gray-500">Partners table not found.</p></div>
<?php elseif ($partners && $partners->num_rows > 0): ?><div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Partner</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contact</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th><th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th></tr></thead><tbody class="divide-y divide-gray-200">
<?php while ($partner = $partners->fetch_assoc()): ?><tr class="hover:bg-gray-50"><td class="px-4 py-3"><p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($partner['organization_name']); ?></p></td><td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-700"><?php echo ucfirst($partner['partner_type']); ?></span></td><td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($partner['email'] ?? '-'); ?></td><td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700"><?php echo ucfirst($partner['status']); ?></span></td><td class="px-4 py-3 text-center"><a href="<?php echo BASE_URL; ?>/partners/view.php?id=<?php echo $partner['id']; ?>" class="text-blue-600 p-1"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/partners/edit.php?id=<?php echo $partner['id']; ?>" class="text-green-600 p-1"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="?delete=<?php echo $partner['id']; ?>" class="text-red-600 p-1" onclick="return confirm('Delete?')"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></td></tr><?php endwhile; ?></tbody></table></div>
<?php else: ?><div class="p-8 text-center"><p class="text-gray-500">No partners found.</p><?php if($can_add):?><a href="<?php echo BASE_URL; ?>/partners/add.php" class="inline-block bg-blue-600 text-white px-6 py-2 rounded-lg">Add Partner</a><?php endif;?></div><?php endif; ?></div>
<?php $content = ob_get_clean(); renderPage('Partners', 'Manage partner organizations', $content); ?>
