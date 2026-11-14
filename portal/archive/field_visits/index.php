<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'field_visits'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM field_visits WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Field visit deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting field visit.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/field_visits/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$visit_type = sanitize($_GET['visit_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(fv.title LIKE ? OR fv.visit_number LIKE ? OR fv.location LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "fv.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($visit_type) {
    $where_conditions[] = "fv.visit_type = ?";
    $params[] = $visit_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM field_visits fv $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$visits = null;
if ($table_exists) {
    $sql = "SELECT fv.*, 
                   CONCAT(m.first_name, ' ', m.last_name) as lead_name,
                   (SELECT COUNT(*) FROM field_visit_participants WHERE visit_id = fv.id) as participant_count
            FROM field_visits fv
            LEFT JOIN members m ON fv.lead_person_id = m.id
            $where
            ORDER BY fv.visit_date DESC
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $visits = $stmt->get_result();
}

$total_visits = 0;
$completed_visits = 0;
$planned_visits = 0;

if ($table_exists) {
    $total_visits = getCount('field_visits');
    $completed_visits = getCount('field_visits', "status = 'completed'");
    $planned_visits = getCount('field_visits', "status = 'planned'");
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('field_visits.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('field_visits.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('field_visits.delete') || $auth->hasPermission('members.delete');

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-map-location-dot"></i> Field Visits</h1>
            <p class="text-gray-500 text-sm">Track and manage field visits and monitoring activities</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/field_visits/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-plus-circle"></i> Add Field Visit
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
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-map-location-dot text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_visits; ?></p><p class="text-xs text-gray-500">Total Visits</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center"><i class="fa-solid fa-calendar-check text-yellow-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $planned_visits; ?></p><p class="text-xs text-gray-500">Planned</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-check-circle text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $completed_visits; ?></p><p class="text-xs text-gray-500">Completed</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by title, number, or location..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="planned" <?php echo $status === 'planned' ? 'selected' : ''; ?>>Planned</option>
            <option value="in_progress" <?php echo $status === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            <option value="postponed" <?php echo $status === 'postponed' ? 'selected' : ''; ?>>Postponed</option>
        </select>
        <select name="visit_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <option value="monitoring" <?php echo $visit_type === 'monitoring' ? 'selected' : ''; ?>>Monitoring</option>
            <option value="evaluation" <?php echo $visit_type === 'evaluation' ? 'selected' : ''; ?>>Evaluation</option>
            <option value="inspection" <?php echo $visit_type === 'inspection' ? 'selected' : ''; ?>>Inspection</option>
            <option value="training" <?php echo $visit_type === 'training' ? 'selected' : ''; ?>>Training</option>
            <option value="community_outreach" <?php echo $visit_type === 'community_outreach' ? 'selected' : ''; ?>>Community Outreach</option>
            <option value="research" <?php echo $visit_type === 'research' ? 'selected' : ''; ?>>Research</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/field_visits/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Visits Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Visit #</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Field visit tables not set up yet.</td></tr>
                <?php elseif (!$visits || $visits->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-map-location-dot text-4xl block mb-2 text-gray-300"></i>No field visits found.</td></tr>
                <?php else: ?>
                <?php while ($visit = $visits->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($visit['visit_number']); ?></td>
                    <td class="px-4 py-3"><div><p class="font-medium text-gray-800"><?php echo htmlspecialchars($visit['title']); ?></p><?php if($visit['lead_name']): ?><p class="text-xs text-gray-400">Lead: <?php echo htmlspecialchars($visit['lead_name']); ?></p><?php endif; ?></div></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600"><?php echo ucwords(str_replace('_', ' ', $visit['visit_type'])); ?></span></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($visit['location'] ?? '-'); ?></td>
                    <td class="px-4 py-3 text-sm"><?php echo date('M j, Y', strtotime($visit['visit_date'])); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $visit['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($visit['status'] === 'in_progress' ? 'bg-blue-100 text-blue-600' : ($visit['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : 'bg-yellow-100 text-yellow-600')); ?>"><?php echo ucwords(str_replace('_', ' ', $visit['status'])); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/field_visits/view.php?id=<?php echo $visit['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/field_visits/edit.php?id=<?php echo $visit['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/field_visits/index.php?delete=<?php echo $visit['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this field visit?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Field Visits', 'Track and manage field visits', $content);