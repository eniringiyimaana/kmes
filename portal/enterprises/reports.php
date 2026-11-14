<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.view');

$db = Database::getInstance();

$report_type = sanitize($_GET['type'] ?? 'summary');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$enterprise_filter = isset($_GET['enterprise_id']) ? (int)$_GET['enterprise_id'] : 0;

// Get enterprises for filter
$enterprises = $db->query("SELECT id, enterprise_name FROM enterprises ORDER BY enterprise_name");

// Summary data
$summary_sql = "SELECT 
                    COUNT(*) as total_enterprises,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_enterprises,
                    SUM(current_capital) as total_capital,
                    SUM(total_revenue) as total_revenue,
                    SUM(total_expenses) as total_expenses,
                    SUM(net_profit) as total_profit
                FROM enterprises";
$summary = $db->query($summary_sql)->fetch_assoc();

// Top enterprises by revenue
$top_enterprises = $db->query("SELECT id, enterprise_name, enterprise_type, total_revenue, total_expenses, net_profit 
                               FROM enterprises 
                               WHERE status = 'active' 
                               ORDER BY total_revenue DESC 
                               LIMIT 10");

// Monthly breakdown
$monthly_sql = "SELECT 
                    DATE_FORMAT(transaction_date, '%b') as month,
                    SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END) as income,
                    SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END) as expense
                FROM enterprise_transactions
                WHERE YEAR(transaction_date) = ? AND status = 'completed'";
if ($enterprise_filter > 0) {
    $monthly_sql .= " AND enterprise_id = $enterprise_filter";
}
$monthly_sql .= " GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
                  ORDER BY DATE_FORMAT(transaction_date, '%Y-%m') ASC";

$monthly_stmt = $db->prepare($monthly_sql);
$monthly_stmt->bind_param("i", $year);
$monthly_stmt->execute();
$monthly_data = $monthly_stmt->get_result();

