<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$search = sanitize($_GET['search'] ?? '');
$type = sanitize($_GET['type'] ?? '');
$date_from = sanitize($_GET['date_from'] ?? '');
$date_to = sanitize($_GET['date_to'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(st.transaction_ref LIKE ? OR sa.account_number LIKE ? OR CONCAT(m.first_name, ' ', m.last_name) LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($type) {
    $where_conditions[] = "st.transaction_type = ?";
    $params[] = $type;
    $types .= 's';
}

if ($date_from) {
    $where_conditions[] = "st.transaction_date >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if ($date_to) {
    $where_conditions[] = "st.transaction_date <= ?";
    $params[] = $date_to;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM savings_transactions st 
              JOIN savings_accounts sa ON st.account_id = sa.id
              LEFT JOIN members m ON sa.member_id = m.id
              $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Get transactions
$sql = "SELECT st.*, 
               sa.account_number, sa.account_name,
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number
        FROM savings_transactions st
        JOIN savings_accounts sa ON st.account_id = sa.id
        LEFT JOIN members m ON sa.member_id = m.id
        $where
        ORDER BY st.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$transactions = $stmt->get_result();

// Get summary stats
$total_deposits = getSum('savings_transactions', 'amount', "transaction_type = 'deposit'");
$total_withdrawals = getSum('savings_transactions', 'amount', "transaction_type = 'withdrawal'");

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-list"></i> All Transactions</h1>
            <p class="text-gray-500 text-sm">View all savings transactions</p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/savings/deposit.php" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 text-sm">
                <i class="fa-solid fa-plus"></i> Deposit
            </a>
            <a href="<?php echo BASE_URL; ?>/savings/withdraw.php" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 text-sm">
                <i class="fa-solid fa-minus"></i> Withdraw
            </a>
        </div>
    </div>
</div>

<!-- Summary Stats -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Transactions</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Deposits</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_deposits); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Withdrawals</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_withdrawals); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Net Savings</p>
        <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($total_deposits - $total_withdrawals); ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[150px]">
            <input type="text" name="search" placeholder="Search by ref, account, member..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="type" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Types</option>
            <option value="deposit" <?php echo $type === 'deposit' ? 'selected' : ''; ?>>Deposits</option>
            <option value="withdrawal" <?php echo $type === 'withdrawal' ? 'selected' : ''; ?>>Withdrawals</option>
        </select>
        <input type="date" name="date_from" class="px-3 py-2 border border-gray-300 rounded-lg"
               value="<?php echo htmlspecialchars($date_from); ?>" placeholder="From">
        <input type="date" name="date_to" class="px-3 py-2 border border-gray-300 rounded-lg"
               value="<?php echo htmlspecialchars($date_to); ?>" placeholder="To">
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/savings/transactions.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Transactions Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Reference</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Member</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Account</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Type</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500">Amount</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500">Balance</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Authorized</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($transactions->num_rows === 0): ?>
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-inbox text-4xl block mb-2 text-gray-300"></i>
                        No transactions found.
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($txn = $transactions->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo formatDate($txn['transaction_date']); ?></td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($txn['transaction_ref']); ?></td>
                    <td class="px-4 py-3 font-medium text-gray-800"><?php echo htmlspecialchars($txn['member_name'] ?? 'N/A'); ?></td>
                    <td class="px-4 py-3 text-sm font-mono text-blue-600"><?php echo htmlspecialchars($txn['account_number']); ?></td>
                    <td class="px-4 py-3">
                        <?php if ($txn['transaction_type'] === 'deposit'): ?>
                        <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-600">
                            <i class="fa-solid fa-arrow-up"></i> Deposit
                        </span>
                        <?php else: ?>
                        <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-600">
                            <i class="fa-solid fa-arrow-down"></i> Withdrawal
                        </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-right <?php echo $txn['transaction_type'] === 'deposit' ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($txn['amount']); ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-right font-medium">UGX <?php echo number_format($txn['balance_after']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-500"><?php echo htmlspecialchars($txn['authorized_by'] ?? 'System'); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
        <div class="flex gap-1 flex-wrap">
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $date_from ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo $date_to ? '&date_to=' . urlencode($date_to) : ''; ?>" 
               class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300">
                <i class="fa-solid fa-chevron-left"></i>
            </a>
            <?php endif; ?>
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            for ($i = $start_page; $i <= $end_page; $i++): 
            ?>
            <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $date_from ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo $date_to ? '&date_to=' . urlencode($date_to) : ''; ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $date_from ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo $date_to ? '&date_to=' . urlencode($date_to) : ''; ?>" 
               class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300">
                <i class="fa-solid fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('All Transactions', 'View all savings transactions', $content);
?>