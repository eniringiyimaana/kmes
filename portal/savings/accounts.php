<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(sa.account_number LIKE ? OR sa.account_name LIKE ? OR CONCAT(m.first_name, ' ', m.last_name) LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "sa.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM savings_accounts sa $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Get accounts
$sql = "SELECT sa.*, 
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number
        FROM savings_accounts sa
        LEFT JOIN members m ON sa.member_id = m.id
        $where
        ORDER BY sa.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$accounts = $stmt->get_result();

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-list"></i> Savings Accounts</h1>
            <p class="text-gray-500 text-sm">Manage all member savings accounts</p>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by account number, name, member..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Status</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            <option value="closed" <?php echo $status === 'closed' ? 'selected' : ''; ?>>Closed</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/savings/accounts.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Accounts Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balance</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Opened</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($accounts->num_rows === 0): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">No savings accounts found.</td>
                </tr>
                <?php endif; ?>
                <?php while ($acc = $accounts->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3 font-mono text-sm text-blue-600"><?php echo htmlspecialchars($acc['account_number']); ?></td>
                    <td class="px-4 py-3">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($acc['member_name'] ?? 'N/A'); ?></p>
                            <p class="text-xs text-gray-500">#<?php echo htmlspecialchars($acc['member_number'] ?? ''); ?></p>
                        </div>
                    </td>
                    <td class="px-4 py-3 font-bold text-green-600">UGX <?php echo number_format($acc['current_balance']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo formatDate($acc['opened_date']); ?></td>
                    <td class="px-4 py-3"><?php echo getStatusBadge($acc['status']); ?></td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <a href="<?php echo BASE_URL; ?>/savings/account_view.php?id=<?php echo $acc['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-regular fa-eye"></i> View
                            </a>
                            <a href="<?php echo BASE_URL; ?>/savings/deposit.php?account_id=<?php echo $acc['id']; ?>" class="text-green-600 hover:text-green-800 text-sm">
                                <i class="fa-solid fa-plus"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/savings/withdraw.php?account_id=<?php echo $acc['id']; ?>" class="text-red-600 hover:text-red-800 text-sm">
                                <i class="fa-solid fa-minus"></i>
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
            <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Savings Accounts', 'Manage all member savings accounts', $content);
?>