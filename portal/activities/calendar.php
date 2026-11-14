<?php
/**
 * Activities Calendar
 *
 * Month view of the unified Activities module, with optional type/status
 * filters. Colours come from the activity_types lookup so they stay in sync
 * with what administrators configure in admin/types.php.
 */
require_once __DIR__ . '/../includes/page_start.php';
require_once __DIR__ . '/../includes/calendar.php';
$auth->requirePermission('activities.view');

$db = Database::getInstance();

$table_check  = $db->query("SHOW TABLES LIKE 'activities'");
$table_exists = $table_check && $table_check->num_rows > 0;

[$year, $month] = calendarNormalize($_GET['year'] ?? date('Y'), $_GET['month'] ?? date('n'));

$filter_type   = sanitize($_GET['activity_type'] ?? '');
$filter_status = sanitize($_GET['status'] ?? '');

$start_date = sprintf('%04d-%02d-01', $year, $month);
$end_date   = date('Y-m-t', strtotime($start_date));

$activities = [];
if ($table_exists) {
    // An activity belongs on a day if its span overlaps the visible month, so a
    // visit running 28 Aug - 03 Sep shows up in both months.
    $sql = "SELECT id, activity_code, title, activity_type, start_date, end_date, start_time,
                   location, status
            FROM activities
            WHERE start_date <= ?
              AND COALESCE(end_date, start_date) >= ?";
    $params = [$end_date, $start_date];
    $types  = 'ss';

    if ($filter_type !== '')   { $sql .= " AND activity_type = ?"; $params[] = $filter_type;   $types .= 's'; }
    if ($filter_status !== '') { $sql .= " AND status = ?";        $params[] = $filter_status; $types .= 's'; }
    $sql .= " ORDER BY start_date ASC, start_time ASC";

    $stmt = $db->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) { $activities[] = $row; }
    }
}

// Multi-day activities appear on every day they cover.
$items_by_date = calendarGroupByDate($activities, 'start_date', ['end_date'], function ($row) {
    return [
        'url'          => BASE_URL . '/activities/view.php?id=' . (int)$row['id'],
        'color'        => lookupColorFor('activity_types', $row['activity_type'] ?? ''),
        'meta'         => !empty($row['start_time']) ? substr((string)$row['start_time'], 0, 5) : '',
        'is_cancelled' => ($row['status'] ?? '') === 'cancelled',
    ];
});

// Legend + filter list from the active activity types (meetings excluded - they
// live in the Meetings module).
$all_types = array_values(array_filter(
    lookupRows('activity_types', true),
    fn($t) => ($t['type_code'] ?? '') !== 'meeting'
));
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

$view_query = array_filter(['activity_type' => $filter_type, 'status' => $filter_status]);

ob_start(); ?>

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-calendar-days"></i> Activity Calendar</h1>
            <p class="text-gray-500 text-sm">Events, field visits and other activities by month</p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/activities/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
                <i class="fa-solid fa-list"></i> List View
            </a>
            <?php if ($auth->hasPermission('activities.create')): ?>
            <a href="<?php echo BASE_URL; ?>/activities/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-plus-circle"></i> New Activity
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
        The activities table does not exist yet. Run <code>db/activities_unified.sql</code> first.</p>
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
                <select name="activity_type" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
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
                    <?php foreach (['planned', 'confirmed', 'in_progress', 'completed', 'cancelled', 'postponed'] as $st): ?>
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
            <a href="<?php echo BASE_URL; ?>/activities/calendar.php?year=<?php echo (int)$year; ?>&month=<?php echo (int)$month; ?>"
               class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm">
                <i class="fa-solid fa-undo"></i> Reset
            </a>
            <?php endif; ?>
        </form>

        <?php echo calendarNav(BASE_URL . '/activities/calendar.php', $year, $month, $view_query); ?>
    </div>
</div>

<!-- Calendar -->
<?php echo renderMonthCalendar([
    'year'          => $year,
    'month'         => $month,
    'items_by_date' => $items_by_date,
    'empty_text'    => 'No activities scheduled in ' . $month_names[$month - 1] . ' ' . $year . '.',
    'legend'        => $legend,
    'add_url'       => $auth->hasPermission('activities.create') ? BASE_URL . '/activities/add.php' : null,
    'add_label'     => 'Add Activity',
]); ?>

<style>
.flash-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:8px; }
.flash-error   { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Activity Calendar', 'Activities by month', $content);