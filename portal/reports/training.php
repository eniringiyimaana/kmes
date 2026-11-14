<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.view');

$db = Database::getInstance();

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// ============================================================
// TRAINING REPORT DATA
// ============================================================

// Totals - unified capacity building programs plus legacy training records
$total_courses = getCount('training_programs') + getCount('training_courses', "is_active = 1");
$total_sessions = getCount('training_sessions');
$total_registrations = getCount('program_participants') + getCount('training_registrations');
$total_completed = getCount('program_participants', "status = 'completed'") + getCount('training_registrations', "attendance_status = 'completed'");

// Program / course completion rates
$course_sql = "SELECT course_name, SUM(total_registered) as total_registered, SUM(completed) as completed FROM (
                    SELECT tp.title as course_name,
                           (SELECT COUNT(*) FROM program_participants pp WHERE pp.program_id = tp.id) as total_registered,
                           (SELECT COUNT(*) FROM program_participants pp WHERE pp.program_id = tp.id AND pp.status = 'completed') as completed
                    FROM training_programs tp
                    UNION ALL
                    SELECT tc.course_name,
                           COUNT(tr.id) as total_registered,
                           SUM(CASE WHEN tr.attendance_status = 'completed' THEN 1 ELSE 0 END) as completed
                    FROM training_courses tc
                    LEFT JOIN training_sessions ts ON tc.id = ts.course_id
                    LEFT JOIN training_registrations tr ON ts.id = tr.session_id
                    WHERE tc.is_active = 1
                    GROUP BY tc.id
               ) combined
               GROUP BY course_name
               ORDER BY completed DESC";
$course_data = $db->query($course_sql);

// Monthly registrations (capacity building enrolments + legacy registrations)
$monthly_sql = "SELECT month, COUNT(*) as count FROM (
                    SELECT MONTH(registration_date) as month FROM program_participants WHERE YEAR(registration_date) = ?
                    UNION ALL
                    SELECT MONTH(registration_date) as month FROM training_registrations WHERE YEAR(registration_date) = ?
                ) combined
                GROUP BY month
                ORDER BY month ASC";
$monthly_stmt = $db->prepare($monthly_sql);
$monthly_stmt->bind_param("ii", $year, $year);
$monthly_stmt->execute();
$monthly_data = $monthly_stmt->get_result();

// Session / program status breakdown (planning->scheduled, active->ongoing)
$session_status = [];
$status_sql = "SELECT status, COUNT(*) as count FROM (
                   SELECT CASE WHEN status = 'planning' THEN 'scheduled'
                               WHEN status = 'active' THEN 'ongoing'
                               ELSE status END as status
                   FROM training_programs
                   UNION ALL
                   SELECT status FROM training_sessions
               ) combined
               GROUP BY status";
$status_result = $db->query($status_sql);
while ($row = $status_result->fetch_assoc()) {
    $session_status[$row['status']] = $row['count'];
}

// Recent graduates (capacity building completions + legacy registrations)
$recent_sql = "SELECT * FROM (
                   SELECT COALESCE(pp.created_at, pp.registration_date) as completion_date,
                          COALESCE(NULLIF(c.organization_name, ''), NULLIF(CONCAT_WS(' ', c.contact_first_name, c.contact_last_name), ''), pp.participant_name) as member_name,
                          tp.title as course_name, tp.program_code as session_code
                   FROM program_participants pp
                   JOIN training_programs tp ON pp.program_id = tp.id
                   LEFT JOIN contacts c ON pp.contact_id = c.id
                   WHERE pp.status = 'completed'
                   UNION ALL
                   SELECT COALESCE(tr.completion_date, tr.updated_at) as completion_date,
                          CONCAT(m.first_name, ' ', m.last_name) as member_name,
                          tc.course_name, ts.session_code
                   FROM training_registrations tr
                   LEFT JOIN members m ON tr.member_id = m.id
                   LEFT JOIN training_sessions ts ON tr.session_id = ts.id
                   LEFT JOIN training_courses tc ON ts.course_id = tc.id
                   WHERE tr.attendance_status = 'completed'
               ) recent
               ORDER BY completion_date DESC
               LIMIT 20";
