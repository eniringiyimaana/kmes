<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.view');

$db = Database::getInstance();

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$status = sanitize($_GET['status'] ?? '');

// ============================================================
// ENTERPRISE REPORT DATA
// ============================================================

// Build where clause
$where = [];
$params = [];
$types = '';

if ($status) {
    $where[] = "e.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$where_conditions = implode(' AND ', $where); // bare conditions (no WHERE) for getCount/getSum

// Total enterprises
$total_enterprises = getCount('enterprises e', $where_conditions, $params);

// Status breakdown
$status_query = "SELECT e.status, COUNT(*) as count FROM enterprises e $where_clause GROUP BY e.status";
$status_stmt = $db->prepare($status_query);
if ($params) {
    $status_stmt->bind_param($types, ...$params);
}
$status_stmt->execute();
$status_data = $status_stmt->get_result();

// Enterprise types breakdown
$type_query = "SELECT e.enterprise_type, COUNT(*) as count FROM enterprises e $where_clause GROUP BY e.enterprise_type";
$type_stmt = $db->prepare($type_query);
if ($params) {
    $type_stmt->bind_param($types, ...$params);
}
$type_stmt->execute();
$type_data = $type_stmt->get_result();

// Financial summary
$total_capital = getSum('enterprises e', 'e.current_capital', $where_conditions, $params);
$total_revenue = getSum('enterprises e', 'e.total_revenue', $where_conditions, $params);
$total_expenses = getSum('enterprises e', 'e.total_expenses', $where_conditions, $params);
$total_profit = getSum('enterprises e', 'e.net_profit', $where_conditions, $params);

// Top performing enterprises
$top_sql = "SELECT e.id, e.enterprise_number, e.enterprise_name, e.enterprise_type, 
                   e.current_capital, e.total_revenue, e.total_expenses, e.net_profit,
                   CONCAT(m.first_name, ' ', m.last_name) as manager_name
            FROM enterprises e
            LEFT JOIN members m ON e.manager_id = m.id
            $where_clause
            ORDER BY e.net_profit DESC
            LIMIT 10";
$top_stmt = $db->prepare($top_sql);
if ($params) {
    $top_stmt->bind_param($types, ...$params);
}
$top_stmt->execute();
$top_enterprises = $top_stmt->get_result();

// Monthly enterprise growth
$monthly_sql = "SELECT YEAR(e.created_at) as year, MONTH(e.created_at) as month, COUNT(*) as count 
                FROM enterprises e $where_clause 
                GROUP BY YEAR(e.created_at), MONTH(e.created_at) 
                ORDER BY year DESC, month DESC 
                LIMIT 12";
$monthly_stmt = $db->prepare($monthly_sql);
if ($params) {
    $monthly_stmt->bind_param($types, ...$params);
}
$monthly_stmt->execute();
$monthly_data = $monthly_stmt->get_result();

// Member count per enterprise
$member_count_sql = "SELECT e.id, e.enterprise_name, 
                            (SELECT COUNT(*) FROM enterprise_members WHERE enterprise_id = e.id AND is_active = 1) as member_count
                     FROM enterprises e
                     $where_clause
                     ORDER BY member_count DESC
                     LIMIT 10";
$member_count_stmt = $db->prepare($member_count_sql);
if ($params) {
    $member_count_stmt->bind_param($types, ...$params);
}
$member_count_stmt->execute();
$member_count_data = $member_count_stmt->get_result();

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-building"></i> Enterprises Report</h1>
        <p class="text-gray-500 text-sm">Enterprise performance and statistics</p>
    </div>
    <div class="flex gap-2">
        <a href="<?php echo BASE_URL; ?>/reports/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <form method="GET" class="flex gap-2">
            <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">All Status</option>
                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="proposed" <?php echo $status === 'proposed' ? 'selected' : ''; ?>>Proposed</option>
                <option value="under_review" <?php echo $status === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                <option value="suspended" <?php echo $status === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                <option value="closed" <?php echo $status === 'closed' ? 'selected' : ''; ?>>Closed</option>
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
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_enterprises); ?></p>
    </div>
    <?php while ($row = $status_data->fetch_assoc()): ?>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm"><?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?></p>
        <p class="text-2xl font-bold <?php echo $row['status'] === 'active' ? 'text-green-600' : ($row['status'] === 'proposed' ? 'text-yellow-600' : 'text-gray-600'); ?>">
            <?php echo number_format($row['count']); ?>
        </p>
    </div>
    <?php endwhile; ?>
