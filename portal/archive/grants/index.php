<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'grants'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM grants WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Grant deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting grant.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/grants/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$grant_type = sanitize($_GET['grant_type'] ?? '');
$priority = sanitize($_GET['priority'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(g.title LIKE ? OR g.funder_name LIKE ? OR g.grant_number LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "g.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($grant_type) {
    $where_conditions[] = "g.grant_type = ?";
    $params[] = $grant_type;
    $types .= 's';
}

if ($priority) {
    $where_conditions[] = "g.priority = ?";
    $params[] = $priority;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM grants g $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$grants = null;
if ($table_exists) {
    $sql = "SELECT g.*, 
                   CONCAT(m.first_name, ' ', m.last_name) as manager_name,
                   p.program_name
            FROM grants g
            LEFT JOIN members m ON g.manager_id = m.id
            LEFT JOIN programs p ON g.program_id = p.id
            $where
            ORDER BY g.created_at DESC
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $grants = $stmt->get_result();
}

$total_grants = 0;
$active_grants = 0;
$total_awarded = 0;
$total_requested = 0;

if ($table_exists) {
    $total_grants = getCount('grants');
    $active_grants = getCount('grants', "status IN ('active','submitted','under_review','approved')");
    $awarded_result = $db->query("SELECT COALESCE(SUM(amount_awarded), 0) as total FROM grants WHERE status IN ('active','completed')");
    $total_awarded = $awarded_result->fetch_assoc()['total'] ?? 0;
    $requested_result = $db->query("SELECT COALESCE(SUM(amount_requested), 0) as total FROM grants");
    $total_requested = $requested_result->fetch_assoc()['total'] ?? 0;
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('grants.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('grants.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('grants.delete') || $auth->hasPermission('members.delete');

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-award"></i> Grant Management</h1>
            <p class="text-gray-500 text-sm">Track grant opportunities, applications, and awards</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/grants/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-plus-circle"></i> Add Grant
        </a>
        <?php endif; ?>
    </div>
</div>
<?php if ($flash_message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $flash_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : ($flash_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-blue-50 border border-blue-200 text-blue-700'); ?>">
    <?php echo htmlspecialchars($flash_message); ?>
</div>
<?php endif; ?>
<!-- Stats -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-award text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_grants; ?></p><p class="text-xs text-gray-500">Total Grants</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-spinner text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $active_grants; ?></p><p class="text-xs text-gray-500">Active Grants</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center"><i class="fa-solid fa-file-invoice-dollar text-purple-600"></i></div><div><p class="text-2xl font-bold text-gray-800">UGX <?php echo number_format($total_requested); ?></p><p class="text-xs text-gray-500">Total Requested</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center"><i class="fa-solid fa-check-circle text-yellow-600"></i></div><div><p class="text-2xl font-bold text-gray-800">UGX <?php echo number_format($total_awarded); ?></p><p class="text-xs text-gray-500">Total Awarded</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by title, funder, or number..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="researching" <?php echo $status === 'researching' ? 'selected' : ''; ?>>Researching</option>
            <option value="drafting" <?php echo $status === 'drafting' ? 'selected' : ''; ?>>Drafting</option>
            <option value="submitted" <?php echo $status === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
            <option value="under_review" <?php echo $status === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
            <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
        </select>
        <select name="grant_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <option value="government" <?php echo $grant_type === 'government' ? 'selected' : ''; ?>>Government</option>
            <option value="foundation" <?php echo $grant_type === 'foundation' ? 'selected' : ''; ?>>Foundation</option>
            <option value="corporate" <?php echo $grant_type === 'corporate' ? 'selected' : ''; ?>>Corporate</option>
            <option value="multilateral" <?php echo $grant_type === 'multilateral' ? 'selected' : ''; ?>>Multilateral</option>
            <option value="bilateral" <?php echo $grant_type === 'bilateral' ? 'selected' : ''; ?>>Bilateral</option>
        </select>
        <select name="priority" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Priorities</option>
            <option value="low" <?php echo $priority === 'low' ? 'selected' : ''; ?>>Low</option>
            <option value="medium" <?php echo $priority === 'medium' ? 'selected' : ''; ?>>Medium</option>
            <option value="high" <?php echo $priority === 'high' ? 'selected' : ''; ?>>High</option>
            <option value="critical" <?php echo $priority === 'critical' ? 'selected' : ''; ?>>Critical</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/grants/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Grants Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Grant #</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Funder</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Requested</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Awarded</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Priority</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Grant tables not set up yet.</td></tr>
                <?php elseif (!$grants || $grants->num_rows === 0): ?>
                <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-award text-4xl block mb-2 text-gray-300"></i>No grants found.</td></tr>
                <?php else: ?>
                <?php while ($grant = $grants->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($grant['grant_number']); ?></td>
                    <td class="px-4 py-3"><div><p class="font-medium text-gray-800"><?php echo htmlspecialchars($grant['title']); ?></p><?php if($grant['submission_deadline']): ?><p class="text-xs text-gray-400">Deadline: <?php echo date('M j, Y', strtotime($grant['submission_deadline'])); ?></p><?php endif; ?></div></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($grant['funder_name']); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600"><?php echo ucfirst($grant['grant_type']); ?></span></td>
                    <td class="px-4 py-3 text-sm text-right font-medium">UGX <?php echo number_format($grant['amount_requested']); ?></td>
                    <td class="px-4 py-3 text-sm text-right font-medium text-green-600">UGX <?php echo number_format($grant['amount_awarded']); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $grant['status'] === 'active' ? 'bg-green-100 text-green-600' : ($grant['status'] === 'completed' ? 'bg-purple-100 text-purple-600' : ($grant['status'] === 'rejected' ? 'bg-red-100 text-red-600' : 'bg-blue-100 text-blue-600')); ?>"><?php echo ucwords(str_replace('_', ' ', $grant['status'])); ?></span></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $grant['priority'] === 'critical' ? 'bg-red-100 text-red-600' : ($grant['priority'] === 'high' ? 'bg-orange-100 text-orange-600' : ($grant['priority'] === 'medium' ? 'bg-yellow-100 text-yellow-600' : 'bg-gray-100 text-gray-600')); ?>"><?php echo ucfirst($grant['priority']); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/grants/view.php?id=<?php echo $grant['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/grants/edit.php?id=<?php echo $grant['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/grants/index.php?delete=<?php echo $grant['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this grant?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Grants', 'Track grant opportunities, applications, and awards', $content);
?>
