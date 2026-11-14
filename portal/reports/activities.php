<?php
/**
 * Activities Report
 *
 * Delivery, participation and budget utilisation for the unified Activities
 * module (events, field visits, training-type activities). Table access is
 * guarded so the report renders before db/activities_unified.sql is applied.
 */
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.view');

$db = Database::getInstance();

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

$table_check = $db->query("SHOW TABLES LIKE 'activities'");
$table_exists = $table_check && $table_check->num_rows > 0;

$total_activities = 0;
$completed_activities = 0;
$upcoming_activities = 0;
$total_budget = 0.0;
$total_actual = 0.0;
$total_participants = 0;
$by_type = [];
$by_status = [];
$monthly = [];
$upcoming_rows = [];
$by_district = [];

if ($table_exists) {
    $total_activities     = getCount('activities');
    $completed_activities = getCount('activities', "status = 'completed'");
    $upcoming_activities  = getCount('activities', "start_date >= CURDATE() AND status IN ('planned','confirmed','in_progress')");
    $total_budget         = getSum('activities', 'budget');
    $total_actual         = getSum('activities', 'actual_cost');
    $total_participants   = getCount('activity_participants');

    $r = $db->query("SELECT activity_type, COUNT(*) AS c, COALESCE(SUM(budget),0) AS b, COALESCE(SUM(actual_cost),0) AS a
                     FROM activities GROUP BY activity_type ORDER BY c DESC");
    while ($r && ($row = $r->fetch_assoc())) { $by_type[] = $row; }

    $r = $db->query("SELECT status, COUNT(*) AS c FROM activities GROUP BY status");
    while ($r && ($row = $r->fetch_assoc())) { $by_status[$row['status']] = (int)$row['c']; }

    $stmt = $db->prepare("SELECT MONTH(start_date) AS m, COUNT(*) AS c FROM activities WHERE YEAR(start_date) = ? GROUP BY m ORDER BY m");
    $stmt->bind_param("i", $year);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) { $monthly[(int)$row['m']] = (int)$row['c']; }

    $r = $db->query("SELECT id, title, activity_type, start_date, location, status, attendees_expected, budget
                     FROM activities WHERE start_date >= CURDATE()
                     ORDER BY start_date ASC LIMIT 10");
    while ($r && ($row = $r->fetch_assoc())) { $upcoming_rows[] = $row; }

    $r = $db->query("SELECT district, COUNT(*) AS c FROM activities
                     WHERE district IS NOT NULL AND district <> ''
                     GROUP BY district ORDER BY c DESC LIMIT 8");
    while ($r && ($row = $r->fetch_assoc())) { $by_district[] = $row; }
}

$completion_rate = $total_activities > 0 ? round(($completed_activities / $total_activities) * 100, 1) : 0;
$budget_used     = $total_budget > 0 ? round(($total_actual / $total_budget) * 100, 1) : 0;
$month_names     = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$max_month       = $monthly ? max($monthly) : 0;

ob_start(); ?>

<!-- Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-person-running"></i> Activities Report</h1>
        <p class="text-gray-500 text-sm">Activity delivery, participation and budget utilisation</p>
    </div>
    <div class="flex gap-2">
        <a href="<?php echo BASE_URL; ?>/reports/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <form method="GET" class="flex gap-2">
            <select name="year" class="px-3 py-2 border border-gray-300 rounded-lg">
                <?php for ($y = date('Y') - 3; $y <= date('Y'); $y++): ?>
                <option value="<?php echo $y; ?>" <?php echo $year === $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Apply</button>
        </form>
    </div>
</div>

<?php if (!$table_exists): ?>
<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
    <p class="text-yellow-800 text-sm"><i class="fa-solid fa-triangle-exclamation"></i> The activities tables do not exist yet. Run <code>db/activities_unified.sql</code> (or <code>db/migrate_activities.php</code>) first.</p>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Activities</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_activities); ?></p>
        <p class="text-xs text-gray-400">Completion: <?php echo $completion_rate; ?>%</p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Upcoming</p>
        <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($upcoming_activities); ?></p>
        <p class="text-xs text-gray-400">Completed: <?php echo number_format($completed_activities); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Participants</p>
        <p class="text-2xl font-bold text-purple-600"><?php echo number_format($total_participants); ?></p>
        <p class="text-xs text-gray-400">Across all activities</p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Budget vs Actual</p>
        <p class="text-2xl font-bold text-green-600"><?php echo $budget_used; ?>%</p>
        <p class="text-xs text-gray-400">UGX <?php echo number_format($total_actual); ?> of <?php echo number_format($total_budget); ?></p>
    </div>
</div>

<!-- Breakdown -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-tags"></i> By Activity Type</h3>
        <?php if (!$by_type): ?>
        <p class="text-gray-500 text-sm">No activities recorded.</p>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Type</th><th class="text-right">Count</th><th class="text-right">Budget</th><th class="text-right">Actual</th></tr></thead>
                <tbody>
                    <?php foreach ($by_type as $row): ?>
                    <tr>
                        <td><?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($row['activity_type']))); ?></td>
                        <td class="text-right font-medium"><?php echo number_format((int)$row['c']); ?></td>
                        <td class="text-right text-gray-600"><?php echo number_format((float)$row['b']); ?></td>
                        <td class="text-right text-gray-600"><?php echo number_format((float)$row['a']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-list-check"></i> By Status</h3>
        <?php if (!$by_status): ?>
        <p class="text-gray-500 text-sm">No activities recorded.</p>
        <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($by_status as $status => $count): ?>
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-600"><?php echo ucfirst(str_replace('_', ' ', $status)); ?></span>
                <span class="font-medium text-gray-800"><?php echo number_format($count); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <h3 class="font-semibold text-gray-700 mt-5 mb-3"><i class="fa-solid fa-location-dot"></i> Top Districts</h3>
        <?php if (!$by_district): ?>
        <p class="text-gray-500 text-sm">No district data.</p>
        <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($by_district as $row): ?>
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-600"><?php echo htmlspecialchars($row['district']); ?></span>
                <span class="font-medium text-gray-800"><?php echo number_format((int)$row['c']); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Monthly -->
<div class="bg-white rounded-lg border border-gray-200 p-4 mb-6">
    <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-chart-column"></i> Activities Started in <?php echo $year; ?></h3>
    <div class="space-y-2">
        <?php foreach ($month_names as $i => $name): $count = $monthly[$i + 1] ?? 0; $pct = $max_month > 0 ? round(($count / $max_month) * 100) : 0; ?>
        <div class="flex items-center gap-3 text-sm">
            <span class="w-8 text-gray-500"><?php echo $name; ?></span>
            <div class="flex-1 bg-gray-100 rounded-full h-3">
                <div class="bg-blue-500 h-3 rounded-full" style="width: <?php echo $pct; ?>%"></div>
            </div>
            <span class="w-10 text-right text-gray-600"><?php echo $count; ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Upcoming -->
<div class="bg-white rounded-lg border border-gray-200 p-4">
    <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-regular fa-calendar"></i> Upcoming Activities</h3>
    <?php if (!$upcoming_rows): ?>
    <p class="text-gray-500 text-sm">No upcoming activities.</p>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Date</th><th>Activity</th><th>Type</th><th>Location</th><th class="text-right">Expected</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($upcoming_rows as $row): ?>
                <tr>
                    <td class="text-gray-600"><?php echo $row['start_date'] ? date('d M Y', strtotime($row['start_date'])) : '-'; ?></td>
                    <td><a href="<?php echo BASE_URL; ?>/activities/view.php?id=<?php echo (int)$row['id']; ?>" class="text-blue-600 hover:underline"><?php echo htmlspecialchars($row['title']); ?></a></td>
                    <td class="text-gray-600"><?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($row['activity_type']))); ?></td>
                    <td class="text-gray-600"><?php echo htmlspecialchars($row['location'] ?? '-'); ?></td>
                    <td class="text-right text-gray-600"><?php echo number_format((int)($row['attendees_expected'] ?? 0)); ?></td>
                    <td>
                        <span class="px-2 py-1 text-xs rounded-full <?php echo $row['status'] === 'confirmed' ? 'bg-blue-100 text-blue-600' : 'bg-yellow-100 text-yellow-600'; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($row['status']))); ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Activities Report', 'Activity delivery, participation and budget utilisation', $content);