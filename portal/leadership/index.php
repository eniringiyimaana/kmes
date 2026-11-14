<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('leadership.view');

$db = Database::getInstance();

// ============================================================
// PERMISSION CHECK
// ============================================================
if (!$auth->hasPermission('leadership.view')) {
    $perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'leadership.view'");
    if ($perm_check->num_rows === 0) {
        $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('leadership.view', 'View Leadership', 'leadership')");
        $perm_id = $db->lastInsertId();
        $db->query("INSERT INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id) ON DUPLICATE KEY UPDATE role_id = 1");
        $auth = new Auth();
        $auth->requireLogin();
        $user = $auth->getCurrentUser();
        
        if (!$auth->hasPermission('leadership.view')) {
            ob_start(); ?>
            <div class="bg-yellow-50 border border-yellow-200 p-6 rounded-lg text-center">
                <div class="text-4xl text-yellow-600 mb-3">⚠️</div>
                <h2 class="text-lg font-semibold text-yellow-800">Permission Issue</h2>
                <p class="text-yellow-700 mt-2">The leadership.view permission was not found. Please contact your administrator.</p>
                <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                    <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
                </a>
            </div>
            <?php
            $content = ob_get_clean();
            renderPage('Leadership', 'Manage organization leadership and governance.', $content);
            exit;
        }
    } else {
        ob_start(); ?>
        <div class="bg-red-50 border border-red-200 p-6 rounded-lg text-center">
            <div class="text-4xl text-red-500 mb-3">🔒</div>
            <h2 class="text-lg font-semibold text-red-800">Access Denied</h2>
            <p class="text-red-700 mt-2">You don't have permission to view leadership. Please contact your administrator.</p>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
            </a>
        </div>
        <?php
        $content = ob_get_clean();
        renderPage('Leadership', 'Manage organization leadership and governance.', $content);
        exit;
    }
}

// ============================================================
// MAIN LEADERSHIP DASHBOARD
// ============================================================

// Get stats
$total_positions = getCount('leadership_positions', "is_active = 1");
$active_assignments = getCount('leadership_assignments', "status = 'active'");
$total_committees = getCount('committees', "is_active = 1");
$total_committee_members = getCount('committee_members', "is_active = 1");

// Get executive positions with current holders
$executive_sql = "SELECT lp.*, 
                         CONCAT(m.first_name, ' ', m.last_name) as member_name,
                         m.member_number,
                         la.id as assignment_id,
                         la.start_date as assignment_start,
                         la.end_date as assignment_end
                  FROM leadership_positions lp
                  LEFT JOIN leadership_assignments la ON lp.id = la.position_id AND la.status = 'active'
                  LEFT JOIN members m ON la.member_id = m.id
                  WHERE lp.position_level = 'executive' AND lp.is_active = 1
                  ORDER BY lp.sort_order ASC, lp.position_name ASC";
$executive_positions = $db->query($executive_sql);

// Get committees
$committees_sql = "SELECT c.*,
                          CONCAT(m.first_name, ' ', m.last_name) as chairperson_name,
                          (SELECT COUNT(*) FROM committee_members WHERE committee_id = c.id AND is_active = 1) as member_count
                   FROM committees c
                   LEFT JOIN members m ON c.chairperson_id = m.id
                   WHERE c.is_active = 1
                   ORDER BY c.committee_name ASC";
$committees = $db->query($committees_sql);

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('leadership.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('leadership.edit') || $auth->hasPermission('members.edit');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-star"></i> Leadership</h1>
        <p class="text-gray-500 text-sm">Manage organization leadership and governance.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/leadership/positions.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-list"></i> Positions
        </a>
        <a href="<?php echo BASE_URL; ?>/leadership/committees.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-people-group"></i> Committees
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Positions</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_positions); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Active Holders</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($active_assignments); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Committees</p>
        <p class="text-2xl font-bold text-purple-600"><?php echo number_format($total_committees); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Committee Members</p>
        <p class="text-2xl font-bold text-orange-600"><?php echo number_format($total_committee_members); ?></p>
    </div>
</div>

<!-- Executive Leadership -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-crown"></i> Executive Leadership</h2>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php while ($pos = $executive_positions->fetch_assoc()): ?>
        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-gray-800"><?php echo htmlspecialchars($pos['position_name']); ?></h3>
                <?php if ($pos['is_elected']): ?>
                <span class="text-xs bg-yellow-100 text-yellow-600 px-2 py-0.5 rounded">Elected</span>
                <?php endif; ?>
            </div>
            <?php if ($pos['member_name']): ?>
            <div class="flex items-center gap-2 mt-2">
                <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold">
                    <?php echo getInitials($pos['member_name'], ''); ?>
                </div>
                <div>
                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($pos['member_name']); ?></p>
                    <p class="text-xs text-gray-500">#<?php echo htmlspecialchars($pos['member_number']); ?></p>
                </div>
            </div>
            <p class="text-xs text-gray-400 mt-1">Since: <?php echo formatDate($pos['assignment_start']); ?></p>
            <?php else: ?>
            <p class="text-sm text-gray-500 mt-2">Vacant position</p>
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/leadership/members.php?position_id=<?php echo $pos['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm mt-2 inline-block">
                <i class="fa-solid fa-user-plus"></i> Assign Member
            </a>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Committees -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="flex flex-wrap items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-800"><i class="fa-solid fa-people-group"></i> Committees</h2>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/leadership/committee_add.php" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
            <i class="fa-solid fa-plus-circle"></i> Create Committee
        </a>
        <?php endif; ?>
    </div>
    
    <?php if ($committees->num_rows === 0): ?>
    <p class="text-gray-500 text-center py-4">No committees found.</p>
    <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php while ($committee = $committees->fetch_assoc()): ?>
        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="font-semibold text-gray-800"><?php echo htmlspecialchars($committee['committee_name']); ?></h3>
                    <span class="text-xs bg-blue-100 text-blue-600 px-2 py-0.5 rounded">
                        <?php echo ucfirst(str_replace('_', ' ', $committee['committee_type'])); ?>
                    </span>
                </div>
                <span class="text-xs text-gray-400"><?php echo $committee['member_count']; ?> members</span>
            </div>
            <?php if ($committee['chairperson_name']): ?>
            <p class="text-sm text-gray-600 mt-2">
                <i class="fa-solid fa-user"></i> Chair: <?php echo htmlspecialchars($committee['chairperson_name']); ?>
            </p>
            <?php endif; ?>
            <p class="text-xs text-gray-400 mt-1">Meetings: <?php echo ucfirst($committee['meeting_frequency']); ?></p>
            <?php if ($can_edit): ?>
            <div class="flex gap-2 mt-3 pt-3 border-t border-gray-100">
                <a href="<?php echo BASE_URL; ?>/leadership/committee_view.php?id=<?php echo $committee['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                    <i class="fa-regular fa-eye"></i> View
                </a>
                <a href="<?php echo BASE_URL; ?>/leadership/committee_edit.php?id=<?php echo $committee['id']; ?>" class="text-green-600 hover:text-green-800 text-sm">
                    <i class="fa-solid fa-pencil"></i> Edit
                </a>
                <a href="<?php echo BASE_URL; ?>/leadership/committee_members.php?committee_id=<?php echo $committee['id']; ?>" class="text-purple-600 hover:text-purple-800 text-sm">
                    <i class="fa-solid fa-users"></i> Members
                </a>
            </div>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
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
renderPage('Leadership', 'Manage organization leadership and governance.', $content);
?>