$recent_data = $db->query($recent_sql);

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-graduation-cap"></i> Training Report</h1>
        <p class="text-gray-500 text-sm">Training course completion and statistics</p>
    </div>
    <div class="flex gap-2">
        <a href="<?php echo BASE_URL; ?>/reports/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <form method="GET" class="flex gap-2">
            <select name="year" class="px-3 py-2 border border-gray-300 rounded-lg">
                <?php for ($y = date('Y') - 3; $y <= date('Y'); $y++): ?>
                <option value="<?php echo $y; ?>" <?php echo $year === $y ? 'selected' : ''; ?>>
                    <?php echo $y; ?>
                </option>
                <?php endfor; ?>
            </select>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-filter"></i> Apply
            </button>
        </form>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Programs &amp; Courses</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_courses); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Sessions</p>
        <p class="text-2xl font-bold text-purple-600"><?php echo number_format($total_sessions); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Enrolments</p>
        <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($total_registrations); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Graduates</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($total_completed); ?></p>
    </div>
</div>

<!-- Session Status -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Session Status</h3>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="text-center p-3 bg-gray-50 rounded-lg">
            <p class="text-xl font-bold text-blue-600"><?php echo number_format($session_status['scheduled'] ?? 0); ?></p>
            <p class="text-sm text-gray-500">Scheduled</p>
        </div>
        <div class="text-center p-3 bg-gray-50 rounded-lg">
            <p class="text-xl font-bold text-yellow-600"><?php echo number_format($session_status['ongoing'] ?? 0); ?></p>
            <p class="text-sm text-gray-500">Ongoing</p>
        </div>
        <div class="text-center p-3 bg-gray-50 rounded-lg">
            <p class="text-xl font-bold text-green-600"><?php echo number_format($session_status['completed'] ?? 0); ?></p>
            <p class="text-sm text-gray-500">Completed</p>
        </div>
        <div class="text-center p-3 bg-gray-50 rounded-lg">
            <p class="text-xl font-bold text-red-600"><?php echo number_format($session_status['cancelled'] ?? 0); ?></p>
            <p class="text-sm text-gray-500">Cancelled</p>
        </div>
    </div>
</div>

<!-- Course Completion Rates -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Course Completion Rates</h3>
    <?php if ($course_data->num_rows === 0): ?>
    <p class="text-gray-500">No course data available.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Course</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Registered</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Completed</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Rate</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($row = $course_data->fetch_assoc()): 
                    $rate = $row['total_registered'] > 0 ? round(($row['completed'] / $row['total_registered']) * 100, 1) : 0;
                ?>
                <tr>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($row['course_name']); ?></td>
                    <td class="px-4 py-2 text-right"><?php echo number_format($row['total_registered']); ?></td>
                    <td class="px-4 py-2 text-right text-green-600"><?php echo number_format($row['completed']); ?></td>
                    <td class="px-4 py-2 text-right font-bold <?php echo $rate >= 70 ? 'text-green-600' : ($rate >= 50 ? 'text-yellow-600' : 'text-red-600'); ?>">
                        <?php echo $rate; ?>%
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Monthly Registrations -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">Monthly Registrations (<?php echo $year; ?>)</h3>
    <?php if ($monthly_data->num_rows === 0): ?>
    <p class="text-gray-500">No registration data available.</p>
    <?php else: ?>
    <div class="grid grid-cols-6 md:grid-cols-12 gap-2">
        <?php 
        $months = [];
        while ($row = $monthly_data->fetch_assoc()) {
            $months[$row['month']] = $row['count'];
        }
        for ($m = 1; $m <= 12; $m++):
            $count = $months[$m] ?? 0;
        ?>
        <div class="text-center">
            <span class="text-xs text-gray-500"><?php echo $month_names[$m-1]; ?></span>
            <p class="text-sm font-bold <?php echo $count > 0 ? 'text-blue-600' : 'text-gray-300'; ?>">
                <?php echo number_format($count); ?>
            </p>
        </div>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Recent Graduates -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Recent Graduates</h3>
    <?php if ($recent_data->num_rows === 0): ?>
    <p class="text-gray-500">No recent graduates.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Course</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Session</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Completed</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($row = $recent_data->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 font-medium"><?php echo htmlspecialchars($row['member_name'] ?? 'N/A'); ?></td>
                    <td class="px-4 py-2 text-sm"><?php echo htmlspecialchars($row['course_name']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($row['session_code']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($row['completion_date'] ?? $row['updated_at']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Training Report', 'Training course completion and statistics', $content);
?>