<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Check if budgets table exists
$table_check = $db->query("SHOW TABLES LIKE 'budgets'");
$table_exists = $table_check && $table_check->num_rows > 0;

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$type = sanitize($_GET['type'] ?? '');

$budgets = null;
$total_budgets = 0;

if ($table_exists) {
    $where_conditions = ["fiscal_year = ?"];
    $params = [$year];
    $types = 'i';

    if ($type) {
        $where_conditions[] = "budget_type = ?";
        $params[] = $type;
        $types .= 's';
    }

    $where = 'WHERE ' . implode(' AND ', $where_conditions);

    $sql = "SELECT b.*,
                   CONCAT(u.first_name, ' ', u.last_name) as created_by_name,
                   CONCAT(a.first_name, ' ', a.last_name) as approved_by_name
            FROM budgets b
            LEFT JOIN users u ON b.created_by = u.id
            LEFT JOIN users a ON b.approved_by = a.id
            $where
            ORDER BY b.created_at DESC";
    $stmt = $db->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $budgets = $stmt->get_result();
        $total_budgets = $budgets->num_rows;
    }
}

$can_create = $auth->hasPermission('finance.create') || $auth->hasPermission('members.create');
$can_delete = $auth->hasPermission('finance.delete');
$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-credit-card"></i> Budget Management</h1>
            <p class="text-gray-500 text-sm">Plan and track organizational budgets</p>
        </div>
        <?php if ($can_create && $table_exists): ?>
        <a href="<?php echo BASE_URL; ?>/finance/budget_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
            <i class="fa-solid fa-plus-circle"></i> Create Budget
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
            <select name="year" class="px-3 py-2 border border-gray-300 rounded-lg">
                <?php for ($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
                <option value="<?php echo $y; ?>" <?php echo $year === $y ? 'selected' : ''; ?>>
                    <?php echo $y; ?>
                </option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
            <select name="type" class="px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">All Types</option>
                <option value="organization" <?php echo $type === 'organization' ? 'selected' : ''; ?>>Organization</option>
                <option value="project" <?php echo $type === 'project' ? 'selected' : ''; ?>>Project</option>
                <option value="enterprise" <?php echo $type === 'enterprise' ? 'selected' : ''; ?>>Enterprise</option>
                <option value="department" <?php echo $type === 'department' ? 'selected' : ''; ?>>Department</option>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
        </div>
    </form>
</div>

<?php if (!$table_exists): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-lg mb-4">
    <i class="fa-solid fa-triangle-exclamation mr-2"></i>
    Budgets table does not exist. Please run the database setup first.
</div>
<?php endif; ?>

<!-- Budget Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php if (!$table_exists || $total_budgets == 0): ?>
    <div class="col-span-full bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
        <i class="fa-solid fa-credit-card text-4xl block mb-2 text-gray-300"></i>
        No budgets found for <?php echo $year; ?>.
        <?php if ($can_create && $table_exists): ?>
        <div class="mt-4">
            <a href="<?php echo BASE_URL; ?>/finance/budget_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
                <i class="fa-solid fa-plus-circle"></i> Create Budget
            </a>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php if ($budgets): while ($budget = $budgets->fetch_assoc()): 
        $variance = ($budget['total_amount'] ?? 0) - ($budget['actual_spent'] ?? 0);
        $percentage = ($budget['total_amount'] ?? 0) > 0 ? (($budget['actual_spent'] ?? 0) / ($budget['total_amount'] ?? 0)) * 100 : 0;
        
        $status_color = 'gray';
        if ($budget['status'] === 'active') $status_color = 'green';
        elseif ($budget['status'] === 'approved') $status_color = 'blue';
        elseif ($budget['status'] === 'closed') $status_color = 'red';
    ?>
    <div class="bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md transition">
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded"><?php echo htmlspecialchars($budget['budget_ref']); ?></span>
                <span class="text-xs bg-<?php echo $status_color; ?>-100 text-<?php echo $status_color; ?>-600 px-2 py-0.5 rounded ml-1">
                    <?php echo ucfirst($budget['status']); ?>
                </span>
                <span class="text-xs bg-purple-100 text-purple-600 px-2 py-0.5 rounded ml-1"><?php echo ucfirst($budget['budget_type']); ?></span>
            </div>
        </div>
        <h3 class="text-lg font-semibold text-gray-800 mt-2"><?php echo htmlspecialchars($budget['title']); ?></h3>
        <div class="mt-3">
            <div class="flex justify-between text-sm">
                <span class="text-gray-500">Budget: UGX <?php echo number_format($budget['total_amount'] ?? 0); ?></span>
                <span class="text-gray-500">Spent: UGX <?php echo number_format($budget['actual_spent'] ?? 0); ?></span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                <div class="bg-<?php echo $percentage > 90 ? 'red' : ($percentage > 70 ? 'yellow' : 'blue'); ?>-600 h-2 rounded-full" style="width: <?php echo min($percentage, 100); ?>%"></div>
            </div>
            <div class="flex justify-between text-xs mt-1">
                <span class="<?php echo $variance >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                    <?php echo $variance >= 0 ? 'Remaining: UGX ' . number_format($variance) : 'Over budget: UGX ' . number_format(abs($variance)); ?>
                </span>
                <span class="text-gray-400"><?php echo number_format($percentage, 1); ?>% used</span>
            </div>
        </div>
        <div class="flex gap-2 mt-3 pt-3 border-t border-gray-100">
            <a href="<?php echo BASE_URL; ?>/finance/budget_view.php?id=<?php echo $budget['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                <i class="fa-regular fa-eye"></i> View
            </a>
            <?php if ($can_create && $budget['status'] !== 'closed'): ?>
            <a href="<?php echo BASE_URL; ?>/finance/budget_edit.php?id=<?php echo $budget['id']; ?>" class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/finance/budget_delete.php" class="inline"
                  onsubmit="return confirm('Delete budget <?php echo htmlspecialchars($budget['budget_ref']); ?>?<?php echo (float)($budget['actual_spent'] ?? 0) > 0 ? ' It has recorded spending, so it will be closed instead.' : ' Its items will also be removed. This cannot be undone.'; ?>');">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="budget_id" value="<?php echo $budget['id']; ?>">
                <input type="hidden" name="redirect" value="/finance/budgets.php">
                <button type="submit" class="text-red-600 hover:text-red-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-trash-can"></i> Delete
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endwhile; endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Budget Management', 'Plan and track organizational budgets', $content);
?>