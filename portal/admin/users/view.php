<?php
// Fix: Correct filename is page_start.php (with underscore)
require_once __DIR__ . '/../../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();
$user_id = (int)($_GET['id'] ?? 0);

if (!$user_id) {
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// Get user details with roles - REMOVED created_by column
$sql = "SELECT u.*, 
               GROUP_CONCAT(r.role_name SEPARATOR ', ') as roles
        FROM users u
        LEFT JOIN user_roles ur ON u.id = ur.user_id
        LEFT JOIN roles r ON ur.role_id = r.id
        WHERE u.id = ?
        GROUP BY u.id";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// Get user's session info
$session_sql = "SELECT * FROM user_sessions WHERE user_id = ? ORDER BY created_at DESC LIMIT 1";
$session_stmt = $db->prepare($session_sql);
$session_stmt->bind_param("i", $user_id);
$session_stmt->execute();
$session = $session_stmt->get_result()->fetch_assoc();

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

// Helper function for status badge
function getUserStatusBadge($status) {
    switch($status) {
        case 'active':
            return '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">Active</span>';
        case 'inactive':
            return '<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-700">Inactive</span>';
        case 'suspended':
            return '<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-700">Suspended</span>';
        case 'pending':
            return '<span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-700">Pending</span>';
        default:
            return '<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-700">' . ucfirst($status) . '</span>';
    }
}

// Helper function for initials
function getUserInitials($first_name, $last_name) {
    $initials = '';
    if (!empty($first_name)) {
        $initials .= strtoupper(substr($first_name, 0, 1));
    }
    if (!empty($last_name)) {
        $initials .= strtoupper(substr($last_name, 0, 1));
    }
    return $initials ?: 'U';
}

ob_start(); ?>

<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/admin/users.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Users
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- User Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded">#<?php echo $user['id']; ?></span>
                <?php echo getUserStatusBadge($user['status'] ?? 'pending'); ?>
            </div>
            <div class="flex items-center gap-3">
                <div class="w-16 h-16 rounded-full bg-blue-600 text-white flex items-center justify-center text-2xl font-bold">
                    <?php echo getUserInitials($user['first_name'] ?? '', $user['last_name'] ?? ''); ?>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        <?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?>
                    </h1>
                    <p class="text-gray-500">@<?php echo htmlspecialchars($user['username'] ?? ''); ?></p>
                </div>
            </div>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <span><i class="fa-regular fa-envelope"></i> <?php echo htmlspecialchars($user['email'] ?? ''); ?></span>
                <span><i class="fa-regular fa-clock"></i> Joined: <?php echo isset($user['created_at']) ? date('M j, Y g:i A', strtotime($user['created_at'])) : 'N/A'; ?></span>
                <?php if (!empty($user['last_login'])): ?>
                <span><i class="fa-regular fa-clock"></i> Last Login: <?php echo date('M j, Y g:i A', strtotime($user['last_login'])); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            <a href="<?php echo BASE_URL; ?>/admin/users_edit.php?id=<?php echo $user_id; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php if ($user_id != $auth->getUserId()): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/admin/users.php" class="inline" onsubmit="return confirm('Reset password for <?php echo htmlspecialchars($user['username'] ?? ''); ?>?')">
                <?php echo CSRF::getTokenField(); ?>
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                    <i class="fa-solid fa-key"></i> Reset Password
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- User Details -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Personal Information -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-user"></i> Personal Information</h3>
        <div class="info-row"><span class="info-label">User ID</span><span class="info-value">#<?php echo $user['id']; ?></span></div>
        <div class="info-row"><span class="info-label">Username</span><span class="info-value font-mono">@<?php echo htmlspecialchars($user['username'] ?? ''); ?></span></div>
        <div class="info-row"><span class="info-label">Full Name</span><span class="info-value"><?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?></span></div>
        <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?php echo htmlspecialchars($user['email'] ?? ''); ?></span></div>
        <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getUserStatusBadge($user['status'] ?? 'pending'); ?></span></div>
        <div class="info-row"><span class="info-label">Created</span><span class="info-value"><?php echo isset($user['created_at']) ? date('M j, Y g:i A', strtotime($user['created_at'])) : 'N/A'; ?></span></div>
        <?php if (!empty($user['last_login'])): ?>
        <div class="info-row"><span class="info-label">Last Login</span><span class="info-value"><?php echo date('M j, Y g:i A', strtotime($user['last_login'])); ?></span></div>
        <?php endif; ?>
        <?php if (!empty($user['login_attempts']) && $user['login_attempts'] > 0): ?>
        <div class="info-row"><span class="info-label">Login Attempts</span><span class="info-value text-red-600"><?php echo $user['login_attempts']; ?></span></div>
        <?php endif; ?>
        <?php if (!empty($user['is_locked']) && $user['is_locked']): ?>
        <div class="info-row"><span class="info-label">Locked Until</span><span class="info-value text-red-600"><?php echo isset($user['locked_until']) ? date('M j, Y g:i A', strtotime($user['locked_until'])) : 'N/A'; ?></span></div>
        <?php endif; ?>
    </div>

    <!-- Roles & Permissions -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-shield-halved"></i> Roles & Permissions</h3>
        
        <div class="mb-4">
            <h4 class="text-sm font-medium text-gray-600 mb-2">Assigned Roles</h4>
            <?php if (!empty($user['roles'])): ?>
            <div class="flex flex-wrap gap-2">
                <?php 
                $roles = explode(', ', $user['roles']);
                foreach ($roles as $role): 
                ?>
                <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm">
                    <?php echo ucfirst(str_replace('_', ' ', $role)); ?>
                </span>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-sm">No roles assigned.</p>
            <?php endif; ?>
        </div>

        <?php if ($session): ?>
        <div class="mt-4 pt-4 border-t border-gray-200">
            <h4 class="text-sm font-medium text-gray-600 mb-2"><i class="fa-solid fa-globe"></i> Active Session</h4>
            <div class="info-row"><span class="info-label">IP Address</span><span class="info-value"><?php echo htmlspecialchars($session['ip_address'] ?? '-'); ?></span></div>
            <div class="info-row"><span class="info-label">Session Created</span><span class="info-value"><?php echo isset($session['created_at']) ? date('M j, Y g:i A', strtotime($session['created_at'])) : 'N/A'; ?></span></div>
            <?php if (!empty($session['expires_at'])): ?>
            <div class="info-row"><span class="info-label">Expires</span><span class="info-value"><?php echo date('M j, Y g:i A', strtotime($session['expires_at'])); ?></span></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="mt-4 pt-4 border-t border-gray-200">
            <h4 class="text-sm font-medium text-gray-600 mb-2">Quick Actions</h4>
            <div class="flex flex-wrap gap-2">
                <a href="<?php echo BASE_URL; ?>/admin/users_edit.php?id=<?php echo $user_id; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-sm">
                    <i class="fa-solid fa-pencil"></i> Edit User
                </a>
                <?php if ($user_id != $auth->getUserId()): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>/admin/users.php" class="inline" onsubmit="return confirm('Delete <?php echo htmlspecialchars($user['username'] ?? ''); ?>? This action cannot be undone!')">
                    <?php echo CSRF::getTokenField(); ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded-lg text-sm">
                        <i class="fa-solid fa-trash-can"></i> Delete User
                    </button>
                </form>
                <?php endif; ?>
                <form method="POST" action="<?php echo BASE_URL; ?>/admin/users.php" class="inline">
                    <?php echo CSRF::getTokenField(); ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                    <input type="hidden" name="current" value="<?php echo ($user['status'] ?? '') === 'active' ? 1 : 0; ?>">
                    <button type="submit" class="<?php echo ($user['status'] ?? '') === 'active' ? 'bg-yellow-600 hover:bg-yellow-700' : 'bg-green-600 hover:bg-green-700'; ?> text-white px-3 py-1.5 rounded-lg text-sm">
                        <i class="fa-solid <?php echo ($user['status'] ?? '') === 'active' ? 'fa-pause' : 'fa-play'; ?>"></i>
                        <?php echo ($user['status'] ?? '') === 'active' ? 'Suspend' : 'Activate'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Activity Log -->
<div class="mt-6 bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-clock-rotate-left"></i> Recent Activity</h3>
    <?php
    $activity_sql = "SELECT * FROM audit_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 10";
    $activity_stmt = $db->prepare($activity_sql);
    $activity_stmt->bind_param("i", $user_id);
    $activity_stmt->execute();
    $activities = $activity_stmt->get_result();
    ?>
    
    <?php if ($activities->num_rows === 0): ?>
    <p class="text-gray-500 text-sm">No activity recorded for this user.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Date/Time</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Action</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Module</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">IP Address</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($activity = $activities->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo isset($activity['created_at']) ? date('M j, Y g:i A', strtotime($activity['created_at'])) : 'N/A'; ?></td>
                    <td class="px-4 py-2">
                        <span class="px-2 py-1 text-xs rounded-full <?php echo strpos($activity['action'] ?? '', 'deleted') !== false ? 'bg-red-100 text-red-600' : (strpos($activity['action'] ?? '', 'created') !== false ? 'bg-green-100 text-green-600' : 'bg-blue-100 text-blue-600'); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($activity['action'] ?? ''))); ?>
                        </span>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo ucfirst(htmlspecialchars($activity['module'] ?? '')); ?></td>
                    <td class="px-4 py-2 font-mono text-sm text-gray-600"><?php echo htmlspecialchars($activity['ip_address'] ?? '-'); ?></td>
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
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; font-weight: 500; }
.info-value { color: #1f2937; font-size: 0.875rem; }
</style>

<?php
$content = ob_get_clean();
renderPage('User Details', 'View user details for ' . htmlspecialchars($user['username'] ?? ''), $content);
?>