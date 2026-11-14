<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// ============================================================
// PERMISSION CHECK - Show friendly message if denied
// ============================================================
if (!$auth->hasPermission('jobs.view')) {
    // Check if permission exists at all
    $perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'jobs.view'");
    if ($perm_check->num_rows === 0) {
        // Permission doesn't exist - create it
        $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('jobs.view', 'View Jobs', 'jobs')");
        // Assign to super_admin
        $perm_id = $db->lastInsertId();
        $db->query("INSERT INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id) ON DUPLICATE KEY UPDATE role_id = 1");
        // Reload user permissions
        $auth = new Auth();
        $auth->requireLogin();
        $user = $auth->getCurrentUser();
        
        // Check again
        if (!$auth->hasPermission('jobs.view')) {
            ob_start(); ?>
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-briefcase"></i> Jobs & Work</h1>
                <p class="text-gray-500 text-sm">Manage all KYEDI jobs and work assignments</p>
            </div>
            <div class="bg-yellow-50 border border-yellow-200 p-6 rounded-lg text-center">
                <div class="text-4xl text-yellow-600 mb-3">⚠️</div>
                <h2 class="text-lg font-semibold text-yellow-800">Permission Issue</h2>
                <p class="text-yellow-700 mt-2">The jobs.view permission was not found. Please contact your administrator.</p>
                <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                    <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
                </a>
            </div>
            <?php
            $content = ob_get_clean();
            renderPage('Jobs', 'Manage all KYEDI jobs and work assignments', $content);
            exit;
        }
    } else {
        // Permission exists but user doesn't have it - show access denied
        ob_start(); ?>
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-briefcase"></i> Jobs & Work</h1>
            <p class="text-gray-500 text-sm">Manage all KYEDI jobs and work assignments</p>
        </div>
        <div class="bg-red-50 border border-red-200 p-6 rounded-lg text-center">
            <div class="text-4xl text-red-500 mb-3">🔒</div>
            <h2 class="text-lg font-semibold text-red-800">Access Denied</h2>
            <p class="text-red-700 mt-2">You don't have permission to view jobs. Please contact your administrator.</p>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
            </a>
        </div>
        <?php
        $content = ob_get_clean();
        renderPage('Jobs', 'Manage all KYEDI jobs and work assignments', $content);
        exit;
    }
}

// ============================================================
// MAIN JOBS LISTING
// ============================================================

// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$customer = (int)($_GET['customer'] ?? 0);
$service_type = (int)($_GET['service_type'] ?? 0);
$date_from = sanitize($_GET['date_from'] ?? '');
$date_to = sanitize($_GET['date_to'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(j.job_number LIKE ? OR j.description LIKE ? OR c.name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "j.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($customer) {
    $where_conditions[] = "j.customer_id = ?";
    $params[] = $customer;
    $types .= 'i';
}

if ($service_type) {
    $where_conditions[] = "j.service_type_id = ?";
    $params[] = $service_type;
    $types .= 'i';
}

if ($date_from) {
    $where_conditions[] = "j.start_date >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if ($date_to) {
    $where_conditions[] = "j.start_date <= ?";
    $params[] = $date_to;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM jobs j $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_result = $count_stmt->get_result();
$total = $total_result->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get jobs
$sql = "SELECT j.*, 
               " . contactNameSql('c') . " as customer_name, 
               c.phone as customer_phone,
               st.service_name, 
               st.category as service_category,
               t.team_name,
               CONCAT(m.first_name, ' ', m.last_name) as team_leader_name,
               (SELECT COUNT(*) FROM job_members WHERE job_id = j.id) as member_count
        FROM jobs j
        LEFT JOIN contacts c ON j.customer_id = c.id
        LEFT JOIN service_types st ON j.service_type_id = st.id
        LEFT JOIN teams t ON j.team_id = t.id
        LEFT JOIN members m ON j.team_leader_id = m.id
        $where
        ORDER BY j.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$jobs = $stmt->get_result();

// Get filter options
$customers = getContactOptions(['customer']);
if (!$customers || $customers->num_rows === 0) {
    $customers = getContactOptions();
}

$service_types_sql = "SELECT id, service_name FROM service_types WHERE is_active = 1 ORDER BY service_name";
$service_types = $db->query($service_types_sql);

// Status statistics
$status_counts = [];
$status_query = "SELECT status, COUNT(*) as count FROM jobs GROUP BY status";
$status_result = $db->query($status_query);
while ($row = $status_result->fetch_assoc()) {
    $status_counts[$row['status']] = $row['count'];
}

// Get flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jobs - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .sidebar { background: #0d2b3e; min-height: 100vh; width: 260px; position: fixed; top: 0; left: 0; overflow-y: auto; z-index: 50; transition: transform 0.3s ease; }
        .main-content { margin-left: 260px; padding: 20px; min-height: 100vh; background: #f1f5f9; }
        .sidebar-link { display: flex; align-items: center; padding: 10px 20px; color: #94a3b8; text-decoration: none; border-radius: 8px; margin: 2px 8px; transition: all 0.2s; }
        .sidebar-link:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .sidebar-link.active { background: rgba(59, 130, 246, 0.2); color: #60a5fa; }
        .sidebar-link i { width: 24px; margin-right: 12px; text-align: center; }
        .sidebar-section { padding: 8px 16px; color: #64748b; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 12px; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .sidebar.open { transform: translateX(0); } .main-content { margin-left: 0; } .mobile-toggle { display: block !important; } }
        .mobile-toggle { display: none; }
        .stat-card { background: white; border-radius: 12px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; transition: all 0.2s; }
        .stat-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .job-card { background: white; border-radius: 12px; border: 1px solid #e2e8f0; padding: 16px; transition: all 0.2s; margin-bottom: 12px; }
        .job-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
        .flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
        .flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
        .flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="container mx-auto px-4">
        <!-- Flash Messages -->
        <?php if ($flash_message): ?>
        <div class="flash-<?php echo $flash_type; ?> px-4 py-3 rounded-lg mb-4">
            <?php echo $flash_message; ?>
        </div>
        <?php endif; ?>
        
        <!-- Page Header -->
        <div class="flex flex-wrap items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-briefcase"></i> Jobs & Work</h1>
                <p class="text-gray-500 text-sm">Manage all KYEDI jobs and work assignments</p>
            </div>
            <div class="flex gap-2 flex-wrap">
                <?php if ($auth->hasPermission('jobs.create')): ?>
                <a href="<?php echo BASE_URL; ?>/jobs/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
                    <i class="fa-solid fa-plus-circle"></i> New Job
                </a>
                <?php endif; ?>
                <?php if ($auth->hasPermission('settings.manage')): ?>
                <a href="<?php echo BASE_URL; ?>/jobs/service_types.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
                    <i class="fa-solid fa-tags"></i> Service Types
                </a>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>/jobs/calendar.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
                    <i class="fa-solid fa-calendar-days"></i> Calendar
                </a>
            </div>
        </div>
        
        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3 mb-6">
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Total</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo array_sum($status_counts); ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Requested</p>
                <p class="text-2xl font-bold text-gray-600"><?php echo $status_counts['requested'] ?? 0; ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Quoted</p>
                <p class="text-2xl font-bold text-blue-600"><?php echo $status_counts['quoted'] ?? 0; ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Approved</p>
                <p class="text-2xl font-bold text-indigo-600"><?php echo $status_counts['approved'] ?? 0; ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">In Progress</p>
                <p class="text-2xl font-bold text-yellow-600"><?php echo $status_counts['in_progress'] ?? 0; ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Completed</p>
                <p class="text-2xl font-bold text-green-600"><?php echo $status_counts['completed'] ?? 0; ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Cancelled</p>
                <p class="text-2xl font-bold text-red-600"><?php echo $status_counts['cancelled'] ?? 0; ?></p>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
            <form method="GET" class="flex flex-wrap gap-3">
                <div class="flex-1 min-w-[200px]">
                    <input type="text" name="search" placeholder="Search job #, customer, description..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All Status</option>
                    <option value="requested" <?php echo $status === 'requested' ? 'selected' : ''; ?>>Requested</option>
                    <option value="quoted" <?php echo $status === 'quoted' ? 'selected' : ''; ?>>Quoted</option>
                    <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="assigned" <?php echo $status === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                    <option value="in_progress" <?php echo $status === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
                <select name="customer" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="0">All Customers</option>
                    <?php while ($c = $customers->fetch_assoc()): ?>
                    <option value="<?php echo $c['id']; ?>" <?php echo $customer === (int)$c['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(contactDisplayName($c)); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
                <select name="service_type" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="0">All Services</option>
                    <?php while ($st = $service_types->fetch_assoc()): ?>
                    <option value="<?php echo $st['id']; ?>" <?php echo $service_type === (int)$st['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($st['service_name']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
                <input type="date" name="date_from" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                       value="<?php echo htmlspecialchars($date_from); ?>" placeholder="From">
                <input type="date" name="date_to" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                       value="<?php echo htmlspecialchars($date_to); ?>" placeholder="To">
                <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
                    <i class="fa-solid fa-filter"></i> Filter
                </button>
                <a href="<?php echo BASE_URL; ?>/jobs/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
                    <i class="fa-solid fa-undo"></i> Reset
                </a>
            </form>
        </div>
        
        <!-- Jobs List -->
        <?php if ($jobs->num_rows === 0): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
            <i class="fa-solid fa-briefcase text-4xl block mb-2 text-gray-300"></i>
            No jobs found matching your criteria.
            <?php if ($auth->hasPermission('jobs.create')): ?>
            <div class="mt-4">
                <a href="<?php echo BASE_URL; ?>/jobs/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
                    <i class="fa-solid fa-plus-circle"></i> Create First Job
                </a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php while ($job = $jobs->fetch_assoc()): ?>
        <div class="job-card">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-3 mb-1">
                        <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job['id']; ?>" 
                           class="font-mono text-sm font-medium text-blue-600 hover:underline">
                            <?php echo htmlspecialchars($job['job_number']); ?>
                        </a>
                        <?php echo getStatusBadge($job['status']); ?>
                        <?php if ($job['service_category']): ?>
                        <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">
                            <?php echo htmlspecialchars($job['service_category']); ?>
                        </span>
                        <?php endif; ?>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($job['description']); ?></h3>
                    <div class="flex flex-wrap gap-4 text-sm text-gray-600 mt-1">
                        <span><i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($job['customer_name'] ?? 'N/A'); ?></span>
                        <span><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($job['customer_phone'] ?? 'N/A'); ?></span>
                        <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($job['location']); ?></span>
                        <span><i class="fa-solid fa-calendar-days"></i> <?php echo formatDate($job['start_date']); ?></span>
                        <?php if ($job['end_date']): ?>
                        <span><i class="fa-solid fa-calendar-check"></i> <?php echo formatDate($job['end_date']); ?></span>
                        <?php endif; ?>
                        <span><i class="fa-solid fa-users"></i> <?php echo $job['member_count']; ?> workers</span>
                        <?php if ($job['team_name']): ?>
                        <span><i class="fa-solid fa-people-group"></i> <?php echo htmlspecialchars($job['team_name']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($job['quotation_amount'] > 0 || $job['revenue_amount'] > 0): ?>
                    <div class="flex flex-wrap gap-4 text-sm font-medium mt-1">
                        <?php if ($job['quotation_amount'] > 0): ?>
                        <span class="text-blue-600">Quotation: UGX <?php echo number_format($job['quotation_amount']); ?></span>
                        <?php endif; ?>
                        <?php if ($job['revenue_amount'] > 0): ?>
                        <span class="text-green-600">Revenue: UGX <?php echo number_format($job['revenue_amount']); ?></span>
                        <?php endif; ?>
                        <?php if ($job['expenses_amount'] > 0): ?>
                        <span class="text-red-600">Expenses: UGX <?php echo number_format($job['expenses_amount']); ?></span>
                        <?php endif; ?>
                        <?php 
                        $profit = ($job['revenue_amount'] ?? 0) - ($job['expenses_amount'] ?? 0);
                        if ($profit != 0): ?>
                        <span class="<?php echo $profit >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                            Profit: UGX <?php echo number_format($profit); ?>
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Quick Actions -->
                <div class="flex flex-wrap gap-1 flex-shrink-0">
                    <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job['id']; ?>" 
                       class="text-blue-600 hover:bg-blue-50 px-3 py-1 rounded-lg text-sm">
                        <i class="fa-regular fa-eye"></i> View
                    </a>
                    <?php if (in_array($job['status'], ['requested', 'quoted', 'approved', 'assigned', 'in_progress']) && $auth->hasPermission('jobs.edit')): ?>
                    <a href="<?php echo BASE_URL; ?>/jobs/edit.php?id=<?php echo $job['id']; ?>" 
                       class="text-green-600 hover:bg-green-50 px-3 py-1 rounded-lg text-sm">
                        <i class="fa-solid fa-pencil"></i> Edit
                    </a>
                    <?php endif; ?>
                    <?php if (in_array($job['status'], ['requested', 'quoted']) && $auth->hasPermission('jobs.approve')): ?>
                    <a href="<?php echo BASE_URL; ?>/jobs/approve.php?id=<?php echo $job['id']; ?>" 
                       class="text-purple-600 hover:bg-purple-50 px-3 py-1 rounded-lg text-sm">
                        <i class="fa-solid fa-check-circle"></i> Approve
                    </a>
                    <?php endif; ?>
                    <?php if ($job['status'] === 'approved' && $auth->hasPermission('jobs.edit')): ?>
                    <a href="<?php echo BASE_URL; ?>/jobs/assign.php?id=<?php echo $job['id']; ?>" 
                       class="text-orange-600 hover:bg-orange-50 px-3 py-1 rounded-lg text-sm">
                        <i class="fa-solid fa-user-plus"></i> Assign
                    </a>
                    <?php endif; ?>
                    <?php if (in_array($job['status'], ['assigned', 'in_progress']) && $auth->hasPermission('jobs.edit')): ?>
                    <a href="<?php echo BASE_URL; ?>/jobs/attendance.php?id=<?php echo $job['id']; ?>" 
                       class="text-teal-600 hover:bg-teal-50 px-3 py-1 rounded-lg text-sm">
                        <i class="fa-solid fa-clipboard-check"></i> Attendance
                    </a>
                    <a href="<?php echo BASE_URL; ?>/jobs/complete.php?id=<?php echo $job['id']; ?>" 
                       class="text-green-600 hover:bg-green-50 px-3 py-1 rounded-lg text-sm">
                        <i class="fa-solid fa-check"></i> Complete
                    </a>
                    <?php endif; ?>
                    <?php if ($auth->hasPermission('jobs.delete')): ?>
                    <a href="#" onclick="confirmDelete(<?php echo $job['id']; ?>)" 
                       class="text-red-600 hover:bg-red-50 px-3 py-1 rounded-lg text-sm">
                        <i class="fa-solid fa-trash-can"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="flex flex-wrap items-center justify-between gap-2 mt-4">
            <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
            <div class="flex gap-1 flex-wrap">
                <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $customer ? '&customer=' . $customer : ''; ?><?php echo $service_type ? '&service_type=' . $service_type : ''; ?><?php echo $date_from ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo $date_to ? '&date_to=' . urlencode($date_to) : ''; ?>" 
                   class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
                <?php endif; ?>
                <?php 
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                for ($i = $start_page; $i <= $end_page; $i++): 
                ?>
                <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $customer ? '&customer=' . $customer : ''; ?><?php echo $service_type ? '&service_type=' . $service_type : ''; ?><?php echo $date_from ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo $date_to ? '&date_to=' . urlencode($date_to) : ''; ?>" 
                   class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
                <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $customer ? '&customer=' . $customer : ''; ?><?php echo $service_type ? '&service_type=' . $service_type : ''; ?><?php echo $date_from ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo $date_to ? '&date_to=' . urlencode($date_to) : ''; ?>" 
                   class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this job? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/jobs/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="job_id" id="deleteJobId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
// Mobile sidebar toggle
document.getElementById('mobileToggle')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('open');
});

// Delete confirmation
function confirmDelete(id) {
    document.getElementById('deleteJobId').value = id;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDelete() {
    document.getElementById('deleteModal').classList.add('hidden');
}

// Close modal on outside click
document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});

// Auto-hide flash messages after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const flashMessages = document.querySelectorAll('[class^="flash-"]');
    flashMessages.forEach(function(msg) {
        setTimeout(function() {
            msg.style.transition = 'opacity 0.5s';
            msg.style.opacity = '0';
            setTimeout(function() {
                msg.remove();
            }, 500);
        }, 5000);
    });
});
</script>

</body>
</html>