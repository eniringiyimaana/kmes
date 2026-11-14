<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('loans.view');

$db = Database::getInstance();
$loan_id = (int)($_GET['id'] ?? 0);

if (!$loan_id) {
    header('Location: ' . BASE_URL . '/loans/index.php');
    exit;
}

// Get loan details
$sql = "SELECT l.*, 
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number, m.phone, m.email,
               lp.product_name,
               la.application_ref,
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name
        FROM loans l
        LEFT JOIN members m ON l.member_id = m.id
        LEFT JOIN loan_applications la ON l.application_id = la.id
        LEFT JOIN loan_products lp ON la.loan_product_id = lp.id
        LEFT JOIN users u ON l.created_by = u.id
        WHERE l.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $loan_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();

if (!$loan) {
    header('Location: ' . BASE_URL . '/loans/index.php');
    exit;
}

// Get repayments
$repayments_sql = "SELECT * FROM loan_repayments WHERE loan_id = ? ORDER BY payment_date DESC";
$repayments_stmt = $db->prepare($repayments_sql);
$repayments_stmt->bind_param("i", $loan_id);
$repayments_stmt->execute();
$repayments = $repayments_stmt->get_result();

$total_paid = getSum('loan_repayments', 'amount_paid', "loan_id = $loan_id");

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/loans/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Loans
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($loan['loan_number']); ?></span>
                <?php echo getStatusBadge($loan['status']); ?>
                <span class="text-sm text-gray-500"><?php echo htmlspecialchars($loan['product_name']); ?></span>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($loan['member_name']); ?></h1>
            <p class="text-gray-500">#<?php echo htmlspecialchars($loan['member_number']); ?></p>
        </div>
        <div class="flex gap-2">
            <?php if ($loan['status'] === 'active'): ?>
            <a href="<?php echo BASE_URL; ?>/loans/repay.php?id=<?php echo $loan['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-hand-holding-dollar"></i> Record Payment
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Loan Summary -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Disbursed Amount</p>
        <p class="text-2xl font-bold text-blue-600">UGX <?php echo number_format($loan['amount_disbursed']); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Repayable</p>
        <p class="text-2xl font-bold text-gray-800">UGX <?php echo number_format($loan['total_repayable']); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Paid</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_paid); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Outstanding Balance</p>
        <p class="text-2xl font-bold <?php echo $loan['outstanding_balance'] > 0 ? 'text-red-600' : 'text-green-600'; ?>">
            UGX <?php echo number_format($loan['outstanding_balance']); ?>
        </p>
    </div>
</div>

<!-- Progress Bar -->
<div class="bg-white rounded-lg border border-gray-200 p-4 mb-6">
    <div class="flex justify-between text-sm mb-1">
        <span class="text-gray-500">Repayment Progress</span>
        <span class="font-medium"><?php echo $loan['total_repayable'] > 0 ? number_format(($total_paid / $loan['total_repayable']) * 100, 1) : 0; ?>%</span>
    </div>
    <div class="w-full bg-gray-200 rounded-full h-2">
        <div class="bg-<?php echo ($total_paid / $loan['total_repayable']) > 0.9 ? 'green' : 'blue'; ?>-600 h-2 rounded-full" 
             style="width: <?php echo min(($total_paid / $loan['total_repayable']) * 100, 100); ?>%">
        </div>
    </div>
    <div class="flex justify-between text-xs text-gray-500 mt-1">
        <span>Disbursed: <?php echo formatDate($loan['disbursement_date']); ?></span>
        <span>Due: <?php echo formatDate($loan['repayment_end_date']); ?></span>
    </div>
</div>

<!-- Repayment Schedule -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Repayment History</h3>
    
    <?php if ($repayments->num_rows === 0): ?>
    <p class="text-gray-500 text-center py-4">No repayments recorded yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Date</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Reference</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Amount</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Balance After</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Method</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Notes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($repayment = $repayments->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($repayment['payment_date']); ?></td>
                    <td class="px-4 py-2 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($repayment['repayment_ref']); ?></td>
                    <td class="px-4 py-2 text-sm text-right font-medium text-green-600">UGX <?php echo number_format($repayment['amount_paid']); ?></td>
                    <td class="px-4 py-2 text-sm text-right">UGX <?php echo number_format($repayment['balance_after']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo ucfirst(str_replace('_', ' ', $repayment['payment_method'])); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-500"><?php echo htmlspecialchars($repayment['notes'] ?? ''); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Loan Details', 'View loan details and repayment history', $content);
?>