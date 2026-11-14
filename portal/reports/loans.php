<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.view');

$db = Database::getInstance();

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$status = sanitize($_GET['status'] ?? '');

// ============================================================
// LOANS REPORT DATA
// ============================================================

// Build where clause
$where = [];
$params = [];
$types = '';

if ($status) {
    $where[] = "l.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$where_conditions = implode(' AND ', $where); // bare conditions (no WHERE) for getCount/getSum

// Total loans
$total_loans = getCount('loans l', $where_conditions, $params);

// Status breakdown
$status_query = "SELECT l.status, COUNT(*) as count FROM loans l $where_clause GROUP BY l.status";
$status_stmt = $db->prepare($status_query);
if ($params) {
    $status_stmt->bind_param($types, ...$params);
}
$status_stmt->execute();
$status_data = $status_stmt->get_result();

// Financial summary
$total_disbursed = getSum('loans l', 'l.amount_disbursed', $where_conditions, $params);
$outstanding_where = $where_conditions ? $where_conditions . " AND l.status IN ('active', 'defaulted')" : "l.status IN ('active', 'defaulted')";
$total_outstanding = getSum('loans l', 'l.outstanding_balance', $outstanding_where, $params);
$total_repayments = getSum('loan_repayments', 'amount_paid', "loan_id IN (SELECT id FROM loans l $where_clause)", $params);

// Monthly disbursements
$monthly_sql = "SELECT YEAR(l.disbursement_date) as year, MONTH(l.disbursement_date) as month, 
                       COUNT(*) as count, SUM(l.amount_disbursed) as amount
                FROM loans l $where_clause 
                GROUP BY YEAR(l.disbursement_date), MONTH(l.disbursement_date) 
                ORDER BY year DESC, month DESC 
                LIMIT 12";
$monthly_stmt = $db->prepare($monthly_sql);
if ($params) {
    $monthly_stmt->bind_param($types, ...$params);
}
$monthly_stmt->execute();
$monthly_data = $monthly_stmt->get_result();

// Top borrowers
$borrower_sql = "SELECT m.id, CONCAT(m.first_name, ' ', m.last_name) as member_name,
                        COUNT(l.id) as loan_count,
                        SUM(l.amount_disbursed) as total_amount,
                        SUM(l.outstanding_balance) as outstanding
                 FROM loans l
                 LEFT JOIN members m ON l.member_id = m.id
                 $where_clause
                 GROUP BY l.member_id
                 ORDER BY total_amount DESC
                 LIMIT 10";
$borrower_stmt = $db->prepare($borrower_sql);
if ($params) {
    $borrower_stmt->bind_param($types, ...$params);
}
$borrower_stmt->execute();
$borrower_data = $borrower_stmt->get_result();

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-hand-holding-dollar"></i> Loans Report</h1>
        <p class="text-gray-500 text-sm">Loan portfolio and repayment analysis</p>
    </div>
    <div class="flex gap-2">
        <a href="<?php echo BASE_URL; ?>/reports/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <form method="GET" class="flex gap-2">
            <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">All Status</option>
                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="defaulted" <?php echo $status === 'defaulted' ? 'selected' : ''; ?>>Defaulted</option>
                <option value="written_off" <?php echo $status === 'written_off' ? 'selected' : ''; ?>>Written Off</option>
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
        <p class="text-gray-500 text-sm">Total Loans</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_loans); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Disbursed</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_disbursed); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Outstanding</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_outstanding); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Repayments</p>
        <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($total_repayments); ?></p>
    </div>
</div>

<!-- Status Breakdown -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Loan Status Distribution</h3>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <?php 
        $status_data->data_seek(0);
        while ($row = $status_data->fetch_assoc()): 
            $percentage = $total_loans > 0 ? round(($row['count'] / $total_loans) * 100, 1) : 0;
            $colors = [
                'active' => 'text-yellow-600',
                'completed' => 'text-green-600',
                'defaulted' => 'text-red-600',
                'written_off' => 'text-gray-600'
            ];
            $color = $colors[$row['status']] ?? 'text-blue-600';
        ?>
        <div class="text-center p-3 bg-gray-50 rounded-lg">
            <p class="text-xl font-bold <?php echo $color; ?>"><?php echo number_format($row['count']); ?></p>
            <p class="text-sm text-gray-500"><?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?></p>
            <p class="text-xs text-gray-400"><?php echo $percentage; ?>%</p>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Top Borrowers -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Top Borrowers</h3>
    <?php if ($borrower_data->num_rows === 0): ?>
    <p class="text-gray-500">No borrower data available.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">#</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Loans</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Total</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Outstanding</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php $rank = 1; while ($row = $borrower_data->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 font-bold text-gray-500">#<?php echo $rank++; ?></td>
                    <td class="px-4 py-2 font-medium"><?php echo htmlspecialchars($row['member_name'] ?? 'Unknown'); ?></td>
                    <td class="px-4 py-2 text-right"><?php echo number_format($row['loan_count']); ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($row['total_amount']); ?></td>
                    <td class="px-4 py-2 text-right text-red-600">UGX <?php echo number_format($row['outstanding']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Monthly Disbursements -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Monthly Disbursements</h3>
    <?php if ($monthly_data->num_rows === 0): ?>
    <p class="text-gray-500">No disbursement data available.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Month</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Loans</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php 
                $monthly_data->data_seek(0);
                while ($row = $monthly_data->fetch_assoc()): 
                ?>
                <tr>
                    <td class="px-4 py-2"><?php echo $month_names[$row['month'] - 1] . ' ' . $row['year']; ?></td>
                    <td class="px-4 py-2 text-right"><?php echo number_format($row['count']); ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($row['amount']); ?></td>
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
renderPage('Loans Report', 'Loan portfolio and repayment analysis', $content);
?>