<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();
$role_id = (int)($_GET['id'] ?? 0);

if (!$role_id) {
    header('Location: ' . BASE_URL . '/admin/roles.php');
    exit;
}

// Get role details with user count
$sql = "SELECT r.*, 
               (SELECT COUNT(*) FROM user_roles WHERE role_id = r.id) as user_count,
               (SELECT GROUP_CONCAT(DISTINCT p.permission_key SEPARATOR ', ') 
                FROM role_permissions rp 
                JOIN permissions p ON rp.permission_id = p.id 
                WHERE rp.role_id = r.id) as permission_keys,
               (SELECT COUNT(*) FROM role_permissions WHERE role_id = r.id) as permission_count
        FROM roles r
        WHERE r.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $role_id);
$stmt->execute();
$role = $stmt->get_result()->fetch_assoc();

if (!$role) {
    header('Location: ' . BASE_URL . '/admin/roles.php');
    exit;
}

// Get users with this role
$users_sql = "SELECT u.id, u.username, u.email, 
                     CONCAT(u.first_name, ' ', u.last_name) as full_name,
                     u.status, u.last_login
              FROM users u
              JOIN user_roles ur ON u.id = ur.user_id
              WHERE ur.role_id = ?
              ORDER BY u.first_name ASC";
$users_stmt = $db->prepare($users_sql);
$users_stmt->bind_param("i", $role_id);
$users_stmt->execute();
$users = $users_stmt->get_result();

// Get permissions for this role
$permissions_sql = "SELECT p.*, rp.id as assigned_id
                    FROM permissions p
                    LEFT JOIN role_permissions rp ON p.id = rp.permission_id AND rp.role_id = ?
                    WHERE p.module IS NOT NULL
                    ORDER BY p.module ASC, p.permission_name ASC";
$permissions_stmt = $db->prepare($permissions_sql);
$permissions_stmt->bind_param("i", $role_id);
$permissions_stmt->execute();
$permissions = $permissions_stmt->get_result();

