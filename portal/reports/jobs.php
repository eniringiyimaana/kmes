<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.view');

$db = Database::getInstance();

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$status = sanitize($_GET['status'] ?? '');

// ============================================================
// JOBS REPORT DATA
// ============================================================

// Build where clause
$where = [];
$params = [];
$types = '';

if ($status) {
    $where[] = "j.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$where_conditions = implode(' AND ', $where); // bare conditions (no WHERE) for getCount/getSum

// Total jobs
$total_jobs = getCount('jobs j', $where_conditions, $params);

// Status breakdown
$status_query = "SELECT j.status, COUNT(*) as count FROM jobs j $where_clause GROUP BY j.status";
$status_stmt = $db->prepare($status_query);
if ($params) {
    $status_stmt->bind_param($types, ...$params);
}
$status_stmt->execute();
$status_data = $status_stmt->get_result();

// Financial summary
$total_revenue = getSum('jobs j', 'j.revenue_amount', $where_conditions, $params);
$total_expenses = getSum('jobs j', 'j.expenses_amount', $where_conditions, $params);
$total_profit = $total_revenue - $total_expenses;

// Monthly jobs
$monthly_sql = "SELECT YEAR(j.start_date) as year, MONTH(j.start_date) as month, COUNT(*) as count 
                FROM jobs j $where_clause 
                GROUP BY YEAR(j.start_date), MONTH(j.start_date) 
                ORDER BY year DESC, month DESC 
                LIMIT 12";
$monthly_stmt = $db->prepare($monthly_sql);
if ($params) {
    $monthly_stmt->bind_param($types, ...$params);
}
$monthly_stmt->execute();
$monthly_data = $monthly_stmt->get_result();

// Top customers
$customer_sql = "SELECT c.name, COUNT(j.id) as job_count, SUM(j.revenue_amount) as total_revenue
                 FROM jobs j
                 LEFT JOIN customers c ON j.customer_id = c.id
                 $where_clause
                 GROUP BY j.customer_id
                 ORDER BY total_revenue DESC
                 LIMIT 10";
$customer_stmt = $db->prepare($customer_sql);
if ($params) {
    $customer_stmt->bind_param($types, ...$params);
}
$customer_stmt->execute();
$customer_data = $customer_stmt->get_result();

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-briefcase"></i> Jobs Report</h1>
        <p class="text-gray-500 text-sm">Job status, revenue, and customer analysis</p>
    </div>
    <div class="flex gap-2">
        <a href="<?php echo BASE_URL; ?>/reports/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <form method="GET" class="flex gap-2">
            <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">All Status</option>
                <option value="requested" <?php echo $status === 'requested' ? 'selected' : ''; ?>>Requested</option>
                <option value="quoted" <?php echo $status === 'quoted' ? 'selected' : ''; ?>>Quoted</option>
                <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                <option value="assigned" <?php echo $status === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                <option value="in_progress" <?php echo $status === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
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
        <p class="text-gray-500 text-sm">Total Jobs</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_jobs); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Revenue</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_revenue); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Expenses</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_expenses); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Profit</p>
        <p class="text-2xl font-bold <?php echo $total_profit >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
            UGX <?php echo number_format($total_profit); ?>
        </p>
    </div>
</div>

<!-- Status Breakdown -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Job Status Distribution</h3>
    <div class="grid grid-cols-3 md:grid-cols-7 gap-2">
        <?php 
        $status_data->data_seek(0);
        $status_colors = [
            'requested' => 'gray',
            'quoted' => 'blue',
            'approved' => 'indigo',
            'assigned' => 'purple',
            'in_progress' => 'yellow',
            'completed' => 'green',
            'cancelled' => 'red'
        ];
        while ($row = $status_data->fetch_assoc()): 
            $color = $status_colors[$row['status']] ?? 'gray';
            $percentage = $total_jobs > 0 ? round(($row['count'] / $total_jobs) * 100, 1) : 0;
        ?>
        <div class="text-center p-3 bg-gray-50 rounded-lg">
            <p class="text-xl font-bold text-<?php echo $color; ?>-600"><?php echo number_format($row['count']); ?></p>
            <p class="text-xs text-gray-500"><?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?></p>
            <p class="text-xs text-gray-400"><?php echo $percentage; ?>%</p>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Top Customers -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Top Customers</h3>
    <?php if ($customer_data->num_rows === 0): ?>
    <p class="text-gray-500">No customer data available.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">#</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Customer</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Jobs</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Revenue</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php $rank = 1; while ($row = $customer_data->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 font-bold text-gray-500">#<?php echo $rank++; ?></td>
                    <td class="px-4 py-2 font-medium"><?php echo htmlspecialchars($row['name'] ?? 'Unknown'); ?></td>
                    <td class="px-4 py-2 text-right"><?php echo number_format($row['job_count']); ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($row['total_revenue']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Monthly Jobs -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Monthly Jobs</h3>
    <?php if ($monthly_data->num_rows === 0): ?>
    <p class="text-gray-500">No job data available.</p>
    <?php else: ?>
    <div class="grid grid-cols-6 md:grid-cols-12 gap-2">
        <?php 
        $months = [];
        while ($row = $monthly_data->fetch_assoc()) {
            $months[$row['month']] = $row['count'];
        }
        for ($m = 1; $m <= 12; $m++):
            $count = $months[$m] ?? 0;
        ?>
        <div class="text-center">
            <span class="text-xs text-gray-500"><?php echo $month_names[$m-1]; ?></span>
            <p class="text-sm font-bold <?php echo $count > 0 ? 'text-blue-600' : 'text-gray-300'; ?>">
                <?php echo number_format($count); ?>
            </p>
        </div>
        <?php endfor; ?>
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
renderPage('Jobs Report', 'Job status, revenue, and customer analysis', $content);
?>