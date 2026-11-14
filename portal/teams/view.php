<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('teams.view');

$db = Database::getInstance();
$team_id = (int)($_GET['id'] ?? 0);

if (!$team_id) {
    header('Location: ' . BASE_URL . '/teams/index.php');
    exit;
}

// Get team details
$sql = "SELECT t.*, 
               CONCAT(m.first_name, ' ', m.last_name) as leader_name,
               m.member_number as leader_number
        FROM teams t
        LEFT JOIN members m ON t.team_leader_id = m.id
        WHERE t.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $team_id);
$stmt->execute();
$team = $stmt->get_result()->fetch_assoc();

if (!$team) {
    header('Location: ' . BASE_URL . '/teams/index.php');
    exit;
}

// Get team members
$members_sql = "SELECT tm.*, 
                       CONCAT(m.first_name, ' ', m.last_name) as member_name,
                       m.member_number, m.phone, m.photo
                FROM team_members tm
                LEFT JOIN members m ON tm.member_id = m.id
                WHERE tm.team_id = ? AND tm.is_active = 1
                ORDER BY tm.join_date DESC";
$members_stmt = $db->prepare($members_sql);
$members_stmt->bind_param("i", $team_id);
$members_stmt->execute();
$team_members = $members_stmt->get_result();

// Get job count for this team
$job_count = getCount('jobs', "team_id = $team_id");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$tab = $_GET['tab'] ?? 'details';

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/teams/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Teams
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> px-4 py-3 rounded-lg mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Team Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($team['team_name']); ?></h1>
                <?php echo getStatusBadge($team['status']); ?>
                <span class="text-sm bg-gray-100 px-2 py-1 rounded"><?php echo ucfirst($team['team_type']); ?></span>
            </div>
            <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($team['description'] ?? ''); ?></p>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <span><i class="fa-solid fa-user"></i> Leader: <?php echo htmlspecialchars($team['leader_name'] ?? 'Not assigned'); ?></span>
                <span><i class="fa-solid fa-users"></i> <?php echo $team_members->num_rows; ?> members</span>
                <span><i class="fa-solid fa-briefcase"></i> <?php echo $job_count; ?> jobs</span>
            </div>
        </div>
        <div class="flex gap-2">
            <?php if ($auth->hasPermission('teams.edit')): ?>
            <a href="<?php echo BASE_URL; ?>/teams/edit.php?id=<?php echo $team['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <?php if ($auth->hasPermission('teams.edit')): ?>
            <a href="<?php echo BASE_URL; ?>/teams/members.php?team_id=<?php echo $team['id']; ?>" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-user-plus"></i> Manage Members
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Members</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo $team_members->num_rows; ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Jobs Assigned</p>
        <p class="text-2xl font-bold text-green-600"><?php echo $job_count; ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Status</p>
        <p class="text-2xl font-bold <?php echo $team['status'] === 'active' ? 'text-green-600' : 'text-red-600'; ?>">
            <?php echo ucfirst($team['status']); ?>
        </p>
    </div>
</div>

