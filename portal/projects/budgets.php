<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('projects.view');

$db = Database::getInstance();

// ============================================================
// PERMISSION CHECK
// ============================================================
if (!$auth->hasPermission('projects.view')) {
    $perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'projects.view'");
    if ($perm_check->num_rows === 0) {
        $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('projects.view', 'View Projects', 'projects')");
        $perm_id = $db->lastInsertId();
        $db->query("INSERT INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id) ON DUPLICATE KEY UPDATE role_id = 1");
        $auth = new Auth();
        $auth->requireLogin();
        $user = $auth->getCurrentUser();
        
        if (!$auth->hasPermission('projects.view')) {
            ob_start(); ?>
            <div class="bg-yellow-50 border border-yellow-200 p-6 rounded-lg text-center">
                <div class="text-4xl text-yellow-600 mb-3">⚠️</div>
                <h2 class="text-lg font-semibold text-yellow-800">Permission Issue</h2>
                <p class="text-yellow-700 mt-2">The projects.view permission was not found. Please contact your administrator.</p>
                <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                    <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
                </a>
            </div>
            <?php
            $content = ob_get_clean();
            renderPage('Project Budgets', 'Manage project and organizational budget allocations and expenditures.', $content);
            exit;
        }
    } else {
        ob_start(); ?>
        <div class="bg-red-50 border border-red-200 p-6 rounded-lg text-center">
            <div class="text-4xl text-red-500 mb-3">🔒</div>
            <h2 class="text-lg font-semibold text-red-800">Access Denied</h2>
            <p class="text-red-700 mt-2">You don't have permission to view project budgets. Please contact your administrator.</p>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
            </a>
        </div>
        <?php
        $content = ob_get_clean();
        renderPage('Project Budgets', 'Manage project and organizational budget allocations and expenditures.', $content);
        exit;
    }
}

// ============================================================
// MAIN BUDGETS LISTING
// ============================================================

