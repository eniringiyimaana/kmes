<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'projects'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM projects WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Project deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting project.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/projects/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$project_type = sanitize($_GET['project_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(p.project_code LIKE ? OR p.title LIKE ? OR p.location LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "p.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($project_type) {
    $where_conditions[] = "p.project_type = ?";
    $params[] = $project_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM projects p $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$projects = null;
if ($table_exists) {
    $sql = "SELECT p.*, CONCAT(u.first_name, ' ', u.last_name) as manager_name,
            CONCAT(c.first_name, ' ', c.last_name) as creator_name
            FROM projects p 
            LEFT JOIN users u ON p.manager_id = u.id 
            LEFT JOIN users c ON p.created_by = c.id 
            $where 
            ORDER BY p.created_at DESC 
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $projects = $stmt->get_result();
}

$total_projects = 0;
$active_projects = 0;
$completed_projects = 0;
$type_counts = [];

if ($table_exists) {
    $total_projects = getCount('projects');
    $active_projects = getCount('projects', "status = 'active'");
    $completed_projects = getCount('projects', "status = 'completed'");
    
    $type_result = $db->query("SELECT project_type, COUNT(*) as count FROM projects GROUP BY project_type");
    while ($row = $type_result->fetch_assoc()) {
        $type_counts[$row['project_type']] = $row['count'];
    }
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('projects.create') || $auth->hasPermission('campaigns.create');
$can_edit = $auth->hasPermission('projects.edit') || $auth->hasPermission('campaigns.edit');
$can_delete = $auth->hasPermission('projects.delete') || $auth->hasPermission('campaigns.delete');

// Get project types for filter
$project_types = $db->query("SELECT * FROM project_types WHERE is_active = 1 ORDER BY display_order");

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-folder-tree"></i> Projects</h1>
            <p class="text-gray-500 text-sm">Manage projects, campaigns, programs, and initiatives</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/projects/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-plus-circle"></i> Add Project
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
<div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-folder-tree text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_projects; ?></p><p class="text-xs text-gray-500">Total</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-spinner text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $active_projects; ?></p><p class="text-xs text-gray-500">Active</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center"><i class="fa-solid fa-check-circle text-purple-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $completed_projects; ?></p><p class="text-xs text-gray-500">Completed</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center"><i class="fa-solid fa-folder text-yellow-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['project'] ?? 0; ?></p><p class="text-xs text-gray-500">Projects</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center"><i class="fa-solid fa-bullhorn text-red-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['campaign'] ?? 0; ?></p><p class="text-xs text-gray-500">Campaigns</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-100 flex items-center justify-center"><i class="fa-solid fa-layer-group text-teal-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['program'] ?? 0; ?></p><p class="text-xs text-gray-500">Programs</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by code, title, or location..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="project_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <?php while ($type = $project_types->fetch_assoc()): ?>
            <option value="<?php echo $type['type_code']; ?>" <?php echo $project_type === $type['type_code'] ? 'selected' : ''; ?>><?php echo $type['type_name']; ?></option>
            <?php endwhile; ?>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="planning" <?php echo $status === 'planning' ? 'selected' : ''; ?>>Planning</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="on_hold" <?php echo $status === 'on_hold' ? 'selected' : ''; ?>>On Hold</option>
            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/projects/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Projects Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Start Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Manager</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Projects table not set up yet. Run the migration first.</td></tr>
                <?php elseif (!$projects || $projects->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-folder-tree text-4xl block mb-2 text-gray-300"></i>No projects found.</td></tr>
                <?php else: ?>
                <?php while ($project = $projects->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($project['project_code']); ?></td>
                    <td class="px-4 py-3">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($project['title']); ?></p>
                            <?php if($project['district']): ?>
                            <p class="text-xs text-gray-400"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($project['district']); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full <?php 
                            echo $project['project_type'] === 'project' ? 'bg-blue-100 text-blue-600' : 
                                ($project['project_type'] === 'campaign' ? 'bg-red-100 text-red-600' : 
                                ($project['project_type'] === 'program' ? 'bg-green-100 text-green-600' : 
                                ($project['project_type'] === 'initiative' ? 'bg-yellow-100 text-yellow-600' : 'bg-gray-100 text-gray-600'))); 
                        ?>"><?php echo ucfirst($project['project_type']); ?></span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo $project['start_date'] ? date('d M Y', strtotime($project['start_date'])) : '-'; ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($project['manager_name'] ?? '-'); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $project['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($project['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : ($project['status'] === 'active' ? 'bg-blue-100 text-blue-600' : 'bg-yellow-100 text-yellow-600')); ?>"><?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/projects/view.php?id=<?php echo $project['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/projects/edit.php?id=<?php echo $project['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/projects/index.php?delete=<?php echo $project['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this project?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Projects', 'Manage all projects', $content);