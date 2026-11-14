<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('assets.view');

$db = Database::getInstance();

// ============================================================
// ASSET REPORTS DATA
// ============================================================

// Total assets
$total_assets = getCount('assets');
$total_value = getSum('assets', 'current_value', "status != 'disposed'");
$total_maintenance = getCount('assets', "status = 'maintenance'");
$total_disposed = getCount('assets', "status = 'disposed'");

// Assets by category
$category_sql = "SELECT category, COUNT(*) as count, SUM(current_value) as value 
                 FROM assets WHERE status != 'disposed'
                 GROUP BY category 
                 ORDER BY value DESC";
$category_data = $db->query($category_sql);

// Assets by condition - FIXED: Added backticks around 'condition'
$condition_sql = "SELECT `condition`, COUNT(*) as count FROM assets GROUP BY `condition`";
$condition_data = $db->query($condition_sql);

// Assets by status
$status_sql = "SELECT status, COUNT(*) as count, SUM(current_value) as value FROM assets GROUP BY status";
$status_data = $db->query($status_sql);

// Recent assets
$recent_sql = "SELECT a.*, CONCAT(m.first_name, ' ', m.last_name) as responsible_person_name
               FROM assets a
               LEFT JOIN members m ON a.responsible_person_id = m.id
               ORDER BY a.created_at DESC
               LIMIT 20";
$recent_data = $db->query($recent_sql);

// Maintenance summary
$maintenance_total = getSum('asset_maintenance', 'cost');
$maintenance_count = getCount('asset_maintenance');

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-file-pie-chart"></i> Asset Reports</h1>
        <p class="text-gray-500 text-sm">Asset statistics and analysis</p>
    </div>
    <div class="flex gap-2">
        <a href="<?php echo BASE_URL; ?>/assets/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <a href="<?php echo BASE_URL; ?>/assets/depreciation.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-chart-line"></i> Depreciation
        </a>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Assets</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_assets); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Value</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_value); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">In Maintenance</p>
        <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($total_maintenance); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Disposed</p>
        <p class="text-2xl font-bold text-gray-600"><?php echo number_format($total_disposed); ?></p>
    </div>
</div>

<!-- Status Breakdown -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Asset Status Distribution</h3>
    <div class="grid grid-cols-3 gap-4">
        <?php 
        $status_data->data_seek(0);
        while ($row = $status_data->fetch_assoc()): 
            $colors = [
                'active' => 'text-green-600',
                'maintenance' => 'text-yellow-600',
                'disposed' => 'text-gray-600'
            ];
        ?>
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-2xl font-bold <?php echo $colors[$row['status']] ?? 'text-blue-600'; ?>"><?php echo number_format($row['count']); ?></p>
            <p class="text-sm text-gray-500"><?php echo ucfirst($row['status']); ?></p>
            <p class="text-xs text-gray-400">UGX <?php echo number_format($row['value'] ?? 0); ?></p>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Categories Breakdown -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Assets by Category</h3>
    <?php if ($category_data->num_rows === 0): ?>
    <p class="text-gray-500">No category data available.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Category</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Count</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Total Value</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($row = $category_data->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 font-medium"><?php echo htmlspecialchars($row['category']); ?></td>
                    <td class="px-4 py-2 text-right"><?php echo number_format($row['count']); ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($row['value']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Conditions Breakdown - FIXED: Using 'condition' with backticks -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Asset Conditions</h3>
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <?php 
        $condition_data->data_seek(0);
        $condition_colors = [
            'excellent' => 'text-green-600',
            'good' => 'text-blue-600',
            'fair' => 'text-yellow-600',
            'poor' => 'text-orange-600',
            'damaged' => 'text-red-600'
        ];
        while ($row = $condition_data->fetch_assoc()): 
            $color = $condition_colors[$row['condition']] ?? 'text-gray-600';
        ?>
        <div class="text-center p-3 bg-gray-50 rounded-lg">
            <p class="text-xl font-bold <?php echo $color; ?>"><?php echo number_format($row['count']); ?></p>
            <p class="text-sm text-gray-500"><?php echo ucfirst($row['condition']); ?></p>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Maintenance Summary -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Maintenance Summary</h3>
    <div class="grid grid-cols-2 gap-4">
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-2xl font-bold text-purple-600"><?php echo number_format($maintenance_count); ?></p>
            <p class="text-sm text-gray-500">Total Maintenance Records</p>
        </div>
        <div class="text-center p-4 bg-gray-50 rounded-lg">
            <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($maintenance_total); ?></p>
            <p class="text-sm text-gray-500">Total Maintenance Cost</p>
        </div>
    </div>
</div>

<!-- Recent Assets -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Recently Added Assets</h3>
    <?php if ($recent_data->num_rows === 0): ?>
    <p class="text-gray-500">No assets found.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Number</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Name</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Category</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Value</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Responsible</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($row = $recent_data->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 font-mono text-sm text-gray-600"><?php echo htmlspecialchars($row['asset_number']); ?></td>
                    <td class="px-4 py-2 font-medium"><?php echo htmlspecialchars($row['asset_name']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($row['category']); ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($row['current_value']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($row['responsible_person_name'] ?? '-'); ?></td>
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
renderPage('Asset Reports', 'Asset statistics and analysis', $content);
?>