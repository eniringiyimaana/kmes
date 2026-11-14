<?php
/**
 * Admin Module - Landing Page
 * Dashboard overview for system administration:
 * users, roles & permissions, settings, and audit logs.
 */
require_once __DIR__ . '/../includes/page_start.php';
require_once __DIR__ . '/../includes/dashboard_widgets.php';

$db = Database::getInstance();

// ============================================================
// PERMISSION CHECK
// ============================================================
$has_admin_access = $auth->hasPermission('settings.manage')
    || $auth->hasPermission('audit_logs.view');

// Some installs define a dedicated admin.view gate; if the admin user has it,
// grant access even when the legacy settings.manage/audit_logs.view keys are absent.
if (!$has_admin_access && $auth->hasPermission('admin.view')) {
    $has_admin_access = true;
}

$perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'admin.view'");
if ($perm_check && $perm_check->num_rows === 0) {
    $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('admin.view', 'View Admin Module', 'admin')");
    $perm_id = $db->lastInsertId();
    if ($perm_id) {
        $db->query("INSERT INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id) ON DUPLICATE KEY UPDATE role_id = 1");
    }
}

if (!$has_admin_access) {
    ob_start(); ?>
    <div class="bg-red-50 border border-red-200 p-6 rounded-lg text-center">
        <div class="text-4xl text-red-500 mb-3">🔒</div>
        <h2 class="text-lg font-semibold text-red-800">Access Denied</h2>
        <p class="text-red-700 mt-2">You don't have permission to access the admin module. Please contact your administrator.</p>
        <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
            <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
        </a>
    </div>
    <?php
    $content = ob_get_clean();
    renderPage('Admin', 'System administration module', $content);
    exit;
}

// ============================================================
// ADMIN STATS
// ============================================================
$total_users = getCount('users');
$active_users = getCount('users', "status = 'active'");
$suspended_users = getCount('users', "status IN ('suspended','inactive')");
$pending_users = getCount('users', "status = 'pending'");
$total_roles = getCount('roles', 'is_active = 1');
$total_permissions = getCount('permissions');
$total_audit_entries = getCount('audit_logs');

$can_manage = $auth->hasPermission('settings.manage');
$can_view_audit = $auth->hasPermission('audit_logs.view');

