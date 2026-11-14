<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();
$account_id = (int)($_GET['id'] ?? 0);

if (!$account_id) {
    header('Location: ' . BASE_URL . '/savings/accounts.php');
    exit;
}

$sql = "SELECT sa.*, 
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number, m.phone, m.email
        FROM savings_accounts sa
        LEFT JOIN members m ON sa.member_id = m.id
        WHERE sa.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $account_id);
$stmt->execute();
$account = $stmt->get_result()->fetch_assoc();

if (!$account) {
    header('Location: ' . BASE_URL . '/savings/accounts.php');
    exit;
}

// Get transactions
$txn_sql = "SELECT * FROM savings_transactions WHERE account_id = ? ORDER BY created_at DESC LIMIT 50";
$txn_stmt = $db->prepare($txn_sql);
$txn_stmt->bind_param("i", $account_id);
$txn_stmt->execute();
$transactions = $txn_stmt->get_result();

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/savings/accounts.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Accounts
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($account['account_number']); ?></span>
                <?php echo getStatusBadge($account['status']); ?>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($account['account_name']); ?></h1>
            <p class="text-gray-500">Member: <?php echo htmlspecialchars($account['member_name'] ?? 'N/A'); ?></p>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-600">
                <span><i class="fa-regular fa-calendar"></i> Opened: <?php echo formatDate($account['opened_date']); ?></span>
                <?php if ($account['member_number']): ?>
                <span><i class="fa-solid fa-id-card"></i> #<?php echo htmlspecialchars($account['member_number']); ?></span>
                <?php endif; ?>
                <?php if ($account['phone']): ?>
                <span><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($account['phone']); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/savings/deposit.php?account_id=<?php echo $account['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-plus"></i> Deposit
            </a>
            <a href="<?php echo BASE_URL; ?>/savings/withdraw.php?account_id=<?php echo $account['id']; ?>" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-minus"></i> Withdraw
            </a>
        </div>
    </div>
</div>

<!-- Balance Card -->
<div class="bg-gradient-to-r from-green-600 to-green-700 rounded-lg p-6 mb-6 text-white">
    <p class="text-sm opacity-80">Current Balance</p>
    <p class="text-4xl font-bold">UGX <?php echo number_format($account['current_balance']); ?></p>
    <p class="text-xs opacity-60 mt-2">Opening Balance: UGX <?php echo number_format($account['opening_balance']); ?></p>
</div>

<!-- Transactions -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Transaction History</h3>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Date</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Reference</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Type</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Amount</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Balance</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Notes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($transactions->num_rows === 0): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">No transactions found.</td>
                </tr>
                <?php endif; ?>
                <?php while ($txn = $transactions->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($txn['transaction_date']); ?></td>
                    <td class="px-4 py-2 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($txn['transaction_ref']); ?></td>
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
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($txn['description'] ?? ''); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Account Details', 'View savings account details and transactions', $content);
?>