$search = sanitize($_GET['search'] ?? '');
$type = sanitize($_GET['type'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$project_filter = (int)($_GET['project'] ?? 0);
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(title LIKE ? OR budget_ref LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
    $types .= 'ss';
}

if ($type) {
    $where_conditions[] = "budget_type = ?";
    $params[] = $type;
    $types .= 's';
}

if ($status) {
    $where_conditions[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($project_filter) {
    $where_conditions[] = "budget_type = 'project' AND source_id = ?";
    $params[] = $project_filter;
    $types .= 'i';
}

if ($year) {
    $where_conditions[] = "fiscal_year = ?";
    $params[] = $year;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM budgets $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get budgets
$sql = "SELECT b.*, 
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name,
               CONCAT(a.first_name, ' ', a.last_name) as approved_by_name,
               (SELECT COUNT(*) FROM budget_items WHERE budget_id = b.id) as item_count,
               CASE b.budget_type
                   WHEN 'project' THEN (SELECT project_name FROM projects WHERE id = b.source_id)
                   WHEN 'enterprise' THEN (SELECT enterprise_name FROM enterprises WHERE id = b.source_id)
                   ELSE NULL
               END as source_name
        FROM budgets b
        LEFT JOIN users u ON b.created_by = u.id
        LEFT JOIN users a ON b.approved_by = a.id
        $where
        ORDER BY b.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$budgets = $stmt->get_result();

// Stats
$total_budgets = getCount('budgets');
$active_budgets = getCount('budgets', "status IN ('active', 'approved')");
$total_amount = getSum('budgets', 'total_amount');
$total_spent = getSum('budgets', 'actual_spent');

// Budget types for filter
$budget_types = ['organization', 'project', 'enterprise', 'department'];
$statuses = ['draft', 'approved', 'active', 'closed'];

// Projects for the project filter dropdown
$filter_projects = $db->query("SELECT id, project_name FROM projects ORDER BY project_name");

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('finance.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('finance.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('finance.delete');
$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
$can_edit = $auth->hasPermission('finance.edit') || $auth->hasPermission('members.edit');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-credit-card"></i> Project Budgets</h1>
        <p class="text-gray-500 text-sm">Manage project and organizational budget allocations and expenditures.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a href="<?php echo BASE_URL; ?>/projects/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back to Projects
        </a>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/finance/budget_add.php<?php echo $project_filter ? '?project_id=' . $project_filter : ''; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-plus-circle"></i> Create Budget
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Budgets</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_budgets); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Active</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($active_budgets); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Allocated</p>
        <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($total_amount); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Spent</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_spent); ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[150px]">
            <input type="text" name="search" placeholder="Search by title or reference..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="type" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Types</option>
            <?php foreach ($budget_types as $t): ?>
            <option value="<?php echo $t; ?>" <?php echo $type === $t ? 'selected' : ''; ?>>
                <?php echo ucfirst($t); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Status</option>
            <?php foreach ($statuses as $s): ?>
            <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>>
                <?php echo ucfirst($s); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="year" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <?php for ($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
            <option value="<?php echo $y; ?>" <?php echo $year === $y ? 'selected' : ''; ?>>
                <?php echo $y; ?>
            </option>
            <?php endfor; ?>
        </select>
        <select name="project" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Projects</option>
            <?php while ($fp = $filter_projects->fetch_assoc()): ?>
            <option value="<?php echo $fp['id']; ?>" <?php echo $project_filter === (int)$fp['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($fp['project_name']); ?>
            </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/projects/budgets.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Budgets Grid -->
<?php if ($budgets->num_rows === 0): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-credit-card text-4xl block mb-2 text-gray-300"></i>
    No budgets found.
    <?php if ($can_create): ?>
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/finance/budget_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
            <i class="fa-solid fa-plus-circle"></i> Create First Budget
        </a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php while ($budget = $budgets->fetch_assoc()): 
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
                <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-mono">
                    <?php echo htmlspecialchars($budget['budget_ref']); ?>
                </span>
                <span class="text-xs bg-<?php echo $status_color; ?>-100 text-<?php echo $status_color; ?>-600 px-2 py-0.5 rounded ml-1">
                    <?php echo ucfirst($budget['status']); ?>
                </span>
                <span class="text-xs bg-purple-100 text-purple-600 px-2 py-0.5 rounded ml-1">
                    <?php echo ucfirst($budget['budget_type']); ?>
                </span>
            </div>
            <span class="text-xs text-gray-400"><?php echo $budget['fiscal_year']; ?></span>
        </div>
        <h3 class="text-lg font-semibold text-gray-800 mt-2"><?php echo htmlspecialchars($budget['title']); ?></h3>
        <?php if (!empty($budget['source_name'])): ?>
        <p class="text-xs text-gray-500 mt-1">
            <i class="fa-solid fa-link"></i>
            <?php echo ($budget['budget_type'] === 'enterprise' ? 'Enterprise: ' : 'Project: ') . htmlspecialchars($budget['source_name']); ?>
        </p>
        <?php endif; ?>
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
        <div class="flex flex-wrap gap-1 mt-3 pt-3 border-t border-gray-100">
            <a href="<?php echo BASE_URL; ?>/finance/budget_view.php?id=<?php echo $budget['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                <i class="fa-regular fa-eye"></i> View
            </a>
            <?php if ($can_edit && $budget['status'] !== 'closed'): ?>
            <a href="<?php echo BASE_URL; ?>/finance/budget_edit.php?id=<?php echo $budget['id']; ?>" class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/finance/budget_delete.php" class="inline"
                  onsubmit="return confirm('Delete budget <?php echo htmlspecialchars($budget['budget_ref']); ?>?<?php echo (float)($budget['actual_spent'] ?? 0) > 0 ? ' It has recorded spending, so it will be closed instead.' : ' Its items will also be removed. This cannot be undone.'; ?>');">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="budget_id" value="<?php echo $budget['id']; ?>">
                <input type="hidden" name="redirect" value="/projects/budgets.php">
                <button type="submit" class="text-red-600 hover:text-red-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-trash-can"></i> Delete
                </button>
            </form>
            <?php endif; ?>
            <span class="text-xs text-gray-400 ml-auto">
                <i class="fa-regular fa-file-lines"></i> <?php echo $budget['item_count']; ?> items
            </span>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="flex flex-wrap items-center justify-between gap-2 mt-4">
    <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
    <div class="flex gap-1 flex-wrap">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $project_filter ? '&project=' . $project_filter : ''; ?><?php echo $year ? '&year=' . $year : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?>
        <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $project_filter ? '&project=' . $project_filter : ''; ?><?php echo $year ? '&year=' . $year : ''; ?>" 
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $project_filter ? '&project=' . $project_filter : ''; ?><?php echo $year ? '&year=' . $year : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Quick Actions -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
        <h4 class="font-medium text-blue-800"><i class="fa-solid fa-plus-circle"></i> Create New Budget</h4>
        <p class="text-sm text-blue-700 mt-1">Plan and allocate funds for projects and departments.</p>
        <a href="<?php echo BASE_URL; ?>/finance/budget_add.php" class="inline-block mt-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
            <i class="fa-solid fa-plus"></i> Create Budget
        </a>
    </div>
    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
        <h4 class="font-medium text-green-800"><i class="fa-solid fa-file-pie-chart"></i> Budget Reports</h4>
        <p class="text-sm text-green-700 mt-1">View budget performance and variance reports.</p>
        <a href="<?php echo BASE_URL; ?>/finance/reports.php?type=budgets" class="inline-block mt-2 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm">
            <i class="fa-solid fa-chart-bar"></i> View Reports
        </a>
    </div>
    <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
        <h4 class="font-medium text-purple-800"><i class="fa-solid fa-credit-card"></i> Budget Items</h4>
        <p class="text-sm text-purple-700 mt-1">Manage budget line items and track spending.</p>
        <a href="<?php echo BASE_URL; ?>/finance/budget_items.php" class="inline-block mt-2 bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm">
            <i class="fa-solid fa-list"></i> Manage Items
        </a>
    </div>
</div>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Project Budgets', 'Manage project and organizational budget allocations and expenditures.', $content);
?>