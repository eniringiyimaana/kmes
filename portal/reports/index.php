<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.view');

$db = Database::getInstance();

// ============================================================
// PERMISSION CHECK
// ============================================================
if (!$auth->hasPermission('reports.view')) {
    $perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'reports.view'");
    if ($perm_check->num_rows === 0) {
        $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('reports.view', 'View Reports', 'reports')");
        $perm_id = $db->lastInsertId();
        $db->query("INSERT INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id) ON DUPLICATE KEY UPDATE role_id = 1");
        $auth = new Auth();
        $auth->requireLogin();
        $user = $auth->getCurrentUser();
        
        if (!$auth->hasPermission('reports.view')) {
            ob_start(); ?>
            <div class="bg-yellow-50 border border-yellow-200 p-6 rounded-lg text-center">
                <div class="text-4xl text-yellow-600 mb-3">⚠️</div>
                <h2 class="text-lg font-semibold text-yellow-800">Permission Issue</h2>
                <p class="text-yellow-700 mt-2">The reports.view permission was not found. Please contact your administrator.</p>
                <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                    <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
                </a>
            </div>
            <?php
            $content = ob_get_clean();
            renderPage('Reports', 'View and generate system reports.', $content);
            exit;
        }
    } else {
        ob_start(); ?>
        <div class="bg-red-50 border border-red-200 p-6 rounded-lg text-center">
            <div class="text-4xl text-red-500 mb-3">🔒</div>
            <h2 class="text-lg font-semibold text-red-800">Access Denied</h2>
            <p class="text-red-700 mt-2">You don't have permission to view reports. Please contact your administrator.</p>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
            </a>
        </div>
        <?php
        $content = ob_get_clean();
        renderPage('Reports', 'View and generate system reports.', $content);
        exit;
    }
}

// ============================================================
// GET STATS FOR DASHBOARD
// ============================================================

// Members Stats
$total_members = getCount('members');
$active_members = getCount('members', "status = 'active'");
$pending_members = getCount('members', "status = 'pending'");

// Enterprises Stats
$total_enterprises = getCount('enterprises');
$active_enterprises = getCount('enterprises', "status = 'active'");
$total_enterprise_capital = getSum('enterprises', 'current_capital');

// Finance Stats
$total_income = getSum('financial_transactions', 'amount', "transaction_type = 'income' AND status = 'completed'");
$total_expenses = getSum('financial_transactions', 'amount', "transaction_type = 'expense' AND status = 'completed'");
$net_surplus = $total_income - $total_expenses;

// Savings Stats
$total_savings = getSum('savings_accounts', 'current_balance', "status = 'active'");
$total_savings_accounts = getCount('savings_accounts', "status = 'active'");

// Loans Stats
$total_loans = getCount('loans');
$active_loans = getCount('loans', "status = 'active'");
$total_loan_outstanding = getSum('loans', 'outstanding_balance', "status IN ('active', 'defaulted')");

// Training Stats
$total_courses = getCount('training_programs') + getCount('training_courses', "is_active = 1");
$total_training_participants = getCount('program_participants', "status = 'completed'") + getCount('training_registrations', "attendance_status = 'completed'");

// Jobs Stats
$total_jobs = getCount('jobs');
$completed_jobs = getCount('jobs', "status = 'completed'");
$in_progress_jobs = getCount('jobs', "status = 'in_progress'");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>

