<?php
/**
 * Meetings Calendar
 *
 * Month view of the Meetings module. Uses the shared renderer in
 * includes/calendar.php so it matches the Activities calendar exactly; the old
 * inline version had a month-navigation bug (month 0 / 13 were possible) and
 * hardcoded colours instead of the meeting_types lookup.
 */
require_once __DIR__ . '/../includes/page_start.php';
require_once __DIR__ . '/../includes/calendar.php';
$auth->requirePermission('meetings.view');

$db = Database::getInstance();

$table_check  = $db->query("SHOW TABLES LIKE 'meetings'");
$table_exists = $table_check && $table_check->num_rows > 0;

[$year, $month] = calendarNormalize($_GET['year'] ?? date('Y'), $_GET['month'] ?? date('n'));

$filter_type   = sanitize($_GET['meeting_type'] ?? '');
$filter_status = sanitize($_GET['status'] ?? '');

$start_date = sprintf('%04d-%02d-01', $year, $month);
$end_date   = date('Y-m-t', strtotime($start_date));

$meetings = [];
if ($table_exists) {
    $sql = "SELECT id, meeting_code, title, meeting_type, meeting_date, start_time, location, status
            FROM meetings
            WHERE meeting_date BETWEEN ? AND ?";
    $params = [$start_date, $end_date];
    $types  = 'ss';

    if ($filter_type !== '')   { $sql .= " AND meeting_type = ?"; $params[] = $filter_type;   $types .= 's'; }
    if ($filter_status !== '') { $sql .= " AND status = ?";       $params[] = $filter_status; $types .= 's'; }
    $sql .= " ORDER BY meeting_date ASC, start_time ASC";

    $stmt = $db->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) { $meetings[] = $row; }
    }
}

$items_by_date = calendarGroupByDate($meetings, 'meeting_date', [], function ($row) {
    return [
        'url'          => BASE_URL . '/meetings/view.php?id=' . (int)$row['id'],
        'color'        => lookupColorFor('meeting_types', $row['meeting_type'] ?? ''),
        'meta'         => !empty($row['start_time']) ? substr((string)$row['start_time'], 0, 5) : '',
        'is_cancelled' => ($row['status'] ?? '') === 'cancelled',
    ];
});

// Legend + filter list from the meeting_types lookup
$all_types = lookupRows('meeting_types', true);
$legend = [];
foreach ($all_types as $type) {
    $color = (string)($type['color'] ?? '');
    if ($color !== '') { $legend[$type['type_name'] ?? $type['type_code']] = $color; }
}

$month_names = ['January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'];

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type    = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$view_query = array_filter(['meeting_type' => $filter_type, 'status' => $filter_status]);

ob_start(); ?>

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-calendar-days"></i> Meeting Calendar</h1>
            <p class="text-gray-500 text-sm">View all meetings by month</p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/meetings/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
                <i class="fa-solid fa-list"></i> List View
            </a>
            <?php if ($auth->hasPermission('meetings.create')): ?>
            <a href="<?php echo BASE_URL; ?>/meetings/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-plus-circle"></i> New Meeting
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="flash-<?php echo htmlspecialchars($flash_type); ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<?php if (!$table_exists): ?>
<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
    <p class="text-yellow-800 text-sm"><i class="fa-solid fa-triangle-exclamation"></i>
        The meetings table does not exist yet. Run the meetings migration first.</p>
</div>
<?php endif; ?>

<!-- Filters + navigation -->
<div class="bg-white rounded-lg border border-gray-200 p-4 mb-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <input type="hidden" name="year" value="<?php echo (int)$year; ?>">
            <input type="hidden" name="month" value="<?php echo (int)$month; ?>">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Type</label>
                <select name="meeting_type" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="">All Types</option>
                    <?php foreach ($all_types as $type): ?>
                    <option value="<?php echo htmlspecialchars($type['type_code']); ?>"
                        <?php echo $filter_type === $type['type_code'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($type['type_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
                <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="">All Status</option>
                    <?php foreach (['scheduled', 'in_progress', 'completed', 'cancelled', 'postponed'] as $st): ?>
                    <option value="<?php echo $st; ?>" <?php echo $filter_status === $st ? 'selected' : ''; ?>>
                        <?php echo ucfirst(str_replace('_', ' ', $st)); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
            <?php if ($view_query): ?>
            <a href="<?php echo BASE_URL; ?>/meetings/calendar.php?year=<?php echo (int)$year; ?>&month=<?php echo (int)$month; ?>"
               class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm">
                <i class="fa-solid fa-undo"></i> Reset
            </a>
            <?php endif; ?>
        </form>

        <?php echo calendarNav(BASE_URL . '/meetings/calendar.php', $year, $month, $view_query); ?>
    </div>
</div>

<!-- Calendar -->
<?php echo renderMonthCalendar([
    'year'          => $year,
    'month'         => $month,
    'items_by_date' => $items_by_date,
    'empty_text'    => 'No meetings scheduled in ' . $month_names[$month - 1] . ' ' . $year . '.',
    'legend'        => $legend,
    'add_url'       => $auth->hasPermission('meetings.create') ? BASE_URL . '/meetings/add.php' : null,
    'add_label'     => 'Add Meeting',
]); ?>

<style>
.flash-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:8px; }
.flash-error   { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Meeting Calendar', 'View all meetings by month', $content);