ob_start(); ?>
<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-file-pie-chart"></i> Enterprise Reports</h1>
    <p class="text-gray-500 text-sm">View enterprise performance reports</p>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Report Type</label>
            <select name="type" class="px-3 py-2 border border-gray-300 rounded-lg">
                <option value="summary" <?php echo $report_type === 'summary' ? 'selected' : ''; ?>>Summary</option>
                <option value="monthly" <?php echo $report_type === 'monthly' ? 'selected' : ''; ?>>Monthly Breakdown</option>
                <option value="enterprises" <?php echo $report_type === 'enterprises' ? 'selected' : ''; ?>>Enterprise Performance</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
            <select name="year" class="px-3 py-2 border border-gray-300 rounded-lg">
                <?php for ($y = date('Y') - 3; $y <= date('Y'); $y++): ?>
                <option value="<?php echo $y; ?>" <?php echo $year === $y ? 'selected' : ''; ?>>
                    <?php echo $y; ?>
                </option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Enterprise</label>
            <select name="enterprise_id" class="px-3 py-2 border border-gray-300 rounded-lg">
                <option value="0">All Enterprises</option>
                <?php while ($ent = $enterprises->fetch_assoc()): ?>
                <option value="<?php echo $ent['id']; ?>" <?php echo $enterprise_filter === (int)$ent['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($ent['enterprise_name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Generate
        </button>
    </form>
</div>

<!-- Summary Report -->
<?php if ($report_type === 'summary'): ?>
<div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Enterprises</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($summary['total_enterprises'] ?? 0); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Active</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($summary['active_enterprises'] ?? 0); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Capital</p>
        <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($summary['total_capital'] ?? 0); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Revenue</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($summary['total_revenue'] ?? 0); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Expenses</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($summary['total_expenses'] ?? 0); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Profit</p>
        <p class="text-2xl font-bold <?php echo ($summary['total_profit'] ?? 0) >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
            UGX <?php echo number_format($summary['total_profit'] ?? 0); ?>
        </p>
    </div>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Enterprise Summary</h3>
    <table class="w-full">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Metric</th>
                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Value</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            <tr><td class="px-4 py-2">Total Enterprises</td><td class="px-4 py-2 text-right font-bold"><?php echo number_format($summary['total_enterprises'] ?? 0); ?></td></tr>
            <tr><td class="px-4 py-2">Active Enterprises</td><td class="px-4 py-2 text-right font-bold text-green-600"><?php echo number_format($summary['active_enterprises'] ?? 0); ?></td></tr>
            <tr><td class="px-4 py-2">Inactive/Closed</td><td class="px-4 py-2 text-right font-bold text-red-600"><?php echo number_format(($summary['total_enterprises'] ?? 0) - ($summary['active_enterprises'] ?? 0)); ?></td></tr>
            <tr><td class="px-4 py-2">Total Capital</td><td class="px-4 py-2 text-right font-bold text-purple-600">UGX <?php echo number_format($summary['total_capital'] ?? 0); ?></td></tr>
            <tr><td class="px-4 py-2">Total Revenue</td><td class="px-4 py-2 text-right font-bold text-green-600">UGX <?php echo number_format($summary['total_revenue'] ?? 0); ?></td></tr>
            <tr><td class="px-4 py-2">Total Expenses</td><td class="px-4 py-2 text-right font-bold text-red-600">UGX <?php echo number_format($summary['total_expenses'] ?? 0); ?></td></tr>
            <tr><td class="px-4 py-2">Net Profit</td><td class="px-4 py-2 text-right font-bold <?php echo ($summary['total_profit'] ?? 0) >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                UGX <?php echo number_format($summary['total_profit'] ?? 0); ?>
            </td></tr>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Monthly Breakdown -->
<?php if ($report_type === 'monthly'): ?>
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Monthly Breakdown (<?php echo $year; ?>)</h3>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Month</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Income</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Expenses</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Profit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php 
                $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                $monthly_income = [];
                $monthly_expenses = [];
                
                while ($row = $monthly_data->fetch_assoc()) {
                    $monthly_income[] = $row;
                }
                
                for ($m = 1; $m <= 12; $m++):
                    $month_name = $month_names[$m - 1];
                    $income = 0;
                    $expense = 0;
                    foreach ($monthly_income as $row) {
                        if (date('n', strtotime($row['month'])) == $m) {
                            $income = $row['income'] ?? 0;
                            $expense = $row['expense'] ?? 0;
                            break;
                        }
                    }
                    $profit = $income - $expense;
                ?>
                <tr>
                    <td class="px-4 py-2 font-medium"><?php echo $month_name; ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($income); ?></td>
                    <td class="px-4 py-2 text-right text-red-600">UGX <?php echo number_format($expense); ?></td>
                    <td class="px-4 py-2 text-right <?php echo $profit >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($profit); ?>
                    </td>
                </tr>
                <?php endfor; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Enterprise Performance -->
<?php if ($report_type === 'enterprises'): ?>
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Top Performing Enterprises</h3>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">#</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Enterprise</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Type</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Revenue</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Expenses</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Profit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php 
                $rank = 1;
                while ($ent = $top_enterprises->fetch_assoc()): 
                ?>
                <tr>
                    <td class="px-4 py-2 font-bold text-gray-500">#<?php echo $rank++; ?></td>
                    <td class="px-4 py-2 font-medium text-gray-800">
                        <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $ent['id']; ?>" class="text-blue-600 hover:underline">
                            <?php echo htmlspecialchars($ent['enterprise_name']); ?>
                        </a>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo ucfirst($ent['enterprise_type']); ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($ent['total_revenue']); ?></td>
                    <td class="px-4 py-2 text-right text-red-600">UGX <?php echo number_format($ent['total_expenses']); ?></td>
                    <td class="px-4 py-2 text-right <?php echo $ent['net_profit'] >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($ent['net_profit']); ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($rank === 1): ?>
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No enterprise data available.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Enterprise Reports', 'View enterprise performance reports', $content);
?>