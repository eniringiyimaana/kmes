<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();
$error = '';

// Check if table exists
try {
    $table_check = $db->query("SHOW TABLES LIKE 'financial_transactions'");
    $table_exists = $table_check && $table_check->num_rows > 0;
} catch (Exception $e) {
    $table_exists = false;
    $error = 'Database error: ' . $e->getMessage();
}

$report_type = isset($_GET['type']) ? sanitize($_GET['type']) : 'summary';
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Initialize empty data
$total_income = 0;
$total_expenses = 0;
$monthly_data = [];
$category_data = [];

if ($table_exists) {
    try {
        // Get total income
        $income_sql = "SELECT SUM(amount) as total FROM financial_transactions 
                       WHERE transaction_type = 'income' AND status = 'completed' 
                       AND YEAR(transaction_date) = ?";
        $stmt = $db->prepare($income_sql);
        if ($stmt) {
            $stmt->bind_param("i", $year);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                $row = $result->fetch_assoc();
                $total_income = $row['total'] ?? 0;
            }
        }

        // Get total expenses
        $expense_sql = "SELECT SUM(amount) as total FROM financial_transactions 
                        WHERE transaction_type = 'expense' AND status = 'completed' 
                        AND YEAR(transaction_date) = ?";
        $stmt = $db->prepare($expense_sql);
        if ($stmt) {
            $stmt->bind_param("i", $year);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                $row = $result->fetch_assoc();
                $total_expenses = $row['total'] ?? 0;
            }
        }

        // Get monthly data
        $monthly_sql = "SELECT 
                            MONTH(transaction_date) as month,
                            SUM(CASE WHEN transaction_type = 'income' AND status = 'completed' THEN amount ELSE 0 END) as income,
                            SUM(CASE WHEN transaction_type = 'expense' AND status = 'completed' THEN amount ELSE 0 END) as expense
                        FROM financial_transactions
                        WHERE YEAR(transaction_date) = ?
                        GROUP BY MONTH(transaction_date)
                        ORDER BY MONTH(transaction_date) ASC";
        $stmt = $db->prepare($monthly_sql);
        if ($stmt) {
            $stmt->bind_param("i", $year);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $monthly_data[] = $row;
                }
            }
        }

        // Get category data
        $category_sql = "SELECT 
                            category,
                            SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END) as income,
                            SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END) as expense
                        FROM financial_transactions
                        WHERE YEAR(transaction_date) = ? AND status = 'completed'
                        GROUP BY category
                        ORDER BY income DESC, expense DESC
                        LIMIT 20";
        $stmt = $db->prepare($category_sql);
        if ($stmt) {
            $stmt->bind_param("i", $year);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $category_data[] = $row;
                }
            }
        }
    } catch (Exception $e) {
        $error = 'Error loading data: ' . $e->getMessage();
    }
}

ob_start(); ?>
<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-file-pie-chart"></i> Financial Reports</h1>
    <p class="text-gray-500 text-sm">View financial reports and analysis</p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Report Type</label>
            <select name="type" class="px-3 py-2 border border-gray-300 rounded-lg">
                <option value="summary" <?php echo $report_type === 'summary' ? 'selected' : ''; ?>>Summary</option>
                <option value="monthly" <?php echo $report_type === 'monthly' ? 'selected' : ''; ?>>Monthly Breakdown</option>
                <option value="categories" <?php echo $report_type === 'categories' ? 'selected' : ''; ?>>Category Analysis</option>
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
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Generate Report
        </button>
    </form>
</div>

<!-- Report Output -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <?php if (!$table_exists): ?>
    <div class="text-center py-8 text-gray-500">
        <i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>
        <p>Financial transactions table does not exist.</p>
        <p class="text-sm mt-2">Please run the database setup first.</p>
    </div>
    <?php elseif ($total_income == 0 && $total_expenses == 0 && empty($monthly_data) && empty($category_data)): ?>
    <div class="text-center py-8 text-gray-500">
        <i class="fa-solid fa-chart-pie text-4xl block mb-2 text-gray-300"></i>
        <p>No financial data found for <?php echo $year; ?>.</p>
        <div class="mt-4">
            <a href="<?php echo BASE_URL; ?>/finance/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
                <i class="fa-solid fa-plus-circle"></i> Add Your First Transaction
            </a>
        </div>
    </div>
    <?php elseif ($report_type === 'summary'): ?>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-gray-500 text-sm">Total Income</p>
            <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_income); ?></p>
        </div>
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-gray-500 text-sm">Total Expenses</p>
            <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_expenses); ?></p>
        </div>
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-gray-500 text-sm">Net Surplus</p>
            <p class="text-2xl font-bold <?php echo ($total_income - $total_expenses) >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                UGX <?php echo number_format($total_income - $total_expenses); ?>
            </p>
        </div>
    </div>
    <?php elseif ($report_type === 'monthly'): ?>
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
                $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                if (empty($monthly_data)): 
                ?>
                <tr>
                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">No monthly data available.</td>
                </tr>
                <?php else: ?>
                <?php foreach ($monthly_data as $row): 
                    $surplus = ($row['income'] ?? 0) - ($row['expense'] ?? 0);
                ?>
                <tr>
                    <td class="px-4 py-2 font-medium"><?php echo $month_names[($row['month'] ?? 1) - 1]; ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($row['income'] ?? 0); ?></td>
                    <td class="px-4 py-2 text-right text-red-600">UGX <?php echo number_format($row['expense'] ?? 0); ?></td>
                    <td class="px-4 py-2 text-right <?php echo $surplus >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($surplus); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php elseif ($report_type === 'categories'): ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Category</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Income</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Expenses</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Net</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($category_data)): ?>
                <tr>
                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">No category data available.</td>
                </tr>
                <?php else: ?>
                <?php foreach ($category_data as $row): 
                    $net = ($row['income'] ?? 0) - ($row['expense'] ?? 0);
                ?>
                <tr>
                    <td class="px-4 py-2 font-medium"><?php echo htmlspecialchars($row['category']); ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($row['income'] ?? 0); ?></td>
                    <td class="px-4 py-2 text-right text-red-600">UGX <?php echo number_format($row['expense'] ?? 0); ?></td>
                    <td class="px-4 py-2 text-right <?php echo $net >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($net); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Financial Reports', 'View financial reports and analysis', $content);
?>