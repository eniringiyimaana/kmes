<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.view');

$db = Database::getInstance();

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$status = sanitize($_GET['status'] ?? '');

// ============================================================
// MEMBERS REPORT
// ============================================================
$where = [];
$params = [];
$types = '';

if ($status) {
    $where[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$where_conditions = implode(' AND ', $where); // bare conditions (no WHERE) for getCount/getSum

// Total members
$total_members = getCount('members', $where_conditions, $params);

// Gender breakdown
$gender_query = "SELECT gender, COUNT(*) as count FROM members $where_clause GROUP BY gender";
$gender_stmt = $db->prepare($gender_query);
if ($params) {
    $gender_stmt->bind_param($types, ...$params);
}
$gender_stmt->execute();
$gender_data = $gender_stmt->get_result();

// Status breakdown
$status_query = "SELECT status, COUNT(*) as count FROM members $where_clause GROUP BY status";
$status_stmt = $db->prepare($status_query);
if ($params) {
    $status_stmt->bind_param($types, ...$params);
}
$status_stmt->execute();
$status_data = $status_stmt->get_result();

// Monthly joins
$monthly_sql = "SELECT MONTH(date_joined) as month, YEAR(date_joined) as year, COUNT(*) as count 
                FROM members $where_clause 
                GROUP BY YEAR(date_joined), MONTH(date_joined) 
                ORDER BY YEAR(date_joined) DESC, MONTH(date_joined) DESC 
                LIMIT 12";
$monthly_stmt = $db->prepare($monthly_sql);
if ($params) {
    $monthly_stmt->bind_param($types, ...$params);
}
$monthly_stmt->execute();
$monthly_data = $monthly_stmt->get_result();

// Category breakdown
$cat_query = "SELECT c.category_name, COUNT(m.id) as count 
              FROM members m 
              LEFT JOIN membership_categories c ON m.category_id = c.id 
              $where_clause 
              GROUP BY m.category_id";
$cat_stmt = $db->prepare($cat_query);
if ($params) {
    $cat_stmt->bind_param($types, ...$params);
}
$cat_stmt->execute();
$cat_data = $cat_stmt->get_result();

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-users"></i> Members Report</h1>
        <p class="text-gray-500 text-sm">Member demographics and statistics</p>
    </div>
    <div class="flex gap-2">
        <a href="<?php echo BASE_URL; ?>/reports/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <form method="GET" class="flex gap-2">
            <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">All Status</option>
                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="suspended" <?php echo $status === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                <option value="exited" <?php echo $status === 'exited' ? 'selected' : ''; ?>>Exited</option>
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
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Members</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_members); ?></p>
    </div>
    <?php while ($row = $status_data->fetch_assoc()): ?>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><?php echo ucfirst($row['status']); ?></p>
        <p class="text-2xl font-bold <?php echo $row['status'] === 'active' ? 'text-green-600' : ($row['status'] === 'pending' ? 'text-yellow-600' : 'text-red-600'); ?>">
            <?php echo number_format($row['count']); ?>
        </p>
    </div>
    <?php endwhile; ?>
</div>

<!-- Gender Breakdown -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Gender Distribution</h3>
    <div class="grid grid-cols-3 gap-4">
        <?php 
        $gender_data->data_seek(0);
        while ($row = $gender_data->fetch_assoc()): 
            $percentage = $total_members > 0 ? round(($row['count'] / $total_members) * 100, 1) : 0;
            $color = $row['gender'] === 'male' ? 'blue' : ($row['gender'] === 'female' ? 'pink' : 'gray');
        ?>
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-3xl font-bold text-<?php echo $color; ?>-600"><?php echo number_format($row['count']); ?></p>
            <p class="text-sm text-gray-500"><?php echo ucfirst($row['gender'] ?? 'Unknown'); ?></p>
            <p class="text-xs text-gray-400"><?php echo $percentage; ?>%</p>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Categories Breakdown -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Membership Categories</h3>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
        <?php while ($row = $cat_data->fetch_assoc()): ?>
        <div class="text-center p-3 bg-gray-50 rounded-lg">
            <p class="text-xl font-bold text-purple-600"><?php echo number_format($row['count']); ?></p>
            <p class="text-sm text-gray-500"><?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?></p>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Monthly Joins -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Recent Member Joins</h3>
    <?php if ($monthly_data->num_rows === 0): ?>
    <p class="text-gray-500">No data available.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Month</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">New Members</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($row = $monthly_data->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2"><?php echo date('F Y', mktime(0,0,0,$row['month'],1,$row['year'])); ?></td>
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
renderPage('Members Report', 'Member demographics and statistics', $content);
?>