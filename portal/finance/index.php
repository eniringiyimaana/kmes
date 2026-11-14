<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'transactions'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM transactions WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Transaction deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting transaction.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/finance/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$transaction_type = sanitize($_GET['transaction_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(t.transaction_code LIKE ? OR t.description LIKE ? OR t.reference_number LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "t.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($transaction_type) {
    $where_conditions[] = "t.transaction_type = ?";
    $params[] = $transaction_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM transactions t $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$transactions = null;
if ($table_exists) {
    $sql = "SELECT t.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name, c.organization_name, c.contact_first_name, c.contact_last_name
            FROM transactions t 
            LEFT JOIN users u ON t.created_by = u.id 
            LEFT JOIN contacts c ON t.contact_id = c.id 
            $where 
            ORDER BY t.transaction_date DESC 
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $transactions = $stmt->get_result();
}

$total_transactions = 0;
$total_income = 0;
$total_expenses = 0;
$type_counts = [];

if ($table_exists) {
    $total_transactions = getCount('transactions');
    
    $income_result = $db->query("SELECT SUM(amount) as total FROM transactions WHERE transaction_type IN ('donation','income','grant') AND status = 'completed'");
    $total_income = $income_result->fetch_assoc()['total'] ?? 0;
    
    $expense_result = $db->query("SELECT SUM(amount) as total FROM transactions WHERE transaction_type = 'expense' AND status = 'completed'");
    $total_expenses = $expense_result->fetch_assoc()['total'] ?? 0;
    
    $type_result = $db->query("SELECT transaction_type, COUNT(*) as count FROM transactions GROUP BY transaction_type");
    while ($row = $type_result->fetch_assoc()) {
        $type_counts[$row['transaction_type']] = $row['count'];
    }
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('finance.create') || $auth->hasPermission('donations.create');
$can_edit = $auth->hasPermission('finance.edit') || $auth->hasPermission('donations.edit');
$can_delete = $auth->hasPermission('finance.delete') || $auth->hasPermission('donations.delete');

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-money-bill"></i> Finance</h1>
            <p class="text-gray-500 text-sm">Manage transactions, donations, income, and expenses</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/finance/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-plus-circle"></i> Add Transaction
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
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-money-bill text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_transactions; ?></p><p class="text-xs text-gray-500">Total</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-arrow-trend-up text-green-600"></i></div><div><p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_income); ?></p><p class="text-xs text-gray-500">Income</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center"><i class="fa-solid fa-arrow-trend-down text-red-600"></i></div><div><p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_expenses); ?></p><p class="text-xs text-gray-500">Expenses</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center"><i class="fa-solid fa-gift text-purple-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['donation'] ?? 0; ?></p><p class="text-xs text-gray-500">Donations</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center"><i class="fa-solid fa-file-invoice-dollar text-yellow-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['income'] ?? 0; ?></p><p class="text-xs text-gray-500">Income</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-orange-100 flex items-center justify-center"><i class="fa-solid fa-receipt text-orange-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['expense'] ?? 0; ?></p><p class="text-xs text-gray-500">Expenses</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by code, description, or reference..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="transaction_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <option value="donation" <?php echo $transaction_type === 'donation' ? 'selected' : ''; ?>>Donation</option>
            <option value="income" <?php echo $transaction_type === 'income' ? 'selected' : ''; ?>>Income</option>
            <option value="expense" <?php echo $transaction_type === 'expense' ? 'selected' : ''; ?>>Expense</option>
            <option value="grant" <?php echo $transaction_type === 'grant' ? 'selected' : ''; ?>>Grant</option>
            <option value="transfer" <?php echo $transaction_type === 'transfer' ? 'selected' : ''; ?>>Transfer</option>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            <option value="refunded" <?php echo $status === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/finance/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Transactions Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Transactions table not set up yet. Run the migration first.</td></tr>
                <?php elseif (!$transactions || $transactions->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-money-bill text-4xl block mb-2 text-gray-300"></i>No transactions found.</td></tr>
                <?php else: ?>
                <?php while ($transaction = $transactions->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($transaction['transaction_code']); ?></td>
                    <td class="px-4 py-3">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($transaction['description'] ?? ''); ?></p>
                            <?php if($transaction['organization_name'] || $transaction['contact_first_name']): ?>
                            <p class="text-xs text-gray-400"><?php echo htmlspecialchars($transaction['organization_name'] ?: ($transaction['contact_first_name'] . ' ' . $transaction['contact_last_name'])); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full <?php 
                            echo $transaction['transaction_type'] === 'donation' ? 'bg-purple-100 text-purple-600' : 
                                ($transaction['transaction_type'] === 'income' ? 'bg-green-100 text-green-600' : 
                                ($transaction['transaction_type'] === 'expense' ? 'bg-red-100 text-red-600' : 
                                ($transaction['transaction_type'] === 'grant' ? 'bg-blue-100 text-blue-600' : 'bg-gray-100 text-gray-600'))); 
                        ?>"><?php echo ucfirst($transaction['transaction_type']); ?></span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo date('d M Y', strtotime($transaction['transaction_date'])); ?></td>
                    <td class="px-4 py-3 text-sm font-medium <?php echo in_array($transaction['transaction_type'], ['donation','income','grant']) ? 'text-green-600' : 'text-red-600'; ?>">UGX <?php echo number_format($transaction['amount']); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $transaction['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($transaction['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : ($transaction['status'] === 'refunded' ? 'bg-yellow-100 text-yellow-600' : 'bg-blue-100 text-blue-600')); ?>"><?php echo ucfirst($transaction['status']); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/finance/view.php?id=<?php echo $transaction['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/finance/edit.php?id=<?php echo $transaction['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/finance/index.php?delete=<?php echo $transaction['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this transaction?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Finance', 'Manage all transactions', $content);