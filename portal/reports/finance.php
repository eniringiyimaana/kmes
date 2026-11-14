<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.view');

$db = Database::getInstance();

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$type = sanitize($_GET['type'] ?? 'summary');

// ============================================================
// FINANCIAL DATA
// ============================================================

// Total income and expenses
$total_income = getSum('financial_transactions', 'amount', "transaction_type = 'income' AND status = 'completed' AND YEAR(transaction_date) = $year");
$total_expenses = getSum('financial_transactions', 'amount', "transaction_type = 'expense' AND status = 'completed' AND YEAR(transaction_date) = $year");
$net_surplus = $total_income - $total_expenses;

// Income by category
$income_by_category = [];
$income_sql = "SELECT category, SUM(amount) as total 
               FROM financial_transactions 
               WHERE transaction_type = 'income' AND status = 'completed' AND YEAR(transaction_date) = ?
               GROUP BY category 
               ORDER BY total DESC";
$income_stmt = $db->prepare($income_sql);
$income_stmt->bind_param("i", $year);
$income_stmt->execute();
$income_result = $income_stmt->get_result();
while ($row = $income_result->fetch_assoc()) {
    $income_by_category[] = $row;
}

// Expenses by category
$expense_by_category = [];
$expense_sql = "SELECT category, SUM(amount) as total 
                FROM financial_transactions 
                WHERE transaction_type = 'expense' AND status = 'completed' AND YEAR(transaction_date) = ?
                GROUP BY category 
                ORDER BY total DESC";
$expense_stmt = $db->prepare($expense_sql);
$expense_stmt->bind_param("i", $year);
$expense_stmt->execute();
$expense_result = $expense_stmt->get_result();
while ($row = $expense_result->fetch_assoc()) {
    $expense_by_category[] = $row;
}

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

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-dollar-sign"></i> Financial Report</h1>
        <p class="text-gray-500 text-sm">Income, expenses, and budget analysis</p>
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

<!-- Summary -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Income</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_income); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Expenses</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_expenses); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Net Surplus</p>
        <p class="text-2xl font-bold <?php echo $net_surplus >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
            UGX <?php echo number_format($net_surplus); ?>
        </p>
    </div>
</div>

<!-- Monthly Breakdown -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Monthly Breakdown (<?php echo $year; ?>)</h3>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Month</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Income</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Expenses</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Surplus</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php 
                $monthly_data->data_seek(0);
                $has_data = false;
                while ($row = $monthly_data->fetch_assoc()): 
                    $has_data = true;
                    $surplus = $row['income'] - $row['expense'];
                ?>
                <tr>
                    <td class="px-4 py-2 font-medium"><?php echo $month_names[$row['month'] - 1]; ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($row['income']); ?></td>
                    <td class="px-4 py-2 text-right text-red-600">UGX <?php echo number_format($row['expense']); ?></td>
                    <td class="px-4 py-2 text-right <?php echo $surplus >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($surplus); ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if (!$has_data): ?>
                <tr>
                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">No data available for <?php echo $year; ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Income by Category -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Income by Category</h3>
    <?php if (empty($income_by_category)): ?>
    <p class="text-gray-500">No income data available.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Category</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Amount</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">% of Income</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($income_by_category as $row): 
                    $percentage = $total_income > 0 ? round(($row['total'] / $total_income) * 100, 1) : 0;
                ?>
                <tr>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($row['category']); ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($row['total']); ?></td>
                    <td class="px-4 py-2 text-right"><?php echo $percentage; ?>%</td>
                </tr>
                <?php endforeach; ?>
                <tr class="bg-gray-50 font-bold">
                    <td class="px-4 py-2">Total</td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($total_income); ?></td>
                    <td class="px-4 py-2 text-right">100%</td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Expenses by Category -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Expenses by Category</h3>
    <?php if (empty($expense_by_category)): ?>
    <p class="text-gray-500">No expense data available.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Category</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Amount</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">% of Expenses</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($expense_by_category as $row): 
                    $percentage = $total_expenses > 0 ? round(($row['total'] / $total_expenses) * 100, 1) : 0;
                ?>
                <tr>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($row['category']); ?></td>
                    <td class="px-4 py-2 text-right text-red-600">UGX <?php echo number_format($row['total']); ?></td>
                    <td class="px-4 py-2 text-right"><?php echo $percentage; ?>%</td>
                </tr>
                <?php endforeach; ?>
                <tr class="bg-gray-50 font-bold">
                    <td class="px-4 py-2">Total</td>
                    <td class="px-4 py-2 text-right text-red-600">UGX <?php echo number_format($total_expenses); ?></td>
                    <td class="px-4 py-2 text-right">100%</td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Financial Report', 'Income, expenses, and budget analysis', $content);
?>