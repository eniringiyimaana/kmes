<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Check if loan_repayments table exists
$table_check = $db->query("SHOW TABLES LIKE 'loan_repayments'");
$table_exists = $table_check && $table_check->num_rows > 0;

$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(lr.repayment_ref LIKE ? OR CONCAT(m.first_name, ' ', m.last_name) LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
    $types .= 'ss';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$total = 0;
$total_pages = 1;
$payments = null;

if ($table_exists) {
    // Get total count
    $count_sql = "SELECT COUNT(*) as total FROM loan_repayments lr
                  LEFT JOIN loans l ON lr.loan_id = l.id
                  LEFT JOIN members m ON l.member_id = m.id
                  $where";
    $count_stmt = $db->prepare($count_sql);
    if ($params) {
        $count_stmt->bind_param($types, ...$params);
    }
    $count_stmt->execute();
    $total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $total_pages = ceil($total / $limit);

    // Get payments
    $sql = "SELECT lr.*, 
                   l.loan_number,
                   CONCAT(m.first_name, ' ', m.last_name) as member_name,
                   m.member_number
            FROM loan_repayments lr
            LEFT JOIN loans l ON lr.loan_id = l.id
            LEFT JOIN members m ON l.member_id = m.id
            $where
            ORDER BY lr.payment_date DESC
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';

    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $payments = $stmt->get_result();
}

// Get summary stats
$total_payments = 0;
$total_amount = 0;
if ($table_exists) {
    $total_payments = getCount('loan_repayments');
    $total_amount = getSum('loan_repayments', 'amount_paid');
}

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-paper-plane"></i> Payments</h1>
            <p class="text-gray-500 text-sm">Track all loan repayments and payments</p>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Payments</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_payments); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Amount Collected</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_amount); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Average Payment</p>
        <p class="text-2xl font-bold text-purple-600">
            UGX <?php echo $total_payments > 0 ? number_format($total_amount / $total_payments) : 0; ?>
        </p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by reference or member..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/finance/payments.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Payments Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Reference</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Member</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Loan</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500">Amount</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500">Balance</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Method</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>
                        Loan repayments table does not exist. Please run the database setup first.
                    </td>
                </tr>
                <?php elseif (!$payments || $payments->num_rows === 0): ?>
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-inbox text-4xl block mb-2 text-gray-300"></i>
                        No payments found.
                        <?php if ($auth->hasPermission('loans.repay')): ?>
                        <div class="mt-4">
                            <a href="<?php echo BASE_URL; ?>/loans/index.php" class="text-blue-600 hover:underline">Go to Loans to record a payment</a>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endif; ?>
                <?php if ($payments): while ($payment = $payments->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo formatDate($payment['payment_date']); ?></td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($payment['repayment_ref']); ?></td>
                    <td class="px-4 py-3 font-medium text-gray-800"><?php echo htmlspecialchars($payment['member_name'] ?? 'N/A'); ?></td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($payment['loan_number']); ?></td>
                    <td class="px-4 py-3 text-sm text-right font-medium text-green-600">UGX <?php echo number_format($payment['amount_paid']); ?></td>
                    <td class="px-4 py-3 text-sm text-right">UGX <?php echo number_format($payment['balance_after']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                    <td class="px-4 py-3">
                        <a href="<?php echo BASE_URL; ?>/loans/view.php?id=<?php echo $payment['loan_id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                            <i class="fa-regular fa-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
        <div class="flex gap-1 flex-wrap">
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300">
                <i class="fa-solid fa-chevron-left"></i>
            </a>
            <?php endif; ?>
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            for ($i = $start_page; $i <= $end_page; $i++): 
            ?>
            <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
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
renderPage('Payments', 'Track all loan repayments and payments', $content);
?>