</div>

<!-- Financial Summary -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-lg border border-gray-200 p-4 text-center">
        <p class="text-gray-500 text-sm">Total Capital</p>
        <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($total_capital); ?></p>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 p-4 text-center">
        <p class="text-gray-500 text-sm">Total Revenue</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_revenue); ?></p>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 p-4 text-center">
        <p class="text-gray-500 text-sm">Total Expenses</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_expenses); ?></p>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 p-4 text-center">
        <p class="text-gray-500 text-sm">Total Profit</p>
        <p class="text-2xl font-bold <?php echo $total_profit >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
            UGX <?php echo number_format($total_profit); ?>
        </p>
    </div>
</div>

<!-- Enterprise Types -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Enterprise Types Distribution</h3>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
        <?php 
        $type_data->data_seek(0);
        while ($row = $type_data->fetch_assoc()): 
            $percentage = $total_enterprises > 0 ? round(($row['count'] / $total_enterprises) * 100, 1) : 0;
            $icons = [
                'agriculture' => '🌾',
                'poultry' => '🐔',
                'handcrafts' => '✂️',
                'digital' => '💻',
                'construction' => '🏗️',
                'other' => '📦'
            ];
            $icon = $icons[$row['enterprise_type']] ?? '🏢';
        ?>
        <div class="text-center p-3 bg-gray-50 rounded-lg">
            <p class="text-2xl"><?php echo $icon; ?></p>
            <p class="text-xl font-bold text-blue-600"><?php echo number_format($row['count']); ?></p>
            <p class="text-sm text-gray-500"><?php echo ucfirst($row['enterprise_type'] ?? 'Other'); ?></p>
            <p class="text-xs text-gray-400"><?php echo $percentage; ?>%</p>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Top Performing Enterprises -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Top Performing Enterprises</h3>
    <?php if ($top_enterprises->num_rows === 0): ?>
    <p class="text-gray-500">No enterprise data available.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">#</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Enterprise</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Type</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Revenue</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Profit</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Manager</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php $rank = 1; while ($row = $top_enterprises->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 font-bold text-gray-500">#<?php echo $rank++; ?></td>
                    <td class="px-4 py-2 font-medium text-gray-800">
                        <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $row['id']; ?>" class="text-blue-600 hover:underline">
                            <?php echo htmlspecialchars($row['enterprise_name']); ?>
                        </a>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo ucfirst($row['enterprise_type'] ?? 'Other'); ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($row['total_revenue']); ?></td>
                    <td class="px-4 py-2 text-right <?php echo $row['net_profit'] >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($row['net_profit']); ?>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($row['manager_name'] ?? 'N/A'); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Enterprises with Most Members -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Enterprises with Most Members</h3>
    <?php if ($member_count_data->num_rows === 0): ?>
    <p class="text-gray-500">No data available.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">#</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Enterprise</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Members</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php $rank = 1; while ($row = $member_count_data->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 font-bold text-gray-500">#<?php echo $rank++; ?></td>
                    <td class="px-4 py-2 font-medium text-gray-800">
                        <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $row['id']; ?>" class="text-blue-600 hover:underline">
                            <?php echo htmlspecialchars($row['enterprise_name']); ?>
                        </a>
                    </td>
                    <td class="px-4 py-2 text-right font-bold text-purple-600"><?php echo number_format($row['member_count']); ?></td>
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
renderPage('Enterprises Report', 'Enterprise performance and statistics', $content);
?>