<!-- Tabs -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="border-b border-gray-200 flex overflow-x-auto">
        <a href="?id=<?php echo $team['id']; ?>&tab=details" class="tab-btn <?php echo $tab === 'details' ? 'active' : ''; ?>">
            <i class="fa-solid fa-info-circle"></i> Details
        </a>
        <a href="?id=<?php echo $team['id']; ?>&tab=members" class="tab-btn <?php echo $tab === 'members' ? 'active' : ''; ?>">
            <i class="fa-solid fa-users"></i> Members (<?php echo $team_members->num_rows; ?>)
        </a>
        <a href="?id=<?php echo $team['id']; ?>&tab=jobs" class="tab-btn <?php echo $tab === 'jobs' ? 'active' : ''; ?>">
            <i class="fa-solid fa-briefcase"></i> Jobs (<?php echo $job_count; ?>)
        </a>
    </div>
    
    <div class="p-6">
        <!-- Details Tab -->
        <?php if ($tab === 'details'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Team Information</h3>
                <div class="info-row"><span class="info-label">Team Name</span><span class="info-value"><?php echo htmlspecialchars($team['team_name']); ?></span></div>
                <div class="info-row"><span class="info-label">Team Type</span><span class="info-value"><?php echo ucfirst(htmlspecialchars($team['team_type'])); ?></span></div>
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($team['status']); ?></span></div>
                <div class="info-row"><span class="info-label">Description</span><span class="info-value"><?php echo htmlspecialchars($team['description'] ?? '-'); ?></span></div>
                <div class="info-row"><span class="info-label">Team Leader</span><span class="info-value"><?php echo htmlspecialchars($team['leader_name'] ?? 'Not assigned'); ?></span></div>
            </div>
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Statistics</h3>
                <div class="info-row"><span class="info-label">Total Members</span><span class="info-value"><?php echo $team_members->num_rows; ?></span></div>
                <div class="info-row"><span class="info-label">Active Members</span><span class="info-value"><?php echo $team_members->num_rows; ?></span></div>
                <div class="info-row"><span class="info-label">Jobs Assigned</span><span class="info-value"><?php echo $job_count; ?></span></div>
                <div class="info-row"><span class="info-label">Created</span><span class="info-value"><?php echo formatDate($team['created_at'], 'M j, Y g:i A'); ?></span></div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Members Tab -->
        <?php if ($tab === 'members'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Team Members</h3>
                <?php if ($auth->hasPermission('teams.edit')): ?>
                <a href="<?php echo BASE_URL; ?>/teams/members.php?team_id=<?php echo $team['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-user-plus"></i> Manage Members
                </a>
                <?php endif; ?>
            </div>
            
            <?php if ($team_members->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-4">No members in this team yet.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member #</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Role</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Joined</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($member = $team_members->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-800"><?php echo htmlspecialchars($member['member_name']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600">#<?php echo htmlspecialchars($member['member_number']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo ucfirst(htmlspecialchars($member['role'] ?? 'Member')); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($member['join_date']); ?></td>
                            <td class="px-4 py-2"><?php echo $member['is_active'] ? getStatusBadge('active') : getStatusBadge('inactive'); ?></td>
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
            <h3 class="font-semibold text-gray-700 mb-4">Jobs Assigned to This Team</h3>
            <?php
            $jobs_sql = "SELECT j.*, c.name as customer_name 
                         FROM jobs j
                         LEFT JOIN customers c ON j.customer_id = c.id
                         WHERE j.team_id = ?
                         ORDER BY j.created_at DESC
                         LIMIT 20";
            $jobs_stmt = $db->prepare($jobs_sql);
            $jobs_stmt->bind_param("i", $team_id);
            $jobs_stmt->execute();
            $jobs = $jobs_stmt->get_result();
            ?>
            
            <?php if ($jobs->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-4">No jobs assigned to this team yet.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Job Number</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Customer</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Description</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($job = $jobs->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2 font-mono text-sm text-blue-600">
                                <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job['id']; ?>" class="hover:underline">
                                    <?php echo htmlspecialchars($job['job_number']); ?>
                                </a>
                            </td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($job['customer_name'] ?? 'N/A'); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars(truncateText($job['description'], 40)); ?></td>
                            <td class="px-4 py-2"><?php echo getStatusBadge($job['status']); ?></td>
                            <td class="px-4 py-2">
                                <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                    <i class="fa-regular fa-eye"></i> View
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
.tab-btn { padding: 10px 20px; border-bottom: 3px solid transparent; color: #6b7280; font-weight: 500; transition: all 0.2s; }
.tab-btn:hover { color: #374151; background: #f9fafb; }
.tab-btn.active { border-bottom-color: #3b82f6; color: #1e40af; background: #eff6ff; border-radius: 8px 8px 0 0; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Team Details', 'View team details', $content);
?>