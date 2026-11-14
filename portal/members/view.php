<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$auth = new Auth();
$auth->requirePermission('members.view');

// Get the current user for sidebar/header
$user = $auth->getCurrentUser();

$db = Database::getInstance();
$member_id = (int)($_GET['id'] ?? 0);

if (!$member_id) {
    header('Location: ' . BASE_URL . '/members/index.php');
    exit;
}

// Get member details
$sql = "SELECT m.*, c.category_name,
               CONCAT(m.first_name, ' ', m.last_name) as full_name
        FROM members m
        LEFT JOIN membership_categories c ON m.category_id = c.id
        WHERE m.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();

if (!$member) {
    header('Location: ' . BASE_URL . '/members/index.php');
    exit;
}

// Get member skills
$skills_sql = "SELECT s.skill_name, ms.skill_level, ms.years_experience, ms.verified
               FROM member_skills ms
               JOIN skills s ON ms.skill_id = s.id
               WHERE ms.member_id = ?";
$skills_stmt = $db->prepare($skills_sql);
$skills_stmt->bind_param("i", $member_id);
$skills_stmt->execute();
$skills = $skills_stmt->get_result();

// Get member training: unified capacity building enrolments (joined through the
// member's contact record) plus any legacy training registrations.
$training_sql = "SELECT * FROM (
                    SELECT tp.title as course_name, tp.program_code as session_code,
                           tp.start_date, tp.end_date, pp.status as attendance_status, pp.certificate_issued
                    FROM program_participants pp
                    JOIN training_programs tp ON pp.program_id = tp.id
                    JOIN contacts c ON pp.contact_id = c.id
                    JOIN members m ON m.contact_id = c.id
                    WHERE m.id = ?
                    UNION ALL
                    SELECT tc.course_name, ts.session_code,
                           ts.start_date, ts.end_date, tr.attendance_status, tr.certificate_issued
                    FROM training_registrations tr
                    JOIN training_sessions ts ON tr.session_id = ts.id
                    JOIN training_courses tc ON ts.course_id = tc.id
                    WHERE tr.member_id = ?
                 ) member_training
                 ORDER BY start_date DESC
                 LIMIT 10";
$training_stmt = $db->prepare($training_sql);
$training_stmt->bind_param("ii", $member_id, $member_id);
$training_stmt->execute();
$training = $training_stmt->get_result();

// Get member jobs
$jobs_sql = "SELECT j.job_number, j.description, j.status, j.start_date, j.revenue_amount,
                    c.name as customer_name
             FROM job_members jm
             JOIN jobs j ON jm.job_id = j.id
             LEFT JOIN customers c ON j.customer_id = c.id
             WHERE jm.member_id = ?
             ORDER BY j.start_date DESC LIMIT 10";
$jobs_stmt = $db->prepare($jobs_sql);
$jobs_stmt->bind_param("i", $member_id);
$jobs_stmt->execute();
$jobs = $jobs_stmt->get_result();

// Get member savings
$savings_sql = "SELECT account_number, current_balance, opened_date, status
                FROM savings_accounts
                WHERE member_id = ?";
$savings_stmt = $db->prepare($savings_sql);
$savings_stmt->bind_param("i", $member_id);
$savings_stmt->execute();
$savings = $savings_stmt->get_result();

// Get member loans
$loans_sql = "SELECT l.loan_number, l.amount_disbursed, l.outstanding_balance, l.status,
                     lp.product_name
              FROM loans l
              JOIN loan_applications la ON l.application_id = la.id
              JOIN loan_products lp ON la.loan_product_id = lp.id
              WHERE l.member_id = ?
              ORDER BY l.disbursement_date DESC LIMIT 5";
$loans_stmt = $db->prepare($loans_sql);
$loans_stmt->bind_param("i", $member_id);
$loans_stmt->execute();
$loans = $loans_stmt->get_result();

// Get member documents
$docs_sql = "SELECT d.document_number, d.title, d.file_path, d.uploaded_at, dc.category_name
             FROM documents d
             JOIN document_categories dc ON d.category_id = dc.id
             WHERE d.owner_id = ?
             ORDER BY d.uploaded_at DESC LIMIT 10";
