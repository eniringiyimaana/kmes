<?php
require_once __DIR__ . '/includes/page_start.php';
require_once __DIR__ . '/includes/dashboard_widgets.php';
require_once __DIR__ . '/includes/dashboard_charts.php';

$db = Database::getInstance();
$user_id = $auth->getUserId();

// ============================================================
// GET STATS FOR DASHBOARD
// ============================================================

// Members Stats
$total_members = getCount('members');
$active_members = getCount('members', "status = 'active'");
$pending_members = getCount('members', "status = 'pending'");
$new_members_this_month = getCount('members', "MONTH(date_joined) = MONTH(CURRENT_DATE()) AND YEAR(date_joined) = YEAR(CURRENT_DATE())");

// Enterprises Stats
$total_enterprises = getCount('enterprises');
$active_enterprises = getCount('enterprises', "status = 'active'");
$total_enterprise_capital = getSum('enterprises', 'current_capital');

// Finance Stats
$total_income = getSum('financial_transactions', 'amount', "transaction_type = 'income' AND status = 'completed'");
$total_expenses = getSum('financial_transactions', 'amount', "transaction_type = 'expense' AND status = 'completed'");
$this_month_income = getSum('financial_transactions', 'amount', "transaction_type = 'income' AND status = 'completed' AND MONTH(transaction_date) = MONTH(CURRENT_DATE()) AND YEAR(transaction_date) = YEAR(CURRENT_DATE())");
$this_month_expenses = getSum('financial_transactions', 'amount', "transaction_type = 'expense' AND status = 'completed' AND MONTH(transaction_date) = MONTH(CURRENT_DATE()) AND YEAR(transaction_date) = YEAR(CURRENT_DATE())");

// Savings Stats
$total_savings = getSum('savings_accounts', 'current_balance', "status = 'active'");
$total_savings_accounts = getCount('savings_accounts', "status = 'active'");

// Loans Stats
$total_loans = getCount('loans');
$active_loans = getCount('loans', "status = 'active'");
$total_loan_outstanding = getSum('loans', 'outstanding_balance', "status IN ('active', 'defaulted')");

// Training Stats
// Unified capacity building programs plus any legacy course records, so the
// dashboard reflects the Capacity Building module without hiding old data.
$total_courses = getCount('training_programs') + getCount('training_courses', "is_active = 1");
$total_training_participants = getCount('program_participants', "status = 'completed'") + getCount('training_registrations', "attendance_status = 'completed'");

// Jobs Stats
$total_jobs = getCount('jobs');
$completed_jobs = getCount('jobs', "status = 'completed'");
$in_progress_jobs = getCount('jobs', "status = 'in_progress'");

// Activities Stats (unified: events, field visits, training-type activities)
$total_activities = getCount('activities');
$upcoming_activities_count = getCount('activities', "start_date >= CURDATE() AND status IN ('planned','confirmed','in_progress')");
$activities_this_week = getCount('activities', "start_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND status IN ('planned','confirmed','in_progress')");

// Pending Items
$pending_members_count = getCount('members', "status = 'pending'");
$pending_finance = getCount('financial_transactions', "status = 'pending'");
$pending_loans = getCount('loan_applications', "status IN ('applied', 'under_review')");
$pending_procurement = getCount('procurement_requests', "status IN ('submitted', 'reviewed')");

// Get unread messages count
$unread_messages = getCount('messages', "recipient_id = $user_id AND is_read = 0 AND is_deleted_by_recipient = 0");

