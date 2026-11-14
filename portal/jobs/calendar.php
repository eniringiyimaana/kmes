<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('jobs.view');

$db = Database::getInstance();
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Get jobs for the month
$start_date = "$year-$month-01";
$end_date = date('Y-m-t', strtotime($start_date));

$sql = "SELECT j.*, " . contactNameSql('c') . " as customer_name 
        FROM jobs j
        LEFT JOIN contacts c ON j.customer_id = c.id
        WHERE j.start_date BETWEEN ? AND ?
        ORDER BY j.start_date ASC";
$stmt = $db->prepare($sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$jobs = $stmt->get_result();

$status_colors = [
    'requested' => 'bg-gray-200',
    'quoted' => 'bg-blue-200',
    'approved' => 'bg-green-200',
    'assigned' => 'bg-yellow-200',
    'in_progress' => 'bg-orange-200',
    'completed' => 'bg-green-400',
    'cancelled' => 'bg-red-200'
];

ob_start(); ?>

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-calendar-days"></i> Job Calendar</h1>
            <p class="text-gray-500 text-sm">View all jobs by month</p>
        </div>
        <div class="flex gap-2">
            <a href="?month=<?php echo $month - 1; ?>&year=<?php echo $month == 1 ? $year - 1 : $year; ?>" 
               class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
                <i class="fa-solid fa-chevron-left"></i> Prev
            </a>
            <span class="bg-gray-100 text-gray-800 px-4 py-2 rounded-lg font-medium">
                <?php echo date('F Y', strtotime($start_date)); ?>
            </span>
            <a href="?month=<?php echo $month + 1; ?>&year=<?php echo $month == 12 ? $year + 1 : $year; ?>" 
               class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
                Next <i class="fa-solid fa-chevron-right"></i>
            </a>
            <a href="?month=<?php echo date('m'); ?>&year=<?php echo date('Y'); ?>" 
               class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                Today
            </a>
        </div>
    </div>
</div>

<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="grid grid-cols-7 gap-px bg-gray-200">
        <?php
        $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        foreach ($days as $day):
        ?>
        <div class="bg-gray-50 p-2 text-center text-xs font-medium text-gray-500 uppercase">
            <?php echo $day; ?>
        </div>
        <?php endforeach; ?>
        
        <?php
        $first_day = date('w', strtotime($start_date));
        $days_in_month = date('t', strtotime($start_date));
        $today = date('Y-m-d');
        
        // Empty days before first day
        for ($i = 0; $i < $first_day; $i++):
        ?>
        <div class="bg-white p-2 min-h-[100px]"></div>
        <?php endfor; ?>
        
        <?php for ($day = 1; $day <= $days_in_month; $day++): 
            $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $is_today = $date === $today;
            $day_jobs = [];
            $jobs->data_seek(0);
            while ($job = $jobs->fetch_assoc()) {
                if ($job['start_date'] <= $date && ($job['end_date'] === null || $job['end_date'] >= $date)) {
                    $day_jobs[] = $job;
                }
            }
        ?>
        <div class="bg-white p-2 min-h-[100px] <?php echo $is_today ? 'bg-blue-50 border border-blue-200' : ''; ?>">
            <div class="font-semibold text-sm <?php echo $is_today ? 'text-blue-600' : 'text-gray-600'; ?>">
                <?php echo $day; ?>
            </div>
            <div class="space-y-1 mt-1">
                <?php foreach (array_slice($day_jobs, 0, 3) as $job): ?>
                <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job['id']; ?>" 
                   class="block text-xs p-1 rounded truncate <?php echo $status_colors[$job['status']] ?? 'bg-gray-200'; ?> hover:opacity-80">
                    <?php echo htmlspecialchars($job['job_number']); ?>
                </a>
                <?php endforeach; ?>
                <?php if (count($day_jobs) > 3): ?>
                <span class="text-xs text-gray-400">+<?php echo count($day_jobs) - 3; ?> more</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endfor; ?>
    </div>
</div>

<div class="mt-4 flex flex-wrap gap-4">
    <span class="text-sm text-gray-600">Status:</span>
    <?php foreach ($status_colors as $status => $color): ?>
    <span class="text-sm flex items-center gap-1">
        <span class="inline-block w-3 h-3 rounded <?php echo $color; ?>"></span>
        <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
    </span>
    <?php endforeach; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Job Calendar', 'View all jobs by month', $content);
?>