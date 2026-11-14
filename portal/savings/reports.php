<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$report_type = sanitize($_GET['type'] ?? 'summary');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : 0;

// Get summary data
$summary_sql = "SELECT 
                    SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE 0 END) as total_deposits,
                    SUM(CASE WHEN transaction_type = 'withdrawal' THEN amount ELSE 0 END) as total_withdrawals,
                    COUNT(*) as total_transactions
                FROM savings_transactions
                WHERE YEAR(transaction_date) = ?";
$stmt = $db->prepare($summary_sql);
$stmt->bind_param("i", $year);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();

// Monthly breakdown
$monthly_sql = "SELECT 
                    MONTH(transaction_date) as month,
                    SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE 0 END) as deposits,
                    SUM(CASE WHEN transaction_type = 'withdrawal' THEN amount ELSE 0 END) as withdrawals
                FROM savings_transactions
                WHERE YEAR(transaction_date) = ?
                GROUP BY MONTH(transaction_date)
                ORDER BY month ASC";
$stmt = $db->prepare($monthly_sql);
$stmt->bind_param("i", $year);
$stmt->execute();
$monthly_data = $stmt->get_result();

// Top savers
$top_savers_sql = "SELECT 
                        sa.account_number,
                        sa.account_name,
                        CONCAT(m.first_name, ' ', m.last_name) as member_name,
                        sa.current_balance
                    FROM savings_accounts sa
                    LEFT JOIN members m ON sa.member_id = m.id
                    WHERE sa.status = 'active'
                    ORDER BY sa.current_balance DESC
                    LIMIT 10";
$top_savers = $db->query($top_savers_sql);

ob_start(); ?>
<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-file-pie-chart"></i> Savings Reports</h1>
    <p class="text-gray-500 text-sm">View savings reports and analysis</p>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Report Type</label>
            <select name="type" class="px-3 py-2 border border-gray-300 rounded-lg">
                <option value="summary" <?php echo $report_type === 'summary' ? 'selected' : ''; ?>>Summary</option>
                <option value="monthly" <?php echo $report_type === 'monthly' ? 'selected' : ''; ?>>Monthly Breakdown</option>
                <option value="top_savers" <?php echo $report_type === 'top_savers' ? 'selected' : ''; ?>>Top Savers</option>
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
    <?php if ($report_type === 'summary'): ?>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-gray-500 text-sm">Total Deposits</p>
            <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($summary['total_deposits'] ?? 0); ?></p>
        </div>
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-gray-500 text-sm">Total Withdrawals</p>
            <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($summary['total_withdrawals'] ?? 0); ?></p>
        </div>
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-gray-500 text-sm">Net Savings</p>
            <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format(($summary['total_deposits'] ?? 0) - ($summary['total_withdrawals'] ?? 0)); ?></p>
        </div>
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-gray-500 text-sm">Total Transactions</p>
            <p class="text-2xl font-bold text-blue-600"><?php echo number_format($summary['total_transactions'] ?? 0); ?></p>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if ($report_type === 'monthly'): ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Month</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Deposits</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Withdrawals</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Net</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php 
                $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                $has_data = false;
                while ($row = $monthly_data->fetch_assoc()): 
                    $has_data = true;
                    $net = $row['deposits'] - $row['withdrawals'];
                ?>
                <tr>
                    <td class="px-4 py-2 font-medium"><?php echo $month_names[$row['month'] - 1]; ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($row['deposits']); ?></td>
                    <td class="px-4 py-2 text-right text-red-600">UGX <?php echo number_format($row['withdrawals']); ?></td>
                    <td class="px-4 py-2 text-right <?php echo $net >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($net); ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if (!$has_data): ?>
                <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">No data available for <?php echo $year; ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    
    <?php if ($report_type === 'top_savers'): ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">#</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Account</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Balance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php 
                $rank = 1;
                while ($saver = $top_savers->fetch_assoc()): 
                ?>
                <tr>
                    <td class="px-4 py-2 font-bold text-gray-500">#<?php echo $rank++; ?></td>
                    <td class="px-4 py-2 font-medium text-gray-800"><?php echo htmlspecialchars($saver['member_name'] ?? 'N/A'); ?></td>
                    <td class="px-4 py-2 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($saver['account_number']); ?></td>
                    <td class="px-4 py-2 text-right font-bold text-green-600">UGX <?php echo number_format($saver['current_balance']); ?></td>
                </tr>
                <?php endwhile; ?>
                <?php if ($rank === 1): ?>
                <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">No savers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Savings Reports', 'View savings reports and analysis', $content);
?>