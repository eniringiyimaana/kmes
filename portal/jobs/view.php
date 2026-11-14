<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

$auth = new Auth();
$auth->requirePermission('jobs.view');

$db = Database::getInstance();
$job_id = (int)($_GET['id'] ?? 0);

if (!$job_id) {
    header('Location: ' . BASE_URL . '/jobs/index.php');
    exit;
}

// Get job details
$sql = "SELECT j.*, 
               " . contactNameSql('c') . " as customer_name, c.phone as customer_phone, c.email as customer_email, c.address as customer_location,
               st.service_name, st.category as service_category, st.unit,
               t.team_name,
               CONCAT(m.first_name, ' ', m.last_name) as team_leader_name,
               u.username as created_by_name
        FROM jobs j
        LEFT JOIN contacts c ON j.customer_id = c.id
        LEFT JOIN service_types st ON j.service_type_id = st.id
        LEFT JOIN teams t ON j.team_id = t.id
        LEFT JOIN members m ON j.team_leader_id = m.id
        LEFT JOIN users u ON j.created_by = u.id
        WHERE j.id = ?";

$stmt = $db->prepare($sql);
$stmt->bind_param("i", $job_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();

if (!$job) {
    header('Location: ' . BASE_URL . '/jobs/index.php');
    exit;
}

// Get assigned members
$members_sql = "SELECT jm.*, 
                       CONCAT(m.first_name, ' ', m.last_name) as member_name, 
                       m.phone, m.member_number
                FROM job_members jm
                LEFT JOIN members m ON jm.member_id = m.id
                WHERE jm.job_id = ?
                ORDER BY jm.id";
$members_stmt = $db->prepare($members_sql);
$members_stmt->bind_param("i", $job_id);
$members_stmt->execute();
$assigned_members = $members_stmt->get_result();

// Get attendance records
$attendance_sql = "SELECT ja.*, 
                          CONCAT(m.first_name, ' ', m.last_name) as member_name
                   FROM job_attendance ja
                   LEFT JOIN members m ON ja.member_id = m.id
                   WHERE ja.job_id = ?
                   ORDER BY ja.attendance_date DESC";
$attendance_stmt = $db->prepare($attendance_sql);
$attendance_stmt->bind_param("i", $job_id);
$attendance_stmt->execute();
$attendance = $attendance_stmt->get_result();

// Get flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$tab = $_GET['tab'] ?? 'details';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Details - <?php echo htmlspecialchars($job['job_number']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .sidebar { background: #0d2b3e; min-height: 100vh; width: 260px; position: fixed; top: 0; left: 0; overflow-y: auto; z-index: 50; }
        .main-content { margin-left: 260px; padding: 20px; min-height: 100vh; background: #f1f5f9; }
        .sidebar-link { display: flex; align-items: center; padding: 10px 20px; color: #94a3b8; text-decoration: none; border-radius: 8px; margin: 2px 8px; }
        .sidebar-link:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .sidebar-link.active { background: rgba(59, 130, 246, 0.2); color: #60a5fa; }
        .sidebar-link i { width: 24px; margin-right: 12px; text-align: center; }
        .sidebar-section { padding: 8px 16px; color: #64748b; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 12px; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .sidebar.open { transform: translateX(0); } .main-content { margin-left: 0; } .mobile-toggle { display: block !important; } }
        .mobile-toggle { display: none; }
        .info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
        .info-label { width: 160px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
        .info-value { color: #1f2937; font-size: 0.875rem; }
        .tab-btn { padding: 10px 20px; border-bottom: 3px solid transparent; color: #6b7280; font-weight: 500; transition: all 0.2s; }
        .tab-btn:hover { color: #374151; background: #f9fafb; }
        .tab-btn.active { border-bottom-color: #3b82f6; color: #1e40af; background: #eff6ff; border-radius: 8px 8px 0 0; }
        .stat-box { background: white; padding: 16px; border-radius: 10px; border: 1px solid #e2e8f0; }
        .workflow-step { display: flex; align-items: center; gap: 12px; padding: 10px; border-radius: 8px; margin-bottom: 4px; }
        .workflow-step.completed { background: #f0fdf4; color: #166534; }
        .workflow-step.active { background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; }
        .workflow-step.pending { background: #f3f4f6; color: #6b7280; }
        .workflow-step .step-icon { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .workflow-step.completed .step-icon { background: #34d399; color: white; }
        .workflow-step.active .step-icon { background: #f59e0b; color: white; }
        .workflow-step.pending .step-icon { background: #d1d5db; color: white; }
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
        
        <!-- Back button -->
        <div class="mb-4">
            <a href="<?php echo BASE_URL; ?>/jobs/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Back to Jobs
            </a>
        </div>
        
        <!-- Job Header -->
        <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-3 mb-2">
                        <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($job['job_number']); ?></h1>
                        <?php echo getStatusBadge($job['status']); ?>
                        <span class="text-sm text-gray-500">Created: <?php echo formatDate($job['created_at'], 'M j, Y g:i A'); ?></span>
                    </div>
                    <p class="text-gray-600"><?php echo htmlspecialchars($job['description']); ?></p>
                    <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-600">
                        <span><i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($job['customer_name'] ?? 'N/A'); ?></span>
                        <span><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($job['customer_phone'] ?? 'N/A'); ?></span>
                        <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($job['location']); ?></span>
                        <span><i class="fa-solid fa-tag"></i> <?php echo htmlspecialchars($job['service_name'] ?? 'N/A'); ?></span>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex flex-wrap gap-2">
                    <?php if (in_array($job['status'], ['requested', 'quoted']) && $auth->hasPermission('jobs.approve')): ?>
                    <a href="<?php echo BASE_URL; ?>/jobs/approve.php?id=<?php echo $job['id']; ?>" 
                       class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fa-solid fa-check-circle"></i> Approve
                    </a>
                    <?php endif; ?>
                    <?php if ($job['status'] === 'approved' && $auth->hasPermission('jobs.edit')): ?>
                    <a href="<?php echo BASE_URL; ?>/jobs/assign.php?id=<?php echo $job['id']; ?>" 
                       class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fa-solid fa-user-plus"></i> Assign Team
                    </a>
                    <?php endif; ?>
                    <?php if (in_array($job['status'], ['assigned', 'in_progress']) && $auth->hasPermission('jobs.edit')): ?>
                    <a href="<?php echo BASE_URL; ?>/jobs/attendance.php?id=<?php echo $job['id']; ?>" 
                       class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fa-solid fa-clipboard-check"></i> Attendance
                    </a>
                    <a href="<?php echo BASE_URL; ?>/jobs/complete.php?id=<?php echo $job['id']; ?>" 
                       class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fa-solid fa-check"></i> Complete
                    </a>
                    <?php endif; ?>
                    <?php if (in_array($job['status'], ['requested', 'quoted', 'approved', 'assigned', 'in_progress']) && $auth->hasPermission('jobs.edit')): ?>
                    <a href="<?php echo BASE_URL; ?>/jobs/edit.php?id=<?php echo $job['id']; ?>" 
                       class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fa-solid fa-pencil"></i> Edit
                    </a>
                    <?php endif; ?>
                    <?php if ($auth->hasPermission('jobs.delete')): ?>
                    <a href="#" onclick="confirmDelete(<?php echo $job['id']; ?>)" 
                       class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fa-solid fa-trash-can"></i> Delete
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mt-6">
                <div class="stat-box">
                    <p class="text-gray-500 text-sm">Workers</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo $assigned_members->num_rows; ?></p>
                </div>
                <div class="stat-box">
                    <p class="text-gray-500 text-sm">Revenue</p>
                    <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($job['revenue_amount'] ?? 0); ?></p>
                </div>
                <div class="stat-box">
                    <p class="text-gray-500 text-sm">Expenses</p>
                    <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($job['expenses_amount'] ?? 0); ?></p>
                </div>
                <div class="stat-box">
                    <p class="text-gray-500 text-sm">Quotation</p>
                    <p class="text-2xl font-bold text-blue-600">UGX <?php echo number_format($job['quotation_amount'] ?? 0); ?></p>
                </div>
                <div class="stat-box">
                    <p class="text-gray-500 text-sm">Member Payments</p>
                    <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($job['member_payment_total'] ?? 0); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Tabs -->
        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="border-b border-gray-200 flex overflow-x-auto">
                <a href="?id=<?php echo $job['id']; ?>&tab=details" class="tab-btn <?php echo $tab === 'details' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-info-circle"></i> Details
                </a>
                <a href="?id=<?php echo $job['id']; ?>&tab=workflow" class="tab-btn <?php echo $tab === 'workflow' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-route"></i> Workflow
                </a>
                <a href="?id=<?php echo $job['id']; ?>&tab=members" class="tab-btn <?php echo $tab === 'members' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-users"></i> Team (<?php echo $assigned_members->num_rows; ?>)
                </a>
                <a href="?id=<?php echo $job['id']; ?>&tab=attendance" class="tab-btn <?php echo $tab === 'attendance' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-clipboard-check"></i> Attendance (<?php echo $attendance->num_rows; ?>)
                </a>
                <a href="?id=<?php echo $job['id']; ?>&tab=finance" class="tab-btn <?php echo $tab === 'finance' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-dollar-sign"></i> Finance
                </a>
            </div>
            
            <div class="p-6">
                <!-- Details Tab -->
                <?php if ($tab === 'details'): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="font-semibold text-gray-700 mb-3">Job Information</h3>
                        <div class="info-row"><span class="info-label">Job Number</span><span class="info-value font-mono"><?php echo htmlspecialchars($job['job_number']); ?></span></div>
                        <div class="info-row"><span class="info-label">Description</span><span class="info-value"><?php echo htmlspecialchars($job['description']); ?></span></div>
                        <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($job['status']); ?></span></div>
                        <div class="info-row"><span class="info-label">Location</span><span class="info-value"><?php echo htmlspecialchars($job['location']); ?></span></div>
                        <div class="info-row"><span class="info-label">Start Date</span><span class="info-value"><?php echo formatDate($job['start_date']); ?></span></div>
                        <?php if ($job['end_date']): ?>
                        <div class="info-row"><span class="info-label">End Date</span><span class="info-value"><?php echo formatDate($job['end_date']); ?></span></div>
                        <?php endif; ?>
                        <?php if ($job['completed_at']): ?>
                        <div class="info-row"><span class="info-label">Completed</span><span class="info-value"><?php echo formatDate($job['completed_at'], 'M j, Y g:i A'); ?></span></div>
                        <?php endif; ?>
                        <div class="info-row"><span class="info-label">Estimated Workers</span><span class="info-value"><?php echo $job['estimated_workers']; ?></span></div>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-700 mb-3">Customer Information</h3>
                        <div class="info-row"><span class="info-label">Name</span><span class="info-value"><?php echo htmlspecialchars($job['customer_name'] ?? 'N/A'); ?></span></div>
                        <div class="info-row"><span class="info-label">Phone</span><span class="info-value"><?php echo htmlspecialchars($job['customer_phone'] ?? 'N/A'); ?></span></div>
                        <?php if ($job['customer_email']): ?>
                        <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?php echo htmlspecialchars($job['customer_email']); ?></span></div>
                        <?php endif; ?>
                        <?php if ($job['customer_location']): ?>
                        <div class="info-row"><span class="info-label">Location</span><span class="info-value"><?php echo htmlspecialchars($job['customer_location']); ?></span></div>
                        <?php endif; ?>
                        
                        <h3 class="font-semibold text-gray-700 mt-4 mb-3">Service Information</h3>
                        <div class="info-row"><span class="info-label">Service Type</span><span class="info-value"><?php echo htmlspecialchars($job['service_name'] ?? 'N/A'); ?></span></div>
                        <div class="info-row"><span class="info-label">Category</span><span class="info-value"><?php echo htmlspecialchars($job['service_category'] ?? 'N/A'); ?></span></div>
                        <div class="info-row"><span class="info-label">Unit</span><span class="info-value"><?php echo htmlspecialchars($job['unit'] ?? 'N/A'); ?></span></div>
                        
                        <h3 class="font-semibold text-gray-700 mt-4 mb-3">Team</h3>
                        <div class="info-row"><span class="info-label">Team</span><span class="info-value"><?php echo htmlspecialchars($job['team_name'] ?? 'Not assigned'); ?></span></div>
                        <div class="info-row"><span class="info-label">Team Leader</span><span class="info-value"><?php echo htmlspecialchars($job['team_leader_name'] ?? 'Not assigned'); ?></span></div>
                    </div>
                </div>
                
                <?php if ($job['completion_notes']): ?>
                <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                    <h4 class="font-semibold text-gray-700 mb-1">Completion Notes</h4>
                    <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($job['completion_notes'])); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($job['customer_feedback']): ?>
                <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                    <h4 class="font-semibold text-gray-700 mb-1">Customer Feedback</h4>
                    <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($job['customer_feedback'])); ?></p>
                    <?php if ($job['rating']): ?>
                    <p class="text-sm text-yellow-600 mt-1">Rating: <?php echo str_repeat('⭐', $job['rating']); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                
                <!-- Workflow Tab -->
                <?php if ($tab === 'workflow'): ?>
                <div>
                    <h3 class="font-semibold text-gray-700 mb-4">Job Workflow</h3>
                    <div class="max-w-2xl">
                        <?php
                        $steps = [
                            ['key' => 'requested', 'label' => 'Requested', 'icon' => '📋'],
                            ['key' => 'quoted', 'label' => 'Quoted', 'icon' => '💰'],
                            ['key' => 'approved', 'label' => 'Approved', 'icon' => '✅'],
                            ['key' => 'assigned', 'label' => 'Assigned', 'icon' => '👥'],
                            ['key' => 'in_progress', 'label' => 'In Progress', 'icon' => '🔨'],
                            ['key' => 'completed', 'label' => 'Completed', 'icon' => '🎉']
                        ];
                        
                        $current_status = $job['status'];
                        $status_order = ['requested', 'quoted', 'approved', 'assigned', 'in_progress', 'completed'];
                        $current_index = array_search($current_status, $status_order);
                        
                        foreach ($steps as $index => $step):
                            $step_index = array_search($step['key'], $status_order);
                            $is_completed = $step_index <= $current_index;
                            $is_active = $step['key'] === $current_status;
                            $class = $is_completed ? 'completed' : 'pending';
                            if ($is_active) $class = 'active';
                        ?>
                        <div class="workflow-step <?php echo $class; ?>">
                            <div class="step-icon"><?php echo $step['icon']; ?></div>
                            <div class="flex-1">
                                <p class="font-medium"><?php echo $step['label']; ?></p>
                                <?php if ($is_completed && $step['key'] !== $current_status): ?>
                                <p class="text-xs opacity-75">Completed</p>
                                <?php endif; ?>
                                <?php if ($is_active): ?>
                                <p class="text-xs opacity-75">Current Status</p>
                                <?php endif; ?>
                            </div>
                            <?php if ($is_completed): ?>
                            <span class="text-green-600"><i class="fa-solid fa-check"></i></span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Members Tab -->
                <?php if ($tab === 'members'): ?>
                <div>
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-semibold text-gray-700">Assigned Team Members</h3>
                        <?php if ($job['status'] !== 'completed' && $auth->hasPermission('jobs.edit')): ?>
                        <a href="<?php echo BASE_URL; ?>/jobs/assign.php?id=<?php echo $job['id']; ?>" 
                           class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                            <i class="fa-solid fa-user-plus"></i> Manage Team
                        </a>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($assigned_members->num_rows === 0): ?>
                    <p class="text-gray-500">No members assigned to this job yet.</p>
                    <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Role</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Payment</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php while ($member = $assigned_members->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4 py-2">
                                        <div class="flex items-center gap-2">
                                            <span class="font-medium text-gray-800"><?php echo htmlspecialchars($member['member_name'] ?? 'Unknown'); ?></span>
                                            <span class="text-xs text-gray-400">#<?php echo htmlspecialchars($member['member_number'] ?? ''); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($member['role'] ?? 'Worker'); ?></td>
                                    <td class="px-4 py-2 text-sm">UGX <?php echo number_format($member['payment_amount'] ?? 0); ?></td>
                                    <td class="px-4 py-2"><?php echo getStatusBadge($member['payment_status'] ?? 'pending'); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <!-- Attendance Tab -->
                <?php if ($tab === 'attendance'): ?>
                <div>
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-semibold text-gray-700">Attendance Records</h3>
                        <?php if ($job['status'] !== 'completed' && $auth->hasPermission('jobs.edit')): ?>
                        <a href="<?php echo BASE_URL; ?>/jobs/attendance.php?id=<?php echo $job['id']; ?>" 
                           class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                            <i class="fa-solid fa-plus-circle"></i> Record Attendance
                        </a>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($attendance->num_rows === 0): ?>
                    <p class="text-gray-500">No attendance records found.</p>
                    <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Date</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Start Time</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">End Time</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php while ($a = $attendance->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4 py-2 font-medium text-gray-800"><?php echo htmlspecialchars($a['member_name'] ?? 'Unknown'); ?></td>
                                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($a['attendance_date']); ?></td>
                                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($a['start_time'] ?? '-'); ?></td>
                                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($a['end_time'] ?? '-'); ?></td>
                                    <td class="px-4 py-2"><?php echo getStatusBadge($a['work_status']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <!-- Finance Tab -->
                <?php if ($tab === 'finance'): ?>
                <div>
                    <h3 class="font-semibold text-gray-700 mb-4">Financial Summary</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4 class="font-medium text-gray-700 mb-3">Revenue & Costs</h4>
                                <div class="space-y-2">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Quotation Amount</span>
                                        <span class="font-medium">UGX <?php echo number_format($job['quotation_amount'] ?? 0); ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Actual Revenue</span>
                                        <span class="font-medium text-green-600">UGX <?php echo number_format($job['revenue_amount'] ?? 0); ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Total Expenses</span>
                                        <span class="font-medium text-red-600">UGX <?php echo number_format($job['expenses_amount'] ?? 0); ?></span>
                                    </div>
                                    <div class="flex justify-between border-t pt-2">
                                        <span class="font-semibold">Net Surplus</span>
                                        <span class="font-bold <?php echo (($job['revenue_amount'] ?? 0) - ($job['expenses_amount'] ?? 0)) >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                                            UGX <?php echo number_format(($job['revenue_amount'] ?? 0) - ($job['expenses_amount'] ?? 0)); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4 class="font-medium text-gray-700 mb-3">Member Payments</h4>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Total Member Payments</span>
                                    <span class="font-medium">UGX <?php echo number_format($job['member_payment_total'] ?? 0); ?></span>
                                </div>
                                <?php if ($job['member_payment_total'] > 0): ?>
                                <div class="mt-3">
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <?php 
                                        $paid = 0;
                                        $total = $job['member_payment_total'];
                                        $paid_sql = "SELECT SUM(payment_amount) as paid FROM job_members WHERE job_id = ? AND payment_status = 'paid'";
                                        $paid_stmt = $db->prepare($paid_sql);
                                        $paid_stmt->bind_param("i", $job_id);
                                        $paid_stmt->execute();
                                        $paid_result = $paid_stmt->get_result();
                                        $paid_row = $paid_result->fetch_assoc();
                                        $paid = $paid_row['paid'] ?? 0;
                                        $percentage = $total > 0 ? ($paid / $total) * 100 : 0;
                                        ?>
                                        <div class="bg-green-600 h-2 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1"><?php echo number_format($percentage, 0); ?>% paid (UGX <?php echo number_format($paid); ?> of UGX <?php echo number_format($total); ?>)</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($auth->hasPermission('finance.create')): ?>
                    <div class="mt-4 flex gap-2">
                        <a href="<?php echo BASE_URL; ?>/finance/add.php?job_id=<?php echo $job['id']; ?>&type=revenue" 
                           class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm">
                            <i class="fa-solid fa-plus-circle"></i> Add Revenue
                        </a>
                        <a href="<?php echo BASE_URL; ?>/finance/add.php?job_id=<?php echo $job['id']; ?>&type=expense" 
                           class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm">
                            <i class="fa-solid fa-plus-circle"></i> Add Expense
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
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