<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-chart-pie"></i> Reports Dashboard</h1>
        <p class="text-gray-500 text-sm">View and generate system reports.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <?php if ($auth->hasPermission('reports.export')): ?>
        <a href="<?php echo BASE_URL; ?>/reports/export.php" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-file-export"></i> Export Reports
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Report Categories -->
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 mb-6">
    <a href="<?php echo BASE_URL; ?>/reports/summary.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition hover:border-blue-400">
        <div class="text-3xl text-blue-600 mb-2">📊</div>
        <h3 class="font-semibold text-gray-800">Summary Report</h3>
        <p class="text-xs text-gray-500">Overall system overview</p>
    </a>
    <a href="<?php echo BASE_URL; ?>/reports/members.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition hover:border-blue-400">
        <div class="text-3xl text-green-600 mb-2">👥</div>
        <h3 class="font-semibold text-gray-800">Members Report</h3>
        <p class="text-xs text-gray-500">Member demographics & trends</p>
    </a>
    <a href="<?php echo BASE_URL; ?>/reports/finance.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition hover:border-blue-400">
        <div class="text-3xl text-yellow-600 mb-2">💰</div>
        <h3 class="font-semibold text-gray-800">Finance Report</h3>
        <p class="text-xs text-gray-500">Income, expenses & budgets</p>
    </a>
    <a href="<?php echo BASE_URL; ?>/reports/enterprises.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition hover:border-blue-400">
        <div class="text-3xl text-purple-600 mb-2">🏢</div>
        <h3 class="font-semibold text-gray-800">Enterprises Report</h3>
        <p class="text-xs text-gray-500">Enterprise performance</p>
    </a>
    <a href="<?php echo BASE_URL; ?>/reports/training.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition hover:border-blue-400">
        <div class="text-3xl text-orange-600 mb-2">🎓</div>
        <h3 class="font-semibold text-gray-800">Training Report</h3>
        <p class="text-xs text-gray-500">Training completion & courses</p>
    </a>
    <a href="<?php echo BASE_URL; ?>/reports/activities.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition hover:border-blue-400">
        <div class="text-3xl text-indigo-600 mb-2">📅</div>
        <h3 class="font-semibold text-gray-800">Activities Report</h3>
        <p class="text-xs text-gray-500">Events, field visits & budgets</p>
    </a>
    <a href="<?php echo BASE_URL; ?>/reports/jobs.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition hover:border-blue-400">
        <div class="text-3xl text-teal-600 mb-2">🔧</div>
        <h3 class="font-semibold text-gray-800">Jobs Report</h3>
        <p class="text-xs text-gray-500">Job status & revenue</p>
    </a>
    <a href="<?php echo BASE_URL; ?>/reports/loans.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition hover:border-blue-400">
        <div class="text-3xl text-red-600 mb-2">💳</div>
        <h3 class="font-semibold text-gray-800">Loans Report</h3>
        <p class="text-xs text-gray-500">Loan portfolio & repayments</p>
    </a>
    <a href="<?php echo BASE_URL; ?>/reports/savings.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition hover:border-blue-400">
        <div class="text-3xl text-emerald-600 mb-2">🏦</div>
        <h3 class="font-semibold text-gray-800">Savings Report</h3>
        <p class="text-xs text-gray-500">Savings & deposits</p>
    </a>
</div>

<!-- Quick Stats -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-users text-blue-500"></i> Members</p>
        <div class="flex justify-between">
            <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_members); ?></p>
            <p class="text-sm text-gray-400 mt-1">Active: <?php echo number_format($active_members); ?></p>
        </div>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-building text-purple-500"></i> Enterprises</p>
        <div class="flex justify-between">
            <p class="text-2xl font-bold text-purple-600"><?php echo number_format($total_enterprises); ?></p>
            <p class="text-sm text-gray-400 mt-1">Capital: UGX <?php echo number_format($total_enterprise_capital); ?></p>
        </div>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-wallet text-green-500"></i> Savings</p>
        <div class="flex justify-between">
            <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_savings); ?></p>
            <p class="text-sm text-gray-400 mt-1">Accounts: <?php echo number_format($total_savings_accounts); ?></p>
        </div>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-hand-holding-dollar text-red-500"></i> Loans</p>
        <div class="flex justify-between">
            <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_loan_outstanding); ?></p>
            <p class="text-sm text-gray-400 mt-1">Active: <?php echo number_format($active_loans); ?></p>
        </div>
    </div>
</div>

<!-- Additional Stats -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <h3 class="font-semibold text-gray-700 mb-2"><i class="fa-solid fa-dollar-sign"></i> Financial Summary</h3>
        <div class="space-y-1">
            <div class="flex justify-between text-sm"><span class="text-gray-500">Income</span><span class="text-green-600">UGX <?php echo number_format($total_income); ?></span></div>
            <div class="flex justify-between text-sm"><span class="text-gray-500">Expenses</span><span class="text-red-600">UGX <?php echo number_format($total_expenses); ?></span></div>
            <div class="flex justify-between text-sm font-bold border-t pt-1"><span class="text-gray-700">Net Surplus</span><span class="<?php echo $net_surplus >= 0 ? 'text-green-600' : 'text-red-600'; ?>">UGX <?php echo number_format($net_surplus); ?></span></div>
        </div>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <h3 class="font-semibold text-gray-700 mb-2"><i class="fa-solid fa-graduation-cap"></i> Training Summary</h3>
        <div class="space-y-1">
            <div class="flex justify-between text-sm"><span class="text-gray-500">Programs &amp; Courses</span><span class="font-medium"><?php echo number_format($total_courses); ?></span></div>
            <div class="flex justify-between text-sm"><span class="text-gray-500">Graduates</span><span class="font-medium"><?php echo number_format($total_training_participants); ?></span></div>
        </div>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <h3 class="font-semibold text-gray-700 mb-2"><i class="fa-solid fa-briefcase"></i> Jobs Summary</h3>
        <div class="space-y-1">
            <div class="flex justify-between text-sm"><span class="text-gray-500">Total Jobs</span><span class="font-medium"><?php echo number_format($total_jobs); ?></span></div>
            <div class="flex justify-between text-sm"><span class="text-gray-500">Completed</span><span class="text-green-600"><?php echo number_format($completed_jobs); ?></span></div>
            <div class="flex justify-between text-sm"><span class="text-gray-500">In Progress</span><span class="text-yellow-600"><?php echo number_format($in_progress_jobs); ?></span></div>
        </div>
    </div>
</div>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Reports Dashboard', 'View and generate system reports.', $content);
?>