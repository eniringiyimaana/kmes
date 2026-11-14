<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.view');

$db = Database::getInstance();

// Get date range
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// ============================================================
// MEMBERS SUMMARY
// ============================================================
$total_members = getCount('members');
$members_by_status = [];
$status_query = "SELECT status, COUNT(*) as count FROM members GROUP BY status";
$status_result = $db->query($status_query);
while ($row = $status_result->fetch_assoc()) {
    $members_by_status[$row['status']] = $row['count'];
}

// Members by category
$category_query = "SELECT c.category_name, COUNT(m.id) as count 
                   FROM members m 
                   LEFT JOIN membership_categories c ON m.category_id = c.id 
                   GROUP BY m.category_id";
$category_result = $db->query($category_query);
$members_by_category = [];
while ($row = $category_result->fetch_assoc()) {
    $members_by_category[] = $row;
}

// ============================================================
// ENTERPRISES SUMMARY
// ============================================================
$total_enterprises = getCount('enterprises');
$enterprises_by_status = [];
$ent_status_query = "SELECT status, COUNT(*) as count FROM enterprises GROUP BY status";
$ent_status_result = $db->query($ent_status_query);
while ($row = $ent_status_result->fetch_assoc()) {
    $enterprises_by_status[$row['status']] = $row['count'];
}

// ============================================================
// FINANCE SUMMARY
// ============================================================
$total_income = getSum('financial_transactions', 'amount', "transaction_type = 'income' AND status = 'completed' AND YEAR(transaction_date) = $year");
$total_expenses = getSum('financial_transactions', 'amount', "transaction_type = 'expense' AND status = 'completed' AND YEAR(transaction_date) = $year");

// Monthly breakdown
$monthly_sql = "SELECT MONTH(transaction_date) as month,
                       SUM(CASE WHEN transaction_type = 'income' AND status = 'completed' THEN amount ELSE 0 END) as income,
                       SUM(CASE WHEN transaction_type = 'expense' AND status = 'completed' THEN amount ELSE 0 END) as expense
                FROM financial_transactions
                WHERE YEAR(transaction_date) = ?
                GROUP BY MONTH(transaction_date)
                ORDER BY MONTH(transaction_date) ASC";
$monthly_stmt = $db->prepare($monthly_sql);
$monthly_stmt->bind_param("i", $year);
$monthly_stmt->execute();
$monthly_data = $monthly_stmt->get_result();

// ============================================================
// TRAINING SUMMARY
// ============================================================
$total_courses = getCount('training_programs') + getCount('training_courses', "is_active = 1");
$total_sessions = getCount('training_sessions');
$total_registrations = getCount('program_participants') + getCount('training_registrations');
$total_completed = getCount('program_participants', "status = 'completed'") + getCount('training_registrations', "attendance_status = 'completed'");

// ============================================================
// LOANS SUMMARY
// ============================================================
$total_loans = getCount('loans');
$active_loans = getCount('loans', "status = 'active'");
$total_loan_amount = getSum('loans', 'amount_disbursed');
$total_loan_repayments = getSum('loan_repayments', 'amount_paid');

// ============================================================
// SAVINGS SUMMARY
// ============================================================
$total_savings = getSum('savings_accounts', 'current_balance', "status = 'active'");
$total_deposits = getSum('savings_transactions', 'amount', "transaction_type = 'deposit' AND YEAR(transaction_date) = $year");
$total_withdrawals = getSum('savings_transactions', 'amount', "transaction_type = 'withdrawal' AND YEAR(transaction_date) = $year");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-file-lines"></i> Summary Report</h1>
        <p class="text-gray-500 text-sm">Overall system summary for <?php echo $year; ?></p>
    </div>
    <div class="flex gap-2">
        <a href="<?php echo BASE_URL; ?>/reports/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <form method="GET" class="flex gap-2">
            <select name="year" class="px-3 py-2 border border-gray-300 rounded-lg">
                <?php for ($y = date('Y') - 3; $y <= date('Y'); $y++): ?>
                <option value="<?php echo $y; ?>" <?php echo $year === $y ? 'selected' : ''; ?>>
                    <?php echo $y; ?>
                </option>
                <?php endfor; ?>
            </select>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-filter"></i> Apply
            </button>
        </form>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Members Section -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-users text-blue-600"></i> Members Overview</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="text-center">
            <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_members); ?></p>
            <p class="text-sm text-gray-500">Total Members</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-green-600"><?php echo number_format($members_by_status['active'] ?? 0); ?></p>
            <p class="text-sm text-gray-500">Active</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($members_by_status['pending'] ?? 0); ?></p>
            <p class="text-sm text-gray-500">Pending</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-red-600"><?php echo number_format($members_by_status['suspended'] ?? 0); ?></p>
            <p class="text-sm text-gray-500">Suspended</p>
        </div>
    </div>
    <?php if (!empty($members_by_category)): ?>
    <div class="mt-4 pt-4 border-t border-gray-200">
        <p class="text-sm font-medium text-gray-700 mb-2">By Category:</p>
        <div class="flex flex-wrap gap-4">
            <?php foreach ($members_by_category as $cat): ?>
            <span class="text-sm bg-gray-100 px-3 py-1 rounded-full">
                <?php echo htmlspecialchars($cat['category_name'] ?? 'Uncategorized'); ?>: <?php echo $cat['count']; ?>
            </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Enterprises Section -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-building text-purple-600"></i> Enterprises Overview</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="text-center">
            <p class="text-2xl font-bold text-purple-600"><?php echo number_format($total_enterprises); ?></p>
            <p class="text-sm text-gray-500">Total Enterprises</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-green-600"><?php echo number_format($enterprises_by_status['active'] ?? 0); ?></p>
            <p class="text-sm text-gray-500">Active</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($enterprises_by_status['proposed'] ?? 0); ?></p>
            <p class="text-sm text-gray-500">Proposed</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-red-600"><?php echo number_format($enterprises_by_status['closed'] ?? 0); ?></p>
            <p class="text-sm text-gray-500">Closed</p>
        </div>
    </div>
