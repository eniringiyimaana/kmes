<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'meetings'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM meetings WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Meeting deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting meeting.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$meeting_type = sanitize($_GET['meeting_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(m.meeting_code LIKE ? OR m.title LIKE ? OR m.location LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "m.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($meeting_type) {
    $where_conditions[] = "m.meeting_type = ?";
    $params[] = $meeting_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM meetings m $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$meetings = null;
if ($table_exists) {
    $sql = "SELECT m.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name 
            FROM meetings m 
            LEFT JOIN users u ON m.created_by = u.id 
            $where 
            ORDER BY m.meeting_date DESC 
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $meetings = $stmt->get_result();
}

$total_meetings = 0;
$scheduled_meetings = 0;
$completed_meetings = 0;
$type_counts = [];

if ($table_exists) {
    $total_meetings = getCount('meetings');
    $scheduled_meetings = getCount('meetings', "status IN ('scheduled','in_progress')");
    $completed_meetings = getCount('meetings', "status = 'completed'");
    
    $type_result = $db->query("SELECT meeting_type, COUNT(*) as count FROM meetings GROUP BY meeting_type");
    while ($row = $type_result->fetch_assoc()) {
        $type_counts[$row['meeting_type']] = $row['count'];
    }
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('meetings.create') || $auth->hasPermission('resolutions.create');
$can_edit = $auth->hasPermission('meetings.edit') || $auth->hasPermission('resolutions.edit');
$can_delete = $auth->hasPermission('meetings.delete') || $auth->hasPermission('resolutions.delete');

$meeting_types = $db->query("SELECT * FROM meeting_types WHERE is_active = 1 ORDER BY display_order");

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-users"></i> Meetings</h1>
            <p class="text-gray-500 text-sm">Manage meetings, resolutions, and decisions</p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/meetings/calendar.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-calendar-days"></i> Calendar
            </a>
            <?php if ($can_create): ?>
            <a href="<?php echo BASE_URL; ?>/meetings/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-plus-circle"></i> Add Meeting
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
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-users text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_meetings; ?></p><p class="text-xs text-gray-500">Total</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-clock text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $scheduled_meetings; ?></p><p class="text-xs text-gray-500">Upcoming</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center"><i class="fa-solid fa-check-circle text-purple-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $completed_meetings; ?></p><p class="text-xs text-gray-500">Completed</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center"><i class="fa-solid fa-calendar text-yellow-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['meeting'] ?? 0; ?></p><p class="text-xs text-gray-500">Meetings</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center"><i class="fa-solid fa-gavel text-red-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['resolution'] ?? 0; ?></p><p class="text-xs text-gray-500">Resolutions</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-100 flex items-center justify-center"><i class="fa-solid fa-user-tie text-teal-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['board_meeting'] ?? 0; ?></p><p class="text-xs text-gray-500">Board</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by code, title, or location..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="meeting_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <?php while ($type = $meeting_types->fetch_assoc()): ?>
            <option value="<?php echo $type['type_code']; ?>" <?php echo $meeting_type === $type['type_code'] ? 'selected' : ''; ?>><?php echo $type['type_name']; ?></option>
            <?php endwhile; ?>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="scheduled" <?php echo $status === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
            <option value="in_progress" <?php echo $status === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            <option value="postponed" <?php echo $status === 'postponed' ? 'selected' : ''; ?>>Postponed</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/meetings/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Meetings Table -->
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
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Meetings table not set up yet. Run the migration first.</td></tr>
                <?php elseif (!$meetings || $meetings->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-users text-4xl block mb-2 text-gray-300"></i>No meetings found.</td></tr>
                <?php else: ?>
                <?php while ($meeting = $meetings->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($meeting['meeting_code']); ?></td>
                    <td class="px-4 py-3">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($meeting['title']); ?></p>
                            <?php if($meeting['district']): ?>
                            <p class="text-xs text-gray-400"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($meeting['district']); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full <?php 
                            echo $meeting['meeting_type'] === 'meeting' ? 'bg-blue-100 text-blue-600' : 
                                ($meeting['meeting_type'] === 'resolution' ? 'bg-red-100 text-red-600' : 
                                ($meeting['meeting_type'] === 'board_meeting' ? 'bg-green-100 text-green-600' : 
                                ($meeting['meeting_type'] === 'team_meeting' ? 'bg-yellow-100 text-yellow-600' : 
                                ($meeting['meeting_type'] === 'stakeholder' ? 'bg-purple-100 text-purple-600' : 'bg-gray-100 text-gray-600')))); 
                        ?>"><?php echo ucfirst(str_replace('_', ' ', $meeting['meeting_type'])); ?></span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo date('d M Y', strtotime($meeting['meeting_date'])); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($meeting['location'] ?? '-'); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $meeting['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($meeting['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : ($meeting['status'] === 'in_progress' ? 'bg-blue-100 text-blue-600' : 'bg-yellow-100 text-yellow-600')); ?>"><?php echo ucfirst(str_replace('_', ' ', $meeting['status'])); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/meetings/view.php?id=<?php echo $meeting['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/meetings/attendees.php?meeting_id=<?php echo $meeting['id']; ?>" class="text-purple-600 hover:text-purple-800 p-1" title="Attendees"><i class="fa-solid fa-users"></i></a><a href="<?php echo BASE_URL; ?>/meetings/edit.php?id=<?php echo $meeting['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/meetings/index.php?delete=<?php echo $meeting['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this meeting?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Meetings', 'Manage all meetings', $content);