// Get recent activities (audit logs)
$recent_activities = $db->query("
    SELECT al.*, CONCAT(u.first_name, ' ', u.last_name) as user_name
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.id
    ORDER BY al.created_at DESC
    LIMIT 10
");

// Get upcoming training: unified capacity building programs + legacy sessions
$upcoming_sessions = $db->query("
    SELECT tp.title as course_name, tp.start_date, tp.end_date, tp.status
    FROM training_programs tp
    WHERE tp.start_date >= CURDATE() AND tp.status IN ('planning', 'active')
    UNION ALL
    SELECT tc.course_name, ts.start_date, ts.end_date, ts.status
    FROM training_sessions ts
    JOIN training_courses tc ON ts.course_id = tc.id
    WHERE ts.start_date >= CURDATE() AND ts.status IN ('scheduled', 'ongoing')
    ORDER BY start_date ASC
    LIMIT 5
");

// Get upcoming activities (Activities module)
$upcoming_activities = $db->query("
    SELECT id, title, activity_type, start_date, location, status
    FROM activities
    WHERE start_date >= CURDATE() AND status IN ('planned', 'confirmed', 'in_progress')
    ORDER BY start_date ASC
    LIMIT 5
");

// Get recent announcements
$recent_announcements = $db->query("
    SELECT * FROM announcements
    WHERE status = 'published' AND start_date <= CURDATE()
    AND (end_date IS NULL OR end_date >= CURDATE())
    ORDER BY priority DESC, created_at DESC
    LIMIT 3
");

// Get top performing enterprises
$top_enterprises = $db->query("
    SELECT e.id, e.enterprise_name, e.enterprise_type, e.total_revenue, e.net_profit,
           CONCAT(m.first_name, ' ', m.last_name) as manager_name
    FROM enterprises e
    LEFT JOIN members m ON e.manager_id = m.id
    WHERE e.status = 'active' AND e.total_revenue > 0
    ORDER BY e.total_revenue DESC
    LIMIT 5
");

// Get recent members
$recent_members = $db->query("
    SELECT id, member_number, first_name, last_name, photo, date_joined, status
    FROM members
    ORDER BY created_at DESC
    LIMIT 5
");

// Get latest transactions
$latest_transactions = $db->query("
    SELECT ft.*, 
           CONCAT(u.first_name, ' ', u.last_name) as created_by_name
    FROM financial_transactions ft
    LEFT JOIN users u ON ft.created_by = u.id
    ORDER BY ft.created_at DESC
    LIMIT 5
");

$net_surplus = $total_income - $total_expenses;
$this_month_surplus = $this_month_income - $this_month_expenses;

// Pending items array for widget
$pending_items = [];
if ($pending_members_count > 0) {
    $pending_items[] = ['count' => $pending_members_count, 'label' => 'Member Applications', 'link' => BASE_URL . '/members/applications.php'];
}
if ($pending_finance > 0) {
    $pending_items[] = ['count' => $pending_finance, 'label' => 'Finance Transactions', 'link' => BASE_URL . '/finance/index.php?status=pending'];
}
if ($pending_loans > 0) {
    $pending_items[] = ['count' => $pending_loans, 'label' => 'Loan Applications', 'link' => BASE_URL . '/loans/applications.php'];
}
if ($pending_procurement > 0) {
    $pending_items[] = ['count' => $pending_procurement, 'label' => 'Procurement Requests', 'link' => BASE_URL . '/procurement/index.php?status=submitted'];
}
if ($activities_this_week > 0) {
    $pending_items[] = ['count' => $activities_this_week, 'label' => 'Activities This Week', 'link' => BASE_URL . '/activities/index.php'];
}

ob_start(); ?>

<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-gauge-high"></i> Dashboard</h1>
        <p class="text-gray-500 text-sm">Welcome back, <?php echo htmlspecialchars($user['first_name'] ?? 'User'); ?>! Here's what's happening today.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm flex items-center gap-2">
            <i class="fa-regular fa-calendar"></i> <?php echo date('l, F j, Y'); ?>
        </span>
    </div>
</div>

<!-- Stats Row -->
<div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4 mb-6">
    <?php echo renderStatCard('fa-users', 'Members', number_format($total_members), 'blue', '+ ' . $new_members_this_month . ' this month', BASE_URL . '/members/index.php'); ?>
    <?php echo renderStatCard('fa-building', 'Enterprises', number_format($total_enterprises), 'purple', 'Capital: UGX ' . number_format($total_enterprise_capital / 1000000, 1) . 'M', BASE_URL . '/enterprises/index.php'); ?>
    <?php echo renderStatCard('fa-arrow-up', 'Income', 'UGX ' . number_format($this_month_income / 1000000, 1) . 'M', 'green', 'This month', BASE_URL . '/finance/index.php'); ?>
    <?php echo renderStatCard('fa-arrow-down', 'Expenses', 'UGX ' . number_format($this_month_expenses / 1000000, 1) . 'M', 'red', 'This month', BASE_URL . '/finance/index.php'); ?>
    <?php echo renderStatCard('fa-wallet', 'Savings', 'UGX ' . number_format($total_savings / 1000000, 1) . 'M', 'emerald', number_format($total_savings_accounts) . ' accounts', BASE_URL . '/savings/index.php'); ?>
    <?php echo renderStatCard('fa-hand-holding-dollar', 'Loans', 'UGX ' . number_format($total_loan_outstanding / 1000000, 1) . 'M', 'yellow', number_format($active_loans) . ' active', BASE_URL . '/loans/index.php'); ?>
    <?php echo renderStatCard('fa-person-running', 'Activities', number_format($total_activities), 'indigo', number_format($upcoming_activities_count) . ' upcoming', BASE_URL . '/activities/index.php'); ?>
</div>

<!-- Pending Alerts -->
<?php echo renderPendingAlerts($pending_items); ?>

<!-- Quick Actions -->
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    <?php echo renderQuickAction('fa-user-plus', 'Add Member', BASE_URL . '/members/add.php', 'blue'); ?>
    <?php echo renderQuickAction('fa-building', 'Create Enterprise', BASE_URL . '/enterprises/add.php', 'purple'); ?>
    <?php echo renderQuickAction('fa-dollar-sign', 'Add Transaction', BASE_URL . '/finance/add.php', 'green'); ?>
    <?php echo renderQuickAction('fa-person-running', 'New Activity', BASE_URL . '/activities/add.php', 'purple'); ?>
    <?php echo renderQuickAction('fa-pen', 'New Message', BASE_URL . '/messages/compose.php', 'indigo', $unread_messages > 0 ? $unread_messages : null); ?>
</div>

<!-- Charts Section -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Income vs Expenses Chart -->
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-chart-bar"></i> Income vs Expenses</h3>
        <?php
        $chartData = getMonthlyFinanceData($db);
        $chartData = [
            'labels' => $chartData['labels'],
            'datasets' => [
                [
                    'label' => 'Income',
                    'data' => $chartData['income'],
                    'backgroundColor' => 'rgba(52, 211, 153, 0.6)',
                    'borderColor' => '#10b981',
                    'borderWidth' => 1
                ],
                [
                    'label' => 'Expenses',
                    'data' => $chartData['expenses'],
                    'backgroundColor' => 'rgba(239, 68, 68, 0.6)',
                    'borderColor' => '#ef4444',
                    'borderWidth' => 1
                ]
            ]
        ];
        echo generateBarChart('financeChart', $chartData);
        ?>
    </div>

    <!-- Enterprise Types Chart -->
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-chart-pie"></i> Enterprise Types</h3>
        <?php
        $chartData = getEnterpriseTypeDistribution($db);
        echo generatePieChart('enterpriseChart', $chartData);
        ?>
    </div>
</div>

<!-- More Charts -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Member Growth Chart -->
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-users"></i> Member Growth</h3>
        <?php
        $chartData = getMemberGrowthData($db);
        $chartData = [
            'labels' => $chartData['labels'],
            'datasets' => [
                [
                    'label' => 'New Members',
                    'data' => $chartData['data'],
                    'backgroundColor' => 'rgba(59, 130, 246, 0.6)',
                    'borderColor' => '#3b82f6',
                    'borderWidth' => 1
                ]
            ]
        ];
        echo generateBarChart('memberGrowthChart', $chartData);
        ?>
    </div>

    <!-- Job Status Chart -->
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-briefcase"></i> Job Status</h3>
        <?php
        $chartData = getJobStatusDistribution($db);
        echo generatePieChart('jobStatusChart', $chartData);
        ?>
    </div>
</div>

<!-- Main Content Row -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Recent Activity -->
    <div class="lg:col-span-2 bg-white rounded-lg border border-gray-200 p-4">
        <div class="flex justify-between items-center mb-4">
            <h3 class="font-semibold text-gray-700"><i class="fa-solid fa-clock-rotate-left"></i> Recent Activity</h3>
            <?php if ($auth->hasPermission('audit_logs.view')): ?>
            <a href="<?php echo BASE_URL; ?>/admin/audit.php" class="text-blue-600 hover:text-blue-800 text-sm">View All</a>
            <?php endif; ?>
        </div>
        <?php echo renderRecentActivity($recent_activities); ?>
    </div>

    <!-- Right Sidebar -->
    <div class="space-y-6">
        <!-- Upcoming Training -->
        <div class="bg-white rounded-lg border border-gray-200 p-4">
            <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-regular fa-calendar"></i> Upcoming Training</h3>
            <?php echo renderUpcomingSessions($upcoming_sessions); ?>
            <div class="mt-3 pt-3 border-t border-gray-100">
                <a href="<?php echo BASE_URL; ?>/capacity-building/index.php" class="text-blue-600 hover:text-blue-800 text-sm">View Capacity Building</a>
            </div>
        </div>

        <!-- Upcoming Activities -->
        <div class="bg-white rounded-lg border border-gray-200 p-4">
            <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-person-running"></i> Upcoming Activities</h3>
            <?php echo renderUpcomingActivities($upcoming_activities); ?>
            <div class="mt-3 pt-3 border-t border-gray-100">
                <a href="<?php echo BASE_URL; ?>/activities/index.php" class="text-blue-600 hover:text-blue-800 text-sm">View All Activities</a>
            </div>
        </div>

        <!-- Recent Announcements -->
        <div class="bg-white rounded-lg border border-gray-200 p-4">
            <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-bullhorn"></i> Announcements</h3>
            <?php echo renderRecentAnnouncements($recent_announcements); ?>
            <div class="mt-3 pt-3 border-t border-gray-100">
                <a href="<?php echo BASE_URL; ?>/announcements/index.php" class="text-blue-600 hover:text-blue-800 text-sm">View All Announcements</a>
            </div>
        </div>
    </div>
</div>

<!-- Bottom Row -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
    <!-- Top Enterprises -->
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-building"></i> Top Performing Enterprises</h3>
        <?php echo renderTopEnterprises($top_enterprises); ?>
        <div class="mt-3 pt-3 border-t border-gray-100">
            <a href="<?php echo BASE_URL; ?>/enterprises/index.php" class="text-blue-600 hover:text-blue-800 text-sm">View All Enterprises</a>
        </div>
    </div>

    <!-- Recent Members -->
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-users"></i> Recent Members</h3>
        <?php echo renderRecentMembers($recent_members); ?>
        <div class="mt-3 pt-3 border-t border-gray-100">
            <a href="<?php echo BASE_URL; ?>/members/index.php" class="text-blue-600 hover:text-blue-800 text-sm">View All Members</a>
        </div>
    </div>
</div>

<!-- Latest Transactions -->
<div class="bg-white rounded-lg border border-gray-200 p-4 mt-6">
    <div class="flex justify-between items-center mb-4">
        <h3 class="font-semibold text-gray-700"><i class="fa-solid fa-dollar-sign"></i> Latest Transactions</h3>
        <a href="<?php echo BASE_URL; ?>/finance/index.php" class="text-blue-600 hover:text-blue-800 text-sm">View All</a>
    </div>
    
    <?php if ($latest_transactions->num_rows === 0): ?>
    <p class="text-gray-500 text-center py-4">No transactions found.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Date</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Description</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Type</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Amount</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($txn = $latest_transactions->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($txn['transaction_date']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-800"><?php echo htmlspecialchars(truncateText($txn['description'] ?? '', 30)); ?></td>
                    <td class="px-4 py-2">
                        <?php if ($txn['transaction_type'] === 'income'): ?>
                        <span class="text-green-600"><i class="fa-solid fa-arrow-up"></i> Income</span>
                        <?php else: ?>
                        <span class="text-red-600"><i class="fa-solid fa-arrow-down"></i> Expense</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-2 text-sm text-right font-medium <?php echo $txn['transaction_type'] === 'income' ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($txn['amount'] ?? 0); ?>
                    </td>
                    <td class="px-4 py-2"><?php echo getStatusBadge($txn['status'] ?? 'pending'); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Auto-refresh script -->
<script>
// Auto-refresh pending counts every 60 seconds
setTimeout(function() {
    location.reload();
}, 60000);
</script>

<?php
$content = ob_get_clean();
renderPage('Dashboard', 'Welcome to KYEDI Management & Enterprise System', $content);
?>