</div>

<!-- Finance Section -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-dollar-sign text-green-600"></i> Finance Overview (<?php echo $year; ?>)</h2>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
        <div class="text-center">
            <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_income); ?></p>
            <p class="text-sm text-gray-500">Total Income</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_expenses); ?></p>
            <p class="text-sm text-gray-500">Total Expenses</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold <?php echo ($total_income - $total_expenses) >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                UGX <?php echo number_format($total_income - $total_expenses); ?>
            </p>
            <p class="text-sm text-gray-500">Net Surplus</p>
        </div>
    </div>
    <?php if ($monthly_data->num_rows > 0): ?>
    <div class="mt-4 pt-4 border-t border-gray-200">
        <p class="text-sm font-medium text-gray-700 mb-2">Monthly Breakdown:</p>
        <div class="grid grid-cols-6 md:grid-cols-12 gap-2">
            <?php 
            $months = [];
            while ($row = $monthly_data->fetch_assoc()) {
                $months[$row['month']] = $row;
            }
            $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            for ($m = 1; $m <= 12; $m++):
                $data = $months[$m] ?? ['income' => 0, 'expense' => 0];
            ?>
            <div class="text-center">
                <span class="text-xs text-gray-500"><?php echo $month_names[$m-1]; ?></span>
                <p class="text-xs font-bold <?php echo ($data['income'] - $data['expense']) >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                    <?php echo number_format(($data['income'] - $data['expense']) / 1000, 0); ?>K
                </p>
            </div>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Training Section -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-graduation-cap text-orange-600"></i> Training Overview</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="text-center">
            <p class="text-2xl font-bold text-orange-600"><?php echo number_format($total_courses); ?></p>
            <p class="text-sm text-gray-500">Programs &amp; Courses</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_sessions); ?></p>
            <p class="text-sm text-gray-500">Sessions</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($total_registrations); ?></p>
            <p class="text-sm text-gray-500">Enrolments</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-green-600"><?php echo number_format($total_completed); ?></p>
            <p class="text-sm text-gray-500">Completed</p>
        </div>
    </div>
</div>

<!-- Loans Section -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-hand-holding-dollar text-red-600"></i> Loans Overview</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="text-center">
            <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_loans); ?></p>
            <p class="text-sm text-gray-500">Total Loans</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($active_loans); ?></p>
            <p class="text-sm text-gray-500">Active</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($total_loan_amount); ?></p>
            <p class="text-sm text-gray-500">Total Disbursed</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_loan_repayments); ?></p>
            <p class="text-sm text-gray-500">Repayments</p>
        </div>
    </div>
</div>

<!-- Savings Section -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-wallet text-emerald-600"></i> Savings Overview</h2>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
        <div class="text-center">
            <p class="text-2xl font-bold text-emerald-600">UGX <?php echo number_format($total_savings); ?></p>
            <p class="text-sm text-gray-500">Total Savings</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_deposits); ?></p>
            <p class="text-sm text-gray-500">Deposits (<?php echo $year; ?>)</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_withdrawals); ?></p>
            <p class="text-sm text-gray-500">Withdrawals (<?php echo $year; ?>)</p>
        </div>
    </div>
</div>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Summary Report', 'Overall system summary', $content);
?>