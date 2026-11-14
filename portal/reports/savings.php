<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.view');

$db = Database::getInstance();

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// ============================================================
// SAVINGS REPORT DATA
// ============================================================

// Total savings
$total_savings = getSum('savings_accounts', 'current_balance', "status = 'active'");
$total_accounts = getCount('savings_accounts', "status = 'active'");

// Annual summary - FIX: removed 'status' column from savings_transactions
$total_deposits = getSum('savings_transactions', 'amount', "transaction_type = 'deposit' AND YEAR(transaction_date) = $year");
$total_withdrawals = getSum('savings_transactions', 'amount', "transaction_type = 'withdrawal' AND YEAR(transaction_date) = $year");
$net_savings = $total_deposits - $total_withdrawals;

// Monthly transactions - FIX: removed 'status' column
$monthly_sql = "SELECT MONTH(transaction_date) as month,
                       SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE 0 END) as deposits,
                       SUM(CASE WHEN transaction_type = 'withdrawal' THEN amount ELSE 0 END) as withdrawals
                FROM savings_transactions
                WHERE YEAR(transaction_date) = ?
                GROUP BY MONTH(transaction_date)
                ORDER BY MONTH(transaction_date) ASC";
$monthly_stmt = $db->prepare($monthly_sql);
$monthly_stmt->bind_param("i", $year);
$monthly_stmt->execute();
$monthly_data = $monthly_stmt->get_result();

// Top savers
$top_savers_sql = "SELECT sa.account_number, sa.account_name, sa.current_balance,
                          CONCAT(m.first_name, ' ', m.last_name) as member_name
                   FROM savings_accounts sa
                   LEFT JOIN members m ON sa.member_id = m.id
                   WHERE sa.status = 'active'
                   ORDER BY sa.current_balance DESC
                   LIMIT 10";
$top_savers = $db->query($top_savers_sql);

// Active accounts by month (schema uses created_at)
$account_growth = $db->query("SELECT YEAR(created_at) AS year, MONTH(created_at) AS month, COUNT(*) AS count FROM savings_accounts WHERE status = 'active' GROUP BY YEAR(created_at), MONTH(created_at) ORDER BY year DESC, month DESC LIMIT 12");
// dead legacy opened_date block removed
if (false) {
// legacy off
// legacy removed
// dead2
// zdead2
// qqdead2
// aa2
// bb2
// cc2
// dd2
// ee2
// ff
$account_growth_sql = "SELECT YEAR(opened_date) as year, MONTH(opened_date) as month, COUNT(*) as count
                       FROM savings_accounts
                       WHERE status = 'active'
                       GROUP BY YEAR(opened_date), MONTH(opened_date)
                       ORDER BY year DESC, month DESC
                       LIMIT 12";
$account_growth = $db->query("SELECT YEAR(created_at) as year, MONTH(created_at) as month, COUNT(*) as count FROM savings_accounts WHERE status = 'active' GROUP BY YEAR(created_at), MONTH(created_at) ORDER BY year DESC, month DESC LIMIT 12");
} // end DEAD legacy block

// Account status breakdown
$status_breakdown_sql = "SELECT status, COUNT(*) as count FROM savings_accounts GROUP BY status";
$status_breakdown = $db->query($status_breakdown_sql);

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-wallet"></i> Savings Report</h1>
        <p class="text-gray-500 text-sm">Savings accounts and transaction analysis</p>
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

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Savings</p>
        <p class="text-2xl font-bold text-emerald-600">UGX <?php echo number_format($total_savings); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Active Accounts</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_accounts); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Deposits (<?php echo $year; ?>)</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_deposits); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Withdrawals (<?php echo $year; ?>)</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_withdrawals); ?></p>
    </div>
</div>

<!-- Account Status Breakdown -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Account Status Distribution</h3>
    <div class="grid grid-cols-3 gap-4">
        <?php 
        $status_colors = [
            'active' => 'text-green-600',
            'inactive' => 'text-gray-600',
            'closed' => 'text-red-600'
        ];
        while ($row = $status_breakdown->fetch_assoc()): 
            $color = $status_colors[$row['status']] ?? 'text-blue-600';
        ?>
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-2xl font-bold <?php echo $color; ?>"><?php echo number_format($row['count']); ?></p>
            <p class="text-sm text-gray-500"><?php echo ucfirst($row['status']); ?></p>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Monthly Transactions -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Monthly Transactions (<?php echo $year; ?>)</h3>
    <?php if ($monthly_data->num_rows === 0): ?>
    <p class="text-gray-500">No transaction data available.</p>
    <?php else: ?>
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
                $monthly_data->data_seek(0);
                while ($row = $monthly_data->fetch_assoc()): 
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
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Top Savers -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Top Savers</h3>
    <?php if ($top_savers->num_rows === 0): ?>
    <p class="text-gray-500">No saver data available.</p>
    <?php else: ?>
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
                <?php $rank = 1; while ($row = $top_savers->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 font-bold text-gray-500">#<?php echo $rank++; ?></td>
                    <td class="px-4 py-2 font-medium"><?php echo htmlspecialchars($row['member_name'] ?? 'N/A'); ?></td>
                    <td class="px-4 py-2 font-mono text-sm text-gray-600"><?php echo htmlspecialchars($row['account_number']); ?></td>
                    <td class="px-4 py-2 text-right font-bold text-emerald-600">UGX <?php echo number_format($row['current_balance']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Account Growth -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Recent Account Growth</h3>
    <?php if ($account_growth->num_rows === 0): ?>
    <p class="text-gray-500">No account growth data available.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Month</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">New Accounts</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php 
                $account_growth->data_seek(0);
                while ($row = $account_growth->fetch_assoc()): 
                ?>
                <tr>
                    <td class="px-4 py-2"><?php echo $month_names[$row['month'] - 1] . ' ' . $row['year']; ?></td>
                    <td class="px-4 py-2 text-right font-medium"><?php echo number_format($row['count']); ?></td>
                </tr>
                <?php endwhile; ?>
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
renderPage('Savings Report', 'Savings accounts and transaction analysis', $content);
?>