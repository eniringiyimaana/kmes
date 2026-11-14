<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'donors'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM donors WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Donor deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting donor.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/donors/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$donor_type = sanitize($_GET['donor_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(d.organization_name LIKE ? OR d.contact_first_name LIKE ? OR d.contact_last_name LIKE ? OR d.donor_number LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssss';
}

if ($status) {
    $where_conditions[] = "d.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($donor_type) {
    $where_conditions[] = "d.donor_type = ?";
    $params[] = $donor_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM donors d $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$donors = null;
if ($table_exists) {
    $sql = "SELECT d.*, (SELECT COALESCE(SUM(dn.amount), 0) FROM donations dn WHERE dn.donor_id = d.id AND dn.status = 'received') as total_donated FROM donors d $where ORDER BY d.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    $stmt = $db->prepare($sql);
    if ($params) { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $donors = $stmt->get_result();
}

$total_donors = 0;
$active_donors = 0;
$total_donations = 0;

if ($table_exists) {
    $total_donors = getCount('donors');
    $active_donors = getCount('donors', "status = 'active'");
    $donations_result = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM donations WHERE status = 'received'");
    $total_donations = $donations_result->fetch_assoc()['total'] ?? 0;
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('donors.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('donors.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('donors.delete') || $auth->hasPermission('members.delete');

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-hand-holding-dollar"></i> Donors</h1>
            <p class="text-gray-500 text-sm">Manage donors and track donations</p>
        </div>
        <div class="flex gap-2">
            <?php if ($can_create): ?>
            <a href="<?php echo BASE_URL; ?>/donors/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Add Donor
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-hand-holding-dollar text-blue-500"></i> Total Donors</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_donors); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-user-check text-green-500"></i> Active</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($active_donors); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-money-bill-wave text-purple-500"></i> Total Donations</p>
        <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($total_donations); ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
<!-- Donors Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Number</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Organization/Name</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contact</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Donated</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Donor tables not set up yet.</td></tr>
                <?php elseif (!$donors || $donors->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-hand-holding-dollar text-4xl block mb-2 text-gray-300"></i>No donors found.</td></tr>
                <?php else: ?>
                <?php while ($donor = $donors->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($donor['donor_number']); ?></td>
                    <td class="px-4 py-3"><div><p class="font-medium text-gray-800"><?php echo htmlspecialchars($donor['organization_name'] ?: ($donor['contact_first_name'] . ' ' . $donor['contact_last_name'])); ?></p><?php if($donor['email']): ?><p class="text-xs text-gray-400"><?php echo htmlspecialchars($donor['email']); ?></p><?php endif; ?></div></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600"><?php echo ucfirst($donor['donor_type']); ?></span></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($donor['phone'] ?? '-'); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $donor['status'] === 'active' ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600'; ?>"><?php echo ucfirst($donor['status']); ?></span></td>
                    <td class="px-4 py-3 text-sm text-right font-medium">UGX <?php echo number_format($donor['total_donated']); ?></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/donors/view.php?id=<?php echo $donor['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/donors/edit.php?id=<?php echo $donor['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/donors/index.php?delete=<?php echo $donor['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this donor?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Donors', 'Manage donors and track donations', $content);
?>
