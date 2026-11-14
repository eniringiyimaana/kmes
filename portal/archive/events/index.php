<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'events'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM events WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Event deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting event.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/events/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$event_type = sanitize($_GET['event_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(e.title LIKE ? OR e.event_number LIKE ? OR e.venue LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "e.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($event_type) {
    $where_conditions[] = "e.event_type = ?";
    $params[] = $event_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM events e $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$events = null;
if ($table_exists) {
    $sql = "SELECT e.*, 
                   CONCAT(m.first_name, ' ', m.last_name) as organizer_name,
                   (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id) as registration_count
            FROM events e
            LEFT JOIN members m ON e.organizer_id = m.id
            $where
            ORDER BY e.start_datetime DESC
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $events = $stmt->get_result();
}

$total_events = 0;
$upcoming_events = 0;
$ongoing_events = 0;

if ($table_exists) {
    $total_events = getCount('events');
    $upcoming_events = getCount('events', "status = 'published' AND start_datetime > NOW()");
    $ongoing_events = getCount('events', "status = 'ongoing'");
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('events.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('events.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('events.delete') || $auth->hasPermission('members.delete');

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-calendar-days"></i> Events</h1>
            <p class="text-gray-500 text-sm">Manage events, workshops, and meetings</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/events/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-plus-circle"></i> Create Event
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
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-calendar-days text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_events; ?></p><p class="text-xs text-gray-500">Total Events</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center"><i class="fa-solid fa-hourglass-start text-yellow-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $upcoming_events; ?></p><p class="text-xs text-gray-500">Upcoming</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-play-circle text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $ongoing_events; ?></p><p class="text-xs text-gray-500">Ongoing</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by title, number, or venue..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>Draft</option>
            <option value="published" <?php echo $status === 'published' ? 'selected' : ''; ?>>Published</option>
            <option value="ongoing" <?php echo $status === 'ongoing' ? 'selected' : ''; ?>>Ongoing</option>
            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            <option value="postponed" <?php echo $status === 'postponed' ? 'selected' : ''; ?>>Postponed</option>
        </select>
        <select name="event_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <option value="workshop" <?php echo $event_type === 'workshop' ? 'selected' : ''; ?>>Workshop</option>
            <option value="seminar" <?php echo $event_type === 'seminar' ? 'selected' : ''; ?>>Seminar</option>
            <option value="conference" <?php echo $event_type === 'conference' ? 'selected' : ''; ?>>Conference</option>
            <option value="meeting" <?php echo $event_type === 'meeting' ? 'selected' : ''; ?>>Meeting</option>
            <option value="training" <?php echo $event_type === 'training' ? 'selected' : ''; ?>>Training</option>
            <option value="community" <?php echo $event_type === 'community' ? 'selected' : ''; ?>>Community</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/events/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Events Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Event #</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Venue</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date/Time</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Event tables not set up yet.</td></tr>
                <?php elseif (!$events || $events->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-calendar-days text-4xl block mb-2 text-gray-300"></i>No events found.</td></tr>
                <?php else: ?>
                <?php while ($event = $events->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($event['event_number']); ?></td>
                    <td class="px-4 py-3"><div><p class="font-medium text-gray-800"><?php echo htmlspecialchars($event['title']); ?></p><?php if($event['organizer_name']): ?><p class="text-xs text-gray-400">Organizer: <?php echo htmlspecialchars($event['organizer_name']); ?></p><?php endif; ?></div></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600"><?php echo ucfirst($event['event_type']); ?></span></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($event['venue'] ?? '-'); ?></td>
                    <td class="px-4 py-3 text-sm"><?php echo date('M j, Y g:i A', strtotime($event['start_datetime'])); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $event['status'] === 'ongoing' ? 'bg-green-100 text-green-600' : ($event['status'] === 'completed' ? 'bg-purple-100 text-purple-600' : ($event['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : ($event['status'] === 'published' ? 'bg-blue-100 text-blue-600' : 'bg-gray-100 text-gray-600'))); ?>"><?php echo ucfirst($event['status']); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/events/view.php?id=<?php echo $event['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/events/edit.php?id=<?php echo $event['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/events/index.php?delete=<?php echo $event['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this event?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Events', 'Manage events and meetings', $content);