// ============================================================
// USERS TABLE
// ============================================================
$users = $db->query("
    SELECT u.id, u.username, u.email, CONCAT(u.first_name, ' ', u.last_name) AS full_name,
           u.status, u.last_login, GROUP_CONCAT(r.role_name SEPARATOR ', ') AS roles
    FROM users u
    LEFT JOIN user_roles ur ON u.id = ur.user_id
    LEFT JOIN roles r ON ur.role_id = r.id
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT 6
");

// ============================================================
// ROLES TABLE
// ============================================================
$roles = $db->query("
    SELECT r.id, r.role_name, r.role_description, r.is_system, r.is_active,
           COUNT(ur.user_id) AS user_count
    FROM roles r
    LEFT JOIN user_roles ur ON r.id = ur.role_id
    GROUP BY r.id
    ORDER BY r.is_system DESC, r.role_name ASC
    LIMIT 6
");

// ============================================================
// RECENT AUDIT LOGS
// ============================================================
$audit_logs = $db->query("
    SELECT al.id, al.action, al.module, al.created_at, al.ip_address,
           CONCAT(u.first_name, ' ', u.last_name) AS user_name
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.id
    ORDER BY al.created_at DESC
    LIMIT 6
");

ob_start(); ?>
<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-user-shield"></i> Admin</h1>
        <p class="text-gray-500 text-sm">System administration: manage users, roles, permissions, settings, and audit logs.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <?php if ($can_manage): ?>
        <a href="<?php echo BASE_URL; ?>/admin/settings.php" class="bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-lg text-sm font-medium transition flex items-center gap-2">
            <i class="fa-solid fa-gear"></i> Settings
        </a>
        <?php endif; ?>
        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm flex items-center gap-2">
            <i class="fa-regular fa-calendar"></i> <?php echo date('l, F j, Y'); ?>
        </span>
    </div>
</div>

<!-- Stats Row -->
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
    <?php
    echo renderStatCard('fa-users', 'Total Users', number_format($total_users), 'blue', number_format($active_users) . ' active', BASE_URL . '/admin/users.php');
    echo renderStatCard('fa-user-check', 'Active Users', number_format($active_users), 'green', number_format($suspended_users) . ' suspended', BASE_URL . '/admin/users.php');
    echo renderStatCard('fa-user-clock', 'Pending Users', number_format($pending_users), 'yellow', 'Awaiting activation', $pending_users > 0 ? BASE_URL . '/admin/users.php' : null);
    echo renderStatCard('fa-shield-halved', 'Roles', number_format($total_roles), 'purple', number_format($total_permissions) . ' permissions', BASE_URL . '/admin/roles.php');
    echo renderStatCard('fa-clipboard-list', 'Audit Entries', number_format($total_audit_entries), 'indigo', 'Recent activity', BASE_URL . '/admin/audit.php');
    ?>
</div>

<!-- Quick Actions -->
<div class="mb-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-3">Quick Actions</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <?php
        echo renderQuickAction('fa-user-plus', 'Manage Users', BASE_URL . '/admin/users.php', 'blue');
        echo renderQuickAction('fa-shield-halved', 'Roles & Permissions', BASE_URL . '/admin/roles.php', 'purple');
        echo renderQuickAction('fa-gear', 'System Settings', BASE_URL . '/admin/settings.php', 'indigo');
        echo renderQuickAction('fa-clipboard-list', 'Audit Logs', BASE_URL . '/admin/audit.php', 'green');
        echo renderQuickAction('fa-tags', 'Types & Lookups', BASE_URL . '/admin/types.php', 'indigo');
        ?>
    </div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Users Table -->
    <div class="stat-card">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-semibold text-gray-800"><i class="fa-solid fa-users text-blue-600"></i> Recent Users</h2>
            <a href="<?php echo BASE_URL; ?>/admin/users.php" class="text-blue-600 hover:text-blue-800 text-sm">View All</a>
        </div>
        <?php if ($users && $users->num_rows > 0): ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">User</th>
                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Roles</th>
                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                        <th class="px-3 py-2 text-right text-xs font-medium text-gray-500">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php while ($u = $users->fetch_assoc()): ?>
                    <tr>
                        <td class="px-3 py-2 text-sm">
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($u['full_name'] ?: $u['username']); ?></p>
                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars($u['email']); ?></p>
                        </td>
                        <td class="px-3 py-2 text-sm"><?php echo htmlspecialchars($u['roles'] ?: '-'); ?></td>
                        <td class="px-3 py-2"><?php echo getStatusBadge($u['status']); ?></td>
                        <td class="px-3 py-2 text-right">
                            <a href="<?php echo BASE_URL; ?>/admin/users.php?action=edit&id=<?php echo (int)$u['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-regular fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-gray-500 text-sm">No users found.</p>
        <?php endif; ?>
    </div>

    <!-- Roles Table -->
    <div class="stat-card">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-semibold text-gray-800"><i class="fa-solid fa-shield-halved text-purple-600"></i> Roles</h2>
            <a href="<?php echo BASE_URL; ?>/admin/roles.php" class="text-blue-600 hover:text-blue-800 text-sm">View All</a>
        </div>
        <?php if ($roles && $roles->num_rows > 0): ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Role</th>
                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Description</th>
                        <th class="px-3 py-2 text-center text-xs font-medium text-gray-500">Users</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php while ($r = $roles->fetch_assoc()): ?>
                    <tr>
                        <td class="px-3 py-2 text-sm font-medium text-gray-800">
                            <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $r['role_name']))); ?>
                            <?php if ($r['is_system']): ?>
                            <span class="ml-1 text-[10px] bg-gray-100 text-gray-600 px-1.5 py-0.5 rounded">SYSTEM</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-3 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($r['role_description'] ?: '-'); ?></td>
                        <td class="px-3 py-2 text-center text-sm"><?php echo (int)$r['user_count']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-gray-500 text-sm">No roles found.</p>
        <?php endif; ?>
    </div>
</div>
<!-- Recent Audit Logs -->
<?php if ($can_view_audit): ?>
<div class="stat-card mt-6">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-base font-semibold text-gray-800"><i class="fa-solid fa-clipboard-list text-indigo-600"></i> Recent Audit Logs</h2>
        <a href="<?php echo BASE_URL; ?>/admin/audit.php" class="text-blue-600 hover:text-blue-800 text-sm">View All</a>
    </div>
    <?php if ($audit_logs && $audit_logs->num_rows > 0): ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">User</th>
                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Action</th>
                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Module</th>
                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">IP Address</th>
                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500">When</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($a = $audit_logs->fetch_assoc()): ?>
                <tr>
                    <td class="px-3 py-2 text-sm"><?php echo htmlspecialchars($a['user_name'] ?: 'System'); ?></td>
                    <td class="px-3 py-2 text-sm font-medium text-gray-800"><?php echo htmlspecialchars($a['action']); ?></td>
                    <td class="px-3 py-2 text-sm"><?php echo htmlspecialchars($a['module']); ?></td>
                    <td class="px-3 py-2 text-sm text-gray-500"><?php echo htmlspecialchars($a['ip_address'] ?: '-'); ?></td>
                    <td class="px-3 py-2 text-sm text-gray-500 text-right"><?php echo htmlspecialchars(timeAgo($a['created_at'])); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <p class="text-gray-500 text-sm">No audit logs available.</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Admin', 'System administration module', $content);