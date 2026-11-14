<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Check if tables exist
$table_check = $db->query("SHOW TABLES LIKE 'savings_accounts'");
$table_exists = $table_check && $table_check->num_rows > 0;

// Get stats
$total_accounts = 0;
$total_balance = 0;
$active_accounts = 0;
$total_deposits = 0;
$total_withdrawals = 0;

if ($table_exists) {
    $total_accounts = getCount('savings_accounts');
    $total_balance = getSum('savings_accounts', 'current_balance', "status = 'active'");
    $active_accounts = getCount('savings_accounts', "status = 'active'");
    
    $deposits = getSum('savings_transactions', 'amount', "transaction_type = 'deposit'");
    $withdrawals = getSum('savings_transactions', 'amount', "transaction_type = 'withdrawal'");
    $total_deposits = $deposits ?: 0;
    $total_withdrawals = $withdrawals ?: 0;
}

// Get recent transactions
$transactions = null;
if ($table_exists) {
    $transactions_sql = "SELECT st.*, 
                                sa.account_number, sa.account_name,
                                CONCAT(m.first_name, ' ', m.last_name) as member_name
                         FROM savings_transactions st
                         JOIN savings_accounts sa ON st.account_id = sa.id
                         LEFT JOIN members m ON sa.member_id = m.id
                         ORDER BY st.created_at DESC
                         LIMIT 10";
    $transactions = $db->query($transactions_sql);
}

$can_create = $auth->hasPermission('savings.deposit') || $auth->hasPermission('members.create');

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-wallet"></i> Savings Dashboard</h1>
            <p class="text-gray-500 text-sm">Manage member savings accounts and transactions</p>
        </div>
        <div class="flex gap-2">
            <?php if ($can_create): ?>
            <a href="<?php echo BASE_URL; ?>/savings/deposit.php" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Deposit
            </a>
            <a href="<?php echo BASE_URL; ?>/savings/withdraw.php" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-minus-circle"></i> Withdraw
            </a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/savings/reports.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-file-pie-chart"></i> Reports
            </a>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-users"></i> Total Accounts</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_accounts); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-wallet"></i> Total Savings</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_balance); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-arrow-up text-green-500"></i> Total Deposits</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_deposits); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-arrow-down text-red-500"></i> Total Withdrawals</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_withdrawals); ?></p>
    </div>
</div>

<!-- Quick Actions -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <a href="<?php echo BASE_URL; ?>/savings/accounts.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-list text-2xl text-blue-600 mb-2 block"></i>
        <span class="text-sm font-medium">View All Accounts</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/savings/deposit.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-arrow-right-to-bracket text-2xl text-green-600 mb-2 block"></i>
        <span class="text-sm font-medium">Make Deposit</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/savings/withdraw.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-arrow-right-from-bracket text-2xl text-red-600 mb-2 block"></i>
        <span class="text-sm font-medium">Process Withdrawal</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/savings/groups.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-people-group text-2xl text-purple-600 mb-2 block"></i>
        <span class="text-sm font-medium">Savings Groups</span>
    </a>
</div>

<!-- Quick Links to Other Financial Modules -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <a href="<?php echo BASE_URL; ?>/finance/index.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-dollar-sign text-2xl text-green-600 mb-2 block"></i>
        <span class="text-sm font-medium">Finance Dashboard</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/loans/index.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-hand-holding-dollar text-2xl text-orange-600 mb-2 block"></i>
        <span class="text-sm font-medium">Loans</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/finance/reports.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-file-pie-chart text-2xl text-purple-600 mb-2 block"></i>
        <span class="text-sm font-medium">Financial Reports</span>
    </a>
</div>

<!-- Recent Transactions -->
<div class="stat-card">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-lg font-semibold text-gray-800">Recent Transactions</h3>
        <a href="<?php echo BASE_URL; ?>/savings/transactions.php" class="text-blue-600 hover:text-blue-800 text-sm">View All</a>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Date</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Account</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Type</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Amount</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Balance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$transactions || $transactions->num_rows === 0): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">No transactions found.</td>
                </tr>
                <?php else: ?>
                <?php while ($txn = $transactions->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($txn['transaction_date']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-800"><?php echo htmlspecialchars($txn['member_name'] ?? 'N/A'); ?></td>
                    <td class="px-4 py-2 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($txn['account_number']); ?></td>
                    <td class="px-4 py-2">
                        <?php if ($txn['transaction_type'] === 'deposit'): ?>
                        <span class="text-green-600"><i class="fa-solid fa-arrow-up"></i> Deposit</span>
                        <?php else: ?>
                        <span class="text-red-600"><i class="fa-solid fa-arrow-down"></i> Withdrawal</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-2 text-sm text-right <?php echo $txn['transaction_type'] === 'deposit' ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($txn['amount']); ?>
                    </td>
                    <td class="px-4 py-2 text-sm text-right font-medium">UGX <?php echo number_format($txn['balance_after']); ?></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Savings Dashboard', 'Manage member savings accounts and transactions', $content);
?>