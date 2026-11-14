<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Check if tables exist
$table_check = $db->query("SHOW TABLES LIKE 'loans'");
$table_exists = $table_check && $table_check->num_rows > 0;

// Get stats
$total_loans = 0;
$active_loans = 0;
$total_outstanding = 0;
$total_repayments = 0;

if ($table_exists) {
    $total_loans = getCount('loans');
    $active_loans = getCount('loans', "status = 'active'");
    $total_outstanding = getSum('loans', 'outstanding_balance', "status IN ('active', 'defaulted')");
    $total_repayments = getSum('loan_repayments', 'amount_paid');
}

// Get recent loans
$loans = null;
if ($table_exists) {
    $loans_sql = "SELECT l.*, lp.product_name, CONCAT(m.first_name, ' ', m.last_name) as member_name
                  FROM loans l
                  JOIN loan_applications la ON l.application_id = la.id
                  JOIN loan_products lp ON la.loan_product_id = lp.id
                  LEFT JOIN members m ON l.member_id = m.id
                  ORDER BY l.created_at DESC
                  LIMIT 10";
    $loans = $db->query($loans_sql);
}

$can_create = $auth->hasPermission('loans.create') || $auth->hasPermission('members.create');

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-hand-holding-dollar"></i> Loans Dashboard</h1>
            <p class="text-gray-500 text-sm">Manage loan products, applications, and repayments</p>
        </div>
        <div class="flex gap-2">
            <?php if ($can_create): ?>
            <a href="<?php echo BASE_URL; ?>/loans/apply.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Apply for Loan
            </a>
            <a href="<?php echo BASE_URL; ?>/loans/products.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-list"></i> Products
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-file-invoice"></i> Total Loans</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_loans); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-clock"></i> Active Loans</p>
        <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($active_loans); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-credit-card"></i> Outstanding</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_outstanding); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-hand-holding-dollar"></i> Repayments</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_repayments); ?></p>
    </div>
</div>

<!-- Quick Links to Other Financial Modules -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <a href="<?php echo BASE_URL; ?>/finance/index.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-dollar-sign text-2xl text-green-600 mb-2 block"></i>
        <span class="text-sm font-medium">Finance Dashboard</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/savings/index.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-wallet text-2xl text-blue-600 mb-2 block"></i>
        <span class="text-sm font-medium">Savings</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/finance/reports.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-file-pie-chart text-2xl text-purple-600 mb-2 block"></i>
        <span class="text-sm font-medium">Financial Reports</span>
    </a>
</div>

<!-- Recent Loans -->
<div class="stat-card">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Recent Loans</h3>
    
    <?php if (!$table_exists): ?>
    <div class="text-center py-8 text-gray-500">
        <i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>
        Loan tables not set up yet. Please run the database setup first.
    </div>
    <?php elseif (!$loans || $loans->num_rows === 0): ?>
    <div class="text-center py-8 text-gray-500">
        <i class="fa-solid fa-hand-holding-dollar text-4xl block mb-2 text-gray-300"></i>
        No loans found.
    </div>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Product</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Amount</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Outstanding</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($loan = $loans->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-800"><?php echo htmlspecialchars($loan['member_name'] ?? 'N/A'); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($loan['product_name']); ?></td>
                    <td class="px-4 py-2 text-sm text-right">UGX <?php echo number_format($loan['amount_disbursed']); ?></td>
                    <td class="px-4 py-2 text-sm text-right <?php echo $loan['outstanding_balance'] > 0 ? 'text-red-600' : 'text-green-600'; ?>">
                        UGX <?php echo number_format($loan['outstanding_balance']); ?>
                    </td>
                    <td class="px-4 py-2"><?php echo getStatusBadge($loan['status']); ?></td>
                    <td class="px-4 py-2">
                        <a href="<?php echo BASE_URL; ?>/loans/view.php?id=<?php echo $loan['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                            <i class="fa-regular fa-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Loans Dashboard', 'Manage loan products, applications, and repayments', $content);
?>