// Group permissions by module
$permissions_by_module = [];
while ($perm = $permissions->fetch_assoc()) {
    $module = $perm['module'] ?? 'other';
    if (!isset($permissions_by_module[$module])) {
        $permissions_by_module[$module] = [];
    }
    $permissions_by_module[$module][] = $perm;
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$is_system_role = $role['is_system'] == 1;

ob_start(); ?>

<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/admin/roles.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Roles
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Role Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded">#<?php echo $role['id']; ?></span>
                <?php echo getStatusBadge($role['is_active'] ? 'active' : 'inactive'); ?>
                <?php if ($is_system_role): ?>
                <span class="text-xs bg-purple-100 text-purple-600 px-2 py-0.5 rounded">System Role</span>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl font-bold text-gray-800">
                <?php echo ucfirst(str_replace('_', ' ', $role['role_name'])); ?>
            </h1>
            <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($role['role_description'] ?? 'No description provided.'); ?></p>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <span><i class="fa-solid fa-users"></i> <?php echo number_format($role['user_count']); ?> users assigned</span>
                <span><i class="fa-solid fa-shield-halved"></i> <?php echo number_format($role['permission_count'] ?? 0); ?> permissions</span>
                <span><i class="fa-regular fa-clock"></i> Created: <?php echo formatDate($role['created_at'], 'M j, Y g:i A'); ?></span>
                <?php if ($role['updated_at'] && $role['updated_at'] != $role['created_at']): ?>
                <span><i class="fa-regular fa-clock"></i> Updated: <?php echo formatDate($role['updated_at'], 'M j, Y g:i A'); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/admin/roles_edit.php?id=<?php echo $role_id; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit Role
            </a>
            <?php if (!$is_system_role && $role['user_count'] == 0): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/admin/roles.php" class="inline" onsubmit="return confirm('Delete this role?')">
                <?php echo CSRF::getTokenField(); ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="role_id" value="<?php echo $role_id; ?>">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                    <i class="fa-solid fa-trash-can"></i> Delete
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Assigned Users</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($role['user_count']); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Permissions</p>
        <p class="text-2xl font-bold text-purple-600"><?php echo number_format($role['permission_count'] ?? 0); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Status</p>
        <p class="text-2xl font-bold <?php echo $role['is_active'] ? 'text-green-600' : 'text-red-600'; ?>">
            <?php echo $role['is_active'] ? 'Active' : 'Inactive'; ?>
        </p>
    </div>
</div>

<!-- Tabs -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="border-b border-gray-200 flex overflow-x-auto">
        <a href="?id=<?php echo $role_id; ?>&tab=permissions" class="tab-btn <?php echo ($_GET['tab'] ?? 'permissions') === 'permissions' ? 'active' : ''; ?>">
            <i class="fa-solid fa-shield-halved"></i> Permissions (<?php echo number_format($role['permission_count'] ?? 0); ?>)
        </a>
        <a href="?id=<?php echo $role_id; ?>&tab=users" class="tab-btn <?php echo ($_GET['tab'] ?? '') === 'users' ? 'active' : ''; ?>">
            <i class="fa-solid fa-users"></i> Assigned Users (<?php echo number_format($role['user_count']); ?>)
        </a>
        <a href="?id=<?php echo $role_id; ?>&tab=details" class="tab-btn <?php echo ($_GET['tab'] ?? '') === 'details' ? 'active' : ''; ?>">
            <i class="fa-solid fa-info-circle"></i> Details
        </a>
    </div>
    
    <div class="p-6">
        <!-- Permissions Tab -->
        <?php if (($_GET['tab'] ?? 'permissions') === 'permissions'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Role Permissions</h3>
                <?php if (!$is_system_role): ?>
                <a href="<?php echo BASE_URL; ?>/admin/roles_edit.php?id=<?php echo $role_id; ?>#permissions" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-pencil"></i> Manage Permissions
                </a>
                <?php endif; ?>
            </div>
            
            <?php if (empty($permissions_by_module)): ?>
            <p class="text-gray-500 text-center py-4">No permissions assigned to this role.</p>
            <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($permissions_by_module as $module => $perms): ?>
                <div class="border border-gray-200 rounded-lg p-4">
                    <h4 class="font-medium text-gray-800 mb-2 border-b pb-2">
                        <span class="text-sm bg-gray-100 px-2 py-0.5 rounded"><?php echo count($perms); ?></span>
                        <?php echo ucfirst(str_replace('_', ' ', $module)); ?>
                    </h4>
                    <div class="space-y-1 max-h-60 overflow-y-auto">
                        <?php foreach ($perms as $perm): ?>
                        <div class="flex items-center gap-2 py-1 text-sm">
                            <?php if ($perm['assigned_id']): ?>
                            <span class="text-green-600"><i class="fa-solid fa-check-circle"></i></span>
                            <span class="text-gray-800"><?php echo ucfirst(str_replace('_', ' ', $perm['permission_name'])); ?></span>
                            <?php else: ?>
                            <span class="text-gray-300"><i class="fa-regular fa-circle"></i></span>
                            <span class="text-gray-400"><?php echo ucfirst(str_replace('_', ' ', $perm['permission_name'])); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Users Tab -->
        <?php if (($_GET['tab'] ?? '') === 'users'): ?>
        <div>
            <h3 class="font-semibold text-gray-700 mb-4">Users with this Role</h3>
            
            <?php if ($users->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-4">No users assigned to this role.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">User</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Username</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Email</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Last Login</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-800">
                                <?php echo htmlspecialchars($u['full_name'] ?? $u['username']); ?>
                            </td>
                            <td class="px-4 py-2 font-mono text-sm text-gray-600">@<?php echo htmlspecialchars($u['username']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($u['email']); ?></td>
                            <td class="px-4 py-2"><?php echo getStatusBadge($u['status']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo $u['last_login'] ? formatDate($u['last_login'], 'M j, Y g:i A') : '-'; ?></td>
                            <td class="px-4 py-2">
                                <a href="<?php echo BASE_URL; ?>/admin/view.php?id=<?php echo $u['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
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
        
        <!-- Details Tab -->
        <?php if (($_GET['tab'] ?? '') === 'details'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Role Information</h3>
                <div class="info-row"><span class="info-label">Role ID</span><span class="info-value">#<?php echo $role['id']; ?></span></div>
                <div class="info-row"><span class="info-label">Role Name</span><span class="info-value"><?php echo ucfirst(str_replace('_', ' ', $role['role_name'])); ?></span></div>
                <div class="info-row"><span class="info-label">Description</span><span class="info-value"><?php echo htmlspecialchars($role['role_description'] ?? '-'); ?></span></div>
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($role['is_active'] ? 'active' : 'inactive'); ?></span></div>
                <div class="info-row"><span class="info-label">System Role</span><span class="info-value"><?php echo $is_system_role ? '✅ Yes' : '❌ No'; ?></span></div>
                <div class="info-row"><span class="info-label">Assigned Users</span><span class="info-value"><?php echo number_format($role['user_count']); ?></span></div>
                <div class="info-row"><span class="info-label">Total Permissions</span><span class="info-value"><?php echo number_format($role['permission_count'] ?? 0); ?></span></div>
            </div>
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Timestamps</h3>
                <div class="info-row"><span class="info-label">Created</span><span class="info-value"><?php echo formatDate($role['created_at'], 'M j, Y g:i A'); ?></span></div>
                <?php if ($role['updated_at'] && $role['updated_at'] != $role['created_at']): ?>
                <div class="info-row"><span class="info-label">Last Updated</span><span class="info-value"><?php echo formatDate($role['updated_at'], 'M j, Y g:i A'); ?></span></div>
                <?php endif; ?>
                
                <h3 class="font-semibold text-gray-700 mt-4 mb-3">Quick Actions</h3>
                <div class="flex flex-wrap gap-2">
                    <a href="<?php echo BASE_URL; ?>/admin/roles_edit.php?id=<?php echo $role_id; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fa-solid fa-pencil"></i> Edit Role
                    </a>
                    <?php if (!$is_system_role && $role['user_count'] == 0): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>/admin/roles.php" class="inline" onsubmit="return confirm('Delete this role?')">
                        <?php echo CSRF::getTokenField(); ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="role_id" value="<?php echo $role_id; ?>">
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                            <i class="fa-solid fa-trash-can"></i> Delete
                        </button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>/admin/roles.php" class="inline">
                        <?php echo CSRF::getTokenField(); ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="role_id" value="<?php echo $role_id; ?>">
                        <input type="hidden" name="current" value="<?php echo $role['is_active']; ?>">
                        <button type="submit" class="<?php echo $role['is_active'] ? 'bg-yellow-600 hover:bg-yellow-700' : 'bg-green-600 hover:bg-green-700'; ?> text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                            <i class="fa-solid <?php echo $role['is_active'] ? 'fa-pause' : 'fa-play'; ?>"></i>
                            <?php echo $role['is_active'] ? 'Deactivate' : 'Activate'; ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
.tab-btn { padding: 10px 20px; border-bottom: 3px solid transparent; color: #6b7280; font-weight: 500; transition: all 0.2s; }
.tab-btn:hover { color: #374151; background: #f9fafb; }
.tab-btn.active { border-bottom-color: #3b82f6; color: #1e40af; background: #eff6ff; border-radius: 8px 8px 0 0; }
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; font-weight: 500; }
.info-value { color: #1f2937; font-size: 0.875rem; }
</style>

<?php
$content = ob_get_clean();
renderPage('Role Details', 'View role details for ' . ucfirst(str_replace('_', ' ', $role['role_name'])), $content);
?>