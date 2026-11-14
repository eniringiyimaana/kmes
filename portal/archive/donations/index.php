<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'donations'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM donations WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Donation deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting donation.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/donations/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$donation_type = sanitize($_GET['donation_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(dn.donation_number LIKE ? OR d.organization_name LIKE ? OR d.contact_first_name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "dn.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($donation_type) {
    $where_conditions[] = "dn.donation_type = ?";
    $params[] = $donation_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM donations dn LEFT JOIN contacts d ON dn.contact_id = d.id $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$donations = null;
if ($table_exists) {
    $sql = "SELECT dn.*, d.organization_name, d.contact_first_name, d.contact_last_name FROM donations dn LEFT JOIN contacts d ON dn.contact_id = d.id $where ORDER BY dn.donation_date DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    $stmt = $db->prepare($sql);
    if ($params) { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $donations = $stmt->get_result();
}

$total_donations = 0;
$total_amount = 0;

if ($table_exists) {
    $total_donations = getCount('donations');
    $amount_result = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM donations WHERE status = 'received'");
    $total_amount = $amount_result->fetch_assoc()['total'] ?? 0;
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('donations.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('donations.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('donations.delete') || $auth->hasPermission('members.delete');

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-money-bill-wave"></i> Donations</h1>
            <p class="text-gray-500 text-sm">Track and manage all donations</p>
        </div>
        <div class="flex gap-2">
            <?php if ($can_create): ?>
            <a href="<?php echo BASE_URL; ?>/donations/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Record Donation
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $flash_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : ($flash_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-blue-50 border border-blue-200 text-blue-700'); ?>">
    <?php echo htmlspecialchars($flash_message); ?>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
    <div class="stat-card">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-money-bill-wave text-blue-600"></i></div>
            <div><p class="text-2xl font-bold text-gray-800"><?php echo $total_donations; ?></p><p class="text-xs text-gray-500">Total Donations</p></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-coins text-green-600"></i></div>
            <div><p class="text-2xl font-bold text-gray-800">UGX <?php echo number_format($total_amount); ?></p><p class="text-xs text-gray-500">Total Received</p></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by number or donor..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
            <option value="received" <?php echo $status === 'received' ? 'selected' : ''; ?>>Received</option>
            <option value="acknowledged" <?php echo $status === 'acknowledged' ? 'selected' : ''; ?>>Acknowledged</option>
        </select>
        <select name="donation_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <option value="cash" <?php echo $donation_type === 'cash' ? 'selected' : ''; ?>>Cash</option>
            <option value="in_kind" <?php echo $donation_type === 'in_kind' ? 'selected' : ''; ?>>In-Kind</option>
            <option value="grant" <?php echo $donation_type === 'grant' ? 'selected' : ''; ?>>Grant</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/donations/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Donations Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Number</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Donor</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Donation tables not set up yet.</td></tr>
                <?php elseif (!$donations || $donations->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-money-bill-wave text-4xl block mb-2 text-gray-300"></i>No donations found.</td></tr>
                <?php else: ?>
                <?php while ($donation = $donations->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($donation['donation_number']); ?></td>
                    <td class="px-4 py-3 text-sm font-medium text-gray-800"><?php echo htmlspecialchars($donation['organization_name'] ?: ($donation['contact_first_name'] . ' ' . $donation['contact_last_name'])); ?></td>
                    <td class="px-4 py-3 text-sm"><?php echo date('M j, Y', strtotime($donation['donation_date'])); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600"><?php echo ucfirst($donation['donation_type']); ?></span></td>
                    <td class="px-4 py-3 text-sm text-right font-medium">UGX <?php echo number_format($donation['amount']); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $donation['status'] === 'received' ? 'bg-green-100 text-green-600' : ($donation['status'] === 'pending' ? 'bg-yellow-100 text-yellow-600' : 'bg-gray-100 text-gray-600'); ?>"><?php echo ucfirst($donation['status']); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/donations/view.php?id=<?php echo $donation['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/donations/edit.php?id=<?php echo $donation['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/donations/index.php?delete=<?php echo $donation['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this donation?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Donations', 'Track and manage all donations', $content);
?>