$docs_stmt = $db->prepare($docs_sql);
$docs_stmt->bind_param("i", $member_id);
$docs_stmt->execute();
$docs = $docs_stmt->get_result();

$tab = $_GET['tab'] ?? 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Profile - <?php echo htmlspecialchars($member['full_name']); ?></title>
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
        .profile-avatar { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid white; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .tab-btn { padding: 10px 20px; border-bottom: 3px solid transparent; color: #6b7280; font-weight: 500; transition: all 0.2s; }
        .tab-btn:hover { color: #374151; background: #f9fafb; }
        .tab-btn.active { border-bottom-color: #3b82f6; color: #1e40af; background: #eff6ff; border-radius: 8px 8px 0 0; }
        .stat-box { background: white; padding: 16px; border-radius: 10px; border: 1px solid #e2e8f0; }
        .info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
        .info-label { width: 160px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
        .info-value { color: #1f2937; font-size: 0.875rem; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="container mx-auto px-4">
        <!-- Back button -->
        <div class="mb-4">
            <a href="<?php echo BASE_URL; ?>/members/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Back to Members
            </a>
        </div>
        
        <!-- Profile Header -->
        <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
            <div class="flex flex-col md:flex-row items-start md:items-center gap-6">
                <!-- Avatar -->
                <div class="flex-shrink-0">
                    <?php if ($member['photo']): ?>
                    <img src="<?php echo BASE_URL . '/' . htmlspecialchars($member['photo']); ?>" 
                         class="profile-avatar">
                    <?php else: ?>
                    <div class="profile-avatar bg-blue-600 flex items-center justify-center text-white text-4xl font-bold">
                        <?php echo getInitials($member['first_name'], $member['last_name']); ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Info -->
                <div class="flex-1">
                    <div class="flex flex-wrap items-center gap-3 mb-2">
                        <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($member['full_name']); ?></h1>
                        <?php echo getStatusBadge($member['status']); ?>
                        <span class="text-sm text-gray-500 font-mono">#<?php echo htmlspecialchars($member['member_number']); ?></span>
                    </div>
                    <div class="flex flex-wrap gap-4 text-sm text-gray-600">
                        <span><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($member['phone']); ?></span>
                        <?php if ($member['email']): ?>
                        <span><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($member['email']); ?></span>
                        <?php endif; ?>
                        <?php if ($member['village']): ?>
                        <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($member['village']); ?></span>
                        <?php endif; ?>
                        <span><i class="fa-regular fa-calendar"></i> Joined: <?php echo formatDate($member['date_joined']); ?></span>
                        <?php if ($member['category_name']): ?>
                        <span><i class="fa-solid fa-tag"></i> <?php echo htmlspecialchars($member['category_name']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="flex gap-2 flex-shrink-0">
                    <?php if ($auth->hasPermission('members.edit')): ?>
                    <a href="<?php echo BASE_URL; ?>/members/edit.php?id=<?php echo $member['id']; ?>" 
                       class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                        <i class="fa-solid fa-pencil"></i> Edit
                    </a>
                    <?php endif; ?>
                    <?php if ($auth->hasPermission('members.approve') && $member['status'] === 'pending'): ?>
                    <a href="<?php echo BASE_URL; ?>/members/approve.php?id=<?php echo $member['id']; ?>&action=approve" 
                       class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                        <i class="fa-solid fa-check-circle"></i> Approve
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Stats Row -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="stat-box">
                <p class="text-gray-500 text-sm"><i class="fa-solid fa-lightbulb"></i> Skills</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $skills->num_rows; ?></p>
            </div>
            <div class="stat-box">
                <p class="text-gray-500 text-sm"><i class="fa-solid fa-graduation-cap"></i> Training Completed</p>
                <p class="text-2xl font-bold text-gray-800">
                    <?php 
                    $training_completed = getCount('program_participants', "status = 'completed' AND contact_id = (SELECT contact_id FROM members WHERE id = $member_id)")
                    + getCount('training_registrations', "member_id = $member_id AND attendance_status = 'completed'");
                    echo $training_completed;
                    ?>
                </p>
            </div>
            <div class="stat-box">
                <p class="text-gray-500 text-sm"><i class="fa-solid fa-briefcase"></i> Jobs</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $jobs->num_rows; ?></p>
            </div>
            <div class="stat-box">
                <p class="text-gray-500 text-sm"><i class="fa-solid fa-wallet"></i> Savings Balance</p>
                <p class="text-2xl font-bold text-green-600">
                    <?php 
                    $balance = getSum('savings_accounts', 'current_balance', "member_id = $member_id AND status = 'active'");
                    echo 'UGX ' . number_format($balance);
                    ?>
                </p>
            </div>
        </div>
        
        <!-- Tabs -->
        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="border-b border-gray-200 flex overflow-x-auto">
                <a href="?id=<?php echo $member_id; ?>&tab=profile" class="tab-btn <?php echo $tab === 'profile' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-user"></i> Profile
                </a>
                <a href="?id=<?php echo $member_id; ?>&tab=skills" class="tab-btn <?php echo $tab === 'skills' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-lightbulb"></i> Skills
                </a>
                <a href="?id=<?php echo $member_id; ?>&tab=training" class="tab-btn <?php echo $tab === 'training' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-graduation-cap"></i> Training
                </a>
                <a href="?id=<?php echo $member_id; ?>&tab=jobs" class="tab-btn <?php echo $tab === 'jobs' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-briefcase"></i> Jobs
                </a>
                <a href="?id=<?php echo $member_id; ?>&tab=savings" class="tab-btn <?php echo $tab === 'savings' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-wallet"></i> Savings
                </a>
                <a href="?id=<?php echo $member_id; ?>&tab=loans" class="tab-btn <?php echo $tab === 'loans' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-hand-holding-dollar"></i> Loans
                </a>
                <a href="?id=<?php echo $member_id; ?>&tab=documents" class="tab-btn <?php echo $tab === 'documents' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-file-lines"></i> Documents
                </a>
            </div>
            
            <div class="p-6">
                <!-- Profile Tab -->
                <?php if ($tab === 'profile'): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="font-semibold text-gray-700 mb-3">Personal Information</h3>
                        <div class="info-row"><span class="info-label">First Name</span><span class="info-value"><?php echo htmlspecialchars($member['first_name']); ?></span></div>
                        <div class="info-row"><span class="info-label">Last Name</span><span class="info-value"><?php echo htmlspecialchars($member['last_name']); ?></span></div>
                        <?php if ($member['other_name']): ?>
                        <div class="info-row"><span class="info-label">Other Name</span><span class="info-value"><?php echo htmlspecialchars($member['other_name']); ?></span></div>
                        <?php endif; ?>
                        <?php if ($member['date_of_birth']): ?>
                        <div class="info-row"><span class="info-label">Date of Birth</span><span class="info-value"><?php echo formatDate($member['date_of_birth']); ?></span></div>
                        <?php endif; ?>
                        <?php if ($member['gender']): ?>
                        <div class="info-row"><span class="info-label">Gender</span><span class="info-value"><?php echo ucfirst($member['gender']); ?></span></div>
                        <?php endif; ?>
                        <div class="info-row"><span class="info-label">Phone</span><span class="info-value"><?php echo htmlspecialchars($member['phone']); ?></span></div>
                        <?php if ($member['alternate_phone']): ?>
                        <div class="info-row"><span class="info-label">Alternate Phone</span><span class="info-value"><?php echo htmlspecialchars($member['alternate_phone']); ?></span></div>
                        <?php endif; ?>
                        <?php if ($member['email']): ?>
                        <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?php echo htmlspecialchars($member['email']); ?></span></div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-700 mb-3">Location & Background</h3>
                        <?php if ($member['village']): ?>
                        <div class="info-row"><span class="info-label">Village</span><span class="info-value"><?php echo htmlspecialchars($member['village']); ?></span></div>
                        <?php endif; ?>
                        <?php if ($member['parish']): ?>
                        <div class="info-row"><span class="info-label">Parish</span><span class="info-value"><?php echo htmlspecialchars($member['parish']); ?></span></div>
                        <?php endif; ?>
                        <?php if ($member['sub_county']): ?>
                        <div class="info-row"><span class="info-label">Sub-county</span><span class="info-value"><?php echo htmlspecialchars($member['sub_county']); ?></span></div>
                        <?php endif; ?>
                        <?php if ($member['district']): ?>
                        <div class="info-row"><span class="info-label">District</span><span class="info-value"><?php echo htmlspecialchars($member['district']); ?></span></div>
                        <?php endif; ?>
                        <?php if ($member['education']): ?>
                        <div class="info-row"><span class="info-label">Education</span><span class="info-value"><?php echo htmlspecialchars($member['education']); ?></span></div>
                        <?php endif; ?>
                        <?php if ($member['occupation']): ?>
                        <div class="info-row"><span class="info-label">Occupation</span><span class="info-value"><?php echo htmlspecialchars($member['occupation']); ?></span></div>
                        <?php endif; ?>
                        <?php if ($member['previous_experience']): ?>
                        <div class="info-row"><span class="info-label">Previous Experience</span><span class="info-value"><?php echo nl2br(htmlspecialchars($member['previous_experience'])); ?></span></div>
                        <?php endif; ?>
                        <?php if ($member['business_interests']): ?>
                        <div class="info-row"><span class="info-label">Business Interests</span><span class="info-value"><?php echo nl2br(htmlspecialchars($member['business_interests'])); ?></span></div>
                        <?php endif; ?>
                        <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($member['status']); ?></span></div>
                        <div class="info-row"><span class="info-label">Date Joined</span><span class="info-value"><?php echo formatDate($member['date_joined']); ?></span></div>
                        <?php if ($member['approval_date']): ?>
                        <div class="info-row"><span class="info-label">Approval Date</span><span class="info-value"><?php echo formatDate($member['approval_date']); ?></span></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Skills Tab -->
                <?php if ($tab === 'skills'): ?>
                <div>
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-semibold text-gray-700">Member Skills</h3>
                        <?php if ($auth->hasPermission('members.edit')): ?>
                        <a href="<?php echo BASE_URL; ?>/members/edit.php?id=<?php echo $member_id; ?>#skills" 
                           class="text-blue-600 hover:text-blue-800 text-sm"><i class="fa-solid fa-pencil"></i> Manage Skills</a>
                        <?php endif; ?>
                    </div>
                    <?php if ($skills->num_rows === 0): ?>
                    <p class="text-gray-500">No skills recorded for this member.</p>
                    <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php while ($skill = $skills->fetch_assoc()): ?>
                        <div class="border border-gray-200 rounded-lg p-4 flex justify-between items-center">
                            <div>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($skill['skill_name']); ?></p>
                                <p class="text-sm text-gray-500">
                                    Level: <?php echo ucfirst($skill['skill_level']); ?>
                                    <?php if ($skill['years_experience'] > 0): ?>
                                    • <?php echo $skill['years_experience']; ?> years
                                    <?php endif; ?>
                                </p>
                            </div>
                            <?php if ($skill['verified']): ?>
                            <span class="text-green-600 text-sm flex items-center gap-1">
                                <i class="fa-solid fa-check-circle"></i> Verified
                            </span>
                            <?php endif; ?>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <!-- Training Tab -->
                <?php if ($tab === 'training'): ?>
                <div>
                    <h3 class="font-semibold text-gray-700 mb-4">Training History</h3>
                    <?php if ($training->num_rows === 0): ?>
                    <p class="text-gray-500">No training records found.</p>
                    <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Course</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Session</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Dates</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Certificate</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php while ($t = $training->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4 py-2"><?php echo htmlspecialchars($t['course_name']); ?></td>
                                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($t['session_code']); ?></td>
                                    <td class="px-4 py-2 text-sm text-gray-600">
                                        <?php echo formatDate($t['start_date']); ?> - <?php echo formatDate($t['end_date']); ?>
                                    </td>
                                    <td class="px-4 py-2"><?php echo getStatusBadge($t['attendance_status']); ?></td>
                                    <td class="px-4 py-2 text-sm">
                                        <?php if ($t['certificate_issued']): ?>
                                        <span class="text-green-600"><i class="fa-solid fa-check"></i> Issued</span>
                                        <?php else: ?>
                                        <span class="text-gray-400">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <!-- Jobs Tab -->
                <?php if ($tab === 'jobs'): ?>
                <div>
                    <h3 class="font-semibold text-gray-700 mb-4">Job History</h3>
                    <?php if ($jobs->num_rows === 0): ?>
                    <p class="text-gray-500">No jobs assigned to this member.</p>
                    <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Job</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Customer</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Date</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Revenue</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php while ($job = $jobs->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4 py-2">
                                        <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job['job_number']; ?>" 
                                           class="text-blue-600 hover:underline"><?php echo htmlspecialchars($job['job_number']); ?></a>
                                        <div class="text-xs text-gray-500"><?php echo htmlspecialchars($job['description']); ?></div>
                                    </td>
                                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($job['customer_name'] ?? '-'); ?></td>
                                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($job['start_date']); ?></td>
                                    <td class="px-4 py-2 text-sm text-gray-600">UGX <?php echo number_format($job['revenue_amount'] ?? 0); ?></td>
                                    <td class="px-4 py-2"><?php echo getStatusBadge($job['status']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <!-- Savings Tab -->
                <?php if ($tab === 'savings'): ?>
                <div>
                    <h3 class="font-semibold text-gray-700 mb-4">Savings Accounts</h3>
                    <?php if ($savings->num_rows === 0): ?>
                    <p class="text-gray-500">No savings accounts found.</p>
                    <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php while ($s = $savings->fetch_assoc()): ?>
                        <div class="border border-gray-200 rounded-lg p-4">
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($s['account_number']); ?></p>
                            <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($s['current_balance']); ?></p>
                            <p class="text-sm text-gray-500">Opened: <?php echo formatDate($s['opened_date']); ?></p>
                            <p class="text-sm">Status: <?php echo getStatusBadge($s['status']); ?></p>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <!-- Loans Tab -->
                <?php if ($tab === 'loans'): ?>
                <div>
                    <h3 class="font-semibold text-gray-700 mb-4">Loans</h3>
                    <?php if ($loans->num_rows === 0): ?>
                    <p class="text-gray-500">No loans recorded.</p>
                    <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Product</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Loan Number</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Amount</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Outstanding</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php while ($loan = $loans->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4 py-2"><?php echo htmlspecialchars($loan['product_name']); ?></td>
                                    <td class="px-4 py-2 text-sm font-mono"><?php echo htmlspecialchars($loan['loan_number']); ?></td>
                                    <td class="px-4 py-2 text-sm">UGX <?php echo number_format($loan['amount_disbursed']); ?></td>
                                    <td class="px-4 py-2 text-sm <?php echo $loan['outstanding_balance'] > 0 ? 'text-red-600' : 'text-green-600'; ?>">
                                        UGX <?php echo number_format($loan['outstanding_balance']); ?>
                                    </td>
                                    <td class="px-4 py-2"><?php echo getStatusBadge($loan['status']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <!-- Documents Tab -->
                <?php if ($tab === 'documents'): ?>
                <div>
                    <h3 class="font-semibold text-gray-700 mb-4">Member Documents</h3>
                    <?php if ($docs->num_rows === 0): ?>
                    <p class="text-gray-500">No documents uploaded.</p>
                    <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php while ($doc = $docs->fetch_assoc()): ?>
                        <div class="border border-gray-200 rounded-lg p-4 flex items-center gap-4">
                            <div class="text-2xl text-blue-600">
                                <i class="fa-solid fa-file-lines"></i>
                            </div>
                            <div class="flex-1">
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($doc['title']); ?></p>
                                <p class="text-sm text-gray-500"><?php echo htmlspecialchars($doc['category_name']); ?></p>
                                <p class="text-xs text-gray-400">Uploaded: <?php echo formatDate($doc['uploaded_at']); ?></p>
                            </div>
                            <?php if ($doc['file_path']): ?>
                            <a href="<?php echo BASE_URL . '/' . htmlspecialchars($doc['file_path']); ?>" 
                               target="_blank" class="text-blue-600 hover:text-blue-800">
                                <i class="fa-solid fa-download"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</div>

<script>
document.getElementById('mobileToggle')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('open');
});
</script>

</body>
</html>