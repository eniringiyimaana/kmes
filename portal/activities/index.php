<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('activities.view');

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'activities'");
$table_exists = $table_check && $table_check->num_rows > 0;

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$activity_type = sanitize($_GET['activity_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(a.activity_code LIKE ? OR a.title LIKE ? OR a.location LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "a.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($activity_type) {
    $where_conditions[] = "a.activity_type = ?";
    $params[] = $activity_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Count + page of activities. Guarded by $table_exists so a not-yet-migrated
// database shows the empty state instead of fataling on COUNT(*).
$total = 0;
$total_pages = 1;
$activities = null;

if ($table_exists) {
    $count_sql = "SELECT COUNT(*) as total FROM activities a $where";
    $count_stmt = $db->prepare($count_sql);
    if ($params) { $count_stmt->bind_param($types, ...$params); }
    $count_stmt->execute();
    $total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $total_pages = max(1, (int)ceil($total / $limit));

    $sql = "SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name 
            FROM activities a 
            LEFT JOIN users u ON a.created_by = u.id 
            $where 
            ORDER BY a.start_date DESC 
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $activities = $stmt->get_result();
}

$total_activities = 0;
$upcoming_activities = 0;
$completed_activities = 0;
$type_counts = [];

if ($table_exists) {
    $total_activities = getCount('activities');
    $upcoming_activities = getCount('activities', "status IN ('planned','confirmed')");
    $completed_activities = getCount('activities', "status = 'completed'");
    
    $type_result = $db->query("SELECT activity_type, COUNT(*) as count FROM activities GROUP BY activity_type");
    while ($row = $type_result->fetch_assoc()) {
        $type_counts[$row['activity_type']] = $row['count'];
    }
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('activities.create');
$can_edit   = $auth->hasPermission('activities.edit');
$can_delete = $auth->hasPermission('activities.delete');
$csrf_field = CSRF::getTokenField();

// Get activity types for filter
$activity_types = false;
if ($table_exists) {
    $activity_types = $db->query("SELECT * FROM activity_types WHERE is_active = 1 ORDER BY display_order");
}

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-calendar-days"></i> Activities</h1>
            <p class="text-gray-500 text-sm">Manage events, field visits, trainings, workshops and other field activities</p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/activities/calendar.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-calendar-days"></i> Calendar
            </a>
            <?php if ($can_create): ?>
            <a href="<?php echo BASE_URL; ?>/activities/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-plus-circle"></i> Add Activity
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $flash_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : ($flash_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-blue-50 border border-blue-200 text-blue-700'); ?>">
    <?php echo htmlspecialchars($flash_message); ?>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-calendar-days text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_activities; ?></p><p class="text-xs text-gray-500">Total</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-clock text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $upcoming_activities; ?></p><p class="text-xs text-gray-500">Upcoming</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center"><i class="fa-solid fa-check-circle text-purple-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $completed_activities; ?></p><p class="text-xs text-gray-500">Completed</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center"><i class="fa-solid fa-calendar text-yellow-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['event'] ?? 0; ?></p><p class="text-xs text-gray-500">Events</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-100 flex items-center justify-center"><i class="fa-solid fa-map-location-dot text-teal-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['field_visit'] ?? 0; ?></p><p class="text-xs text-gray-500">Field Visits</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-orange-100 flex items-center justify-center"><i class="fa-solid fa-chalkboard-user text-orange-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['training'] ?? 0; ?></p><p class="text-xs text-gray-500">Trainings</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by code, title, or location..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="activity_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <?php if ($activity_types): while ($type = $activity_types->fetch_assoc()): ?>
            <?php // 'meeting' filter hidden — meetings live in Meetings module. ?>
            <?php if (($type['type_code'] ?? '') === 'meeting' && $activity_type !== 'meeting') continue; ?>
            <option value="<?php echo $type['type_code']; ?>" <?php echo $activity_type === $type['type_code'] ? 'selected' : ''; ?>><?php echo $type['type_name']; ?></option>
            <?php endwhile; endif; ?>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="planned" <?php echo $status === 'planned' ? 'selected' : ''; ?>>Planned</option>
            <option value="confirmed" <?php echo $status === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
            <option value="in_progress" <?php echo $status === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            <option value="postponed" <?php echo $status === 'postponed' ? 'selected' : ''; ?>>Postponed</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/activities/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Activities Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Activities table not set up yet. Run the migration first.</td></tr>
                <?php elseif (!$activities || $activities->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-calendar-days text-4xl block mb-2 text-gray-300"></i>No activities found.</td></tr>
                <?php else: ?>
                <?php while ($activity = $activities->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($activity['activity_code']); ?></td>
                    <td class="px-4 py-3">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($activity['title']); ?></p>
                            <?php if($activity['district']): ?>
                            <p class="text-xs text-gray-400"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($activity['district']); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full <?php 
                            echo $activity['activity_type'] === 'event' ? 'bg-blue-100 text-blue-600' : 
                                ($activity['activity_type'] === 'field_visit' ? 'bg-green-100 text-green-600' : 
                                ($activity['activity_type'] === 'training' ? 'bg-yellow-100 text-yellow-600' : 
                                ($activity['activity_type'] === 'workshop' ? 'bg-red-100 text-red-600' : 
                                ($activity['activity_type'] === 'seminar' ? 'bg-pink-100 text-pink-600' : 
                                ($activity['activity_type'] === 'conference' ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-600'))))); 
                        ?>"><?php echo ucfirst(str_replace('_', ' ', $activity['activity_type'])); ?></span>
                        <?php if (($activity['activity_type'] ?? '') === 'meeting'): ?>
                        <a class="block text-[11px] text-blue-600 hover:underline mt-1" href="<?php echo BASE_URL; ?>/meetings/index.php">moved to Meetings →</a>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo date('d M Y', strtotime($activity['start_date'])); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($activity['location'] ?? '-'); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $activity['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($activity['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : ($activity['status'] === 'in_progress' ? 'bg-blue-100 text-blue-600' : 'bg-yellow-100 text-yellow-600')); ?>"><?php echo ucfirst(str_replace('_', ' ', $activity['status'])); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/activities/view.php?id=<?php echo $activity['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/activities/manage.php?activity_id=<?php echo $activity['id']; ?>" class="text-purple-600 hover:text-purple-800 p-1" title="Manage participants, checklist, resources"><i class="fa-solid fa-gears"></i></a><a href="<?php echo BASE_URL; ?>/activities/edit.php?id=<?php echo $activity['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><form method="POST" action="<?php echo BASE_URL; ?>/activities/delete.php" class="inline" onsubmit="return confirm('Delete this activity? This cannot be undone.');"><?php echo $csrf_field; ?><input type="hidden" name="activity_id" value="<?php echo (int)$activity['id']; ?>"><button type="submit" class="text-red-600 hover:text-red-800 p-1" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Activities', 'Manage all activities', $content);