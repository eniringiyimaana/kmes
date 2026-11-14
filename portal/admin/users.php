<?php
// Fix the include path - go up one level from admin to root, then into includes
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();
$user_id = $auth->getUserId();

// ============================================================
// HANDLE POST ACTIONS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $username = sanitize($_POST['username'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $first_name = sanitize($_POST['first_name'] ?? '');
        $last_name = sanitize($_POST['last_name'] ?? '');
        $role_id = (int)($_POST['role_id'] ?? 0);
        $status = sanitize($_POST['status'] ?? 'pending');
        
        $errors = [];
        if (empty($username)) $errors[] = 'Username is required';
        if (empty($email)) $errors[] = 'Email is required';
        if (empty($password)) $errors[] = 'Password is required';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
        if (!$role_id) $errors[] = 'Role is required';
        
        // Check duplicate username
        $check = $db->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Username already exists';
        }
        
        // Check duplicate email
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Email already exists';
        }
        
        if (empty($errors)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $db->beginTransaction();
            try {
                $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, status) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssss", $username, $email, $password_hash, $first_name, $last_name, $status);
                $stmt->execute();
                $new_user_id = $db->lastInsertId();
                
                // Assign role
                $role_stmt = $db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
                $role_stmt->bind_param("ii", $new_user_id, $role_id);
                $role_stmt->execute();
                
                $db->commit();
                
                $_SESSION['flash_message'] = "User <strong>$username</strong> created successfully!";
                $_SESSION['flash_type'] = 'success';
            } catch (Exception $e) {
                $db->rollback();
                $_SESSION['flash_message'] = 'Database error: ' . $e->getMessage();
                $_SESSION['flash_type'] = 'error';
            }
        } else {
            $_SESSION['flash_message'] = implode('<br>', $errors);
            $_SESSION['flash_type'] = 'error';
        }
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    } elseif ($action === 'edit') {
        $user_id_edit = (int)($_POST['user_id'] ?? 0);
        $username = sanitize($_POST['username'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $first_name = sanitize($_POST['first_name'] ?? '');
        $last_name = sanitize($_POST['last_name'] ?? '');
        $role_id = (int)($_POST['role_id'] ?? 0);
        $status = sanitize($_POST['status'] ?? 'pending');
        $password = $_POST['password'] ?? '';
        
        $errors = [];
        if (empty($username)) $errors[] = 'Username is required';
        if (empty($email)) $errors[] = 'Email is required';
        if (!$role_id) $errors[] = 'Role is required';
        
        // Check duplicate username (excluding current)
        $check = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check->bind_param("si", $username, $user_id_edit);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Username already exists';
        }
        
        // Check duplicate email (excluding current)
        $check = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->bind_param("si", $email, $user_id_edit);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Email already exists';
        }
        
        if (empty($errors)) {
            $db->beginTransaction();
            try {
                if (!empty($password) && strlen($password) >= 6) {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE users SET username = ?, email = ?, password_hash = ?, first_name = ?, last_name = ?, status = ? WHERE id = ?");
                    $stmt->bind_param("ssssssi", $username, $email, $password_hash, $first_name, $last_name, $status, $user_id_edit);
                } else {
                    $stmt = $db->prepare("UPDATE users SET username = ?, email = ?, first_name = ?, last_name = ?, status = ? WHERE id = ?");
                    $stmt->bind_param("sssssi", $username, $email, $first_name, $last_name, $status, $user_id_edit);
                }
                $stmt->execute();
                
                // Update role
                $role_stmt = $db->prepare("DELETE FROM user_roles WHERE user_id = ?");
                $role_stmt->bind_param("i", $user_id_edit);
                $role_stmt->execute();
                
                $role_stmt = $db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
                $role_stmt->bind_param("ii", $user_id_edit, $role_id);
                $role_stmt->execute();
                
                $db->commit();
                
                $_SESSION['flash_message'] = "User <strong>$username</strong> updated successfully!";
                $_SESSION['flash_type'] = 'success';
            } catch (Exception $e) {
                $db->rollback();
                $_SESSION['flash_message'] = 'Database error: ' . $e->getMessage();
                $_SESSION['flash_type'] = 'error';
            }
        } else {
            $_SESSION['flash_message'] = implode('<br>', $errors);
            $_SESSION['flash_type'] = 'error';
        }
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    } elseif ($action === 'delete') {
        $user_id_delete = (int)($_POST['user_id'] ?? 0);
        if ($user_id_delete == $auth->getUserId()) {
            $_SESSION['flash_message'] = 'You cannot delete your own account.';
            $_SESSION['flash_type'] = 'warning';
        } else {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id_delete);
            $stmt->execute();
            $_SESSION['flash_message'] = "User deleted successfully.";
            $_SESSION['flash_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    } elseif ($action === 'toggle') {
        $user_id_toggle = (int)($_POST['user_id'] ?? 0);
        $current = (int)($_POST['current'] ?? 0);
        $new = $current ? 0 : 1;
        $new_status = $new ? 'active' : 'inactive';
        
        $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $user_id_toggle);
        $stmt->execute();
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    } elseif ($action === 'reset_password') {
        $user_id_reset = (int)($_POST['user_id'] ?? 0);
        $new_password = bin2hex(random_bytes(4)); // 8 character random password
        
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->bind_param("si", $password_hash, $user_id_reset);
        $stmt->execute();
        
        $_SESSION['flash_message'] = "Password reset successfully. New password: <strong>$new_password</strong>";
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    }
}

// ============================================================
// GET USERS DATA
// ============================================================
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssss';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM users $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get users with roles
$sql = "SELECT u.*, 
               GROUP_CONCAT(r.role_name SEPARATOR ', ') as roles
        FROM users u
        LEFT JOIN user_roles ur ON u.id = ur.user_id
        LEFT JOIN roles r ON ur.role_id = r.id
        $where
        GROUP BY u.id
        ORDER BY u.id DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result();

// Get roles for dropdown - reset pointer for reuse
$roles = $db->query("SELECT id, role_name FROM roles WHERE is_active = 1 ORDER BY role_name");

// Get flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

// Helper function for status badge (inline)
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

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-user-gear"></i> User Management</h1>
            <p class="text-gray-500 text-sm">Manage system users and their access</p>
        </div>
        <div class="flex gap-2">
            <button onclick="showAddForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-user-plus"></i> Add User
            </button>
        </div>
    </div>
</div>

<!-- Quick Links to Other Admin Modules -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <a href="<?php echo BASE_URL; ?>/admin/roles.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-shield-halved text-2xl text-purple-600 mb-2 block"></i>
        <span class="text-sm font-medium">Roles</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/admin/audit.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-clipboard text-2xl text-green-600 mb-2 block"></i>
        <span class="text-sm font-medium">Audit Logs</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/admin/settings.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-gear text-2xl text-blue-600 mb-2 block"></i>
        <span class="text-sm font-medium">Settings</span>
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Add User Form -->
<div id="addForm" class="bg-white rounded-lg border border-gray-200 p-6 mb-6" style="display: none;">
    <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-user-plus"></i> Add New User</h2>
    <form method="POST">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="add">
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Username *</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-control" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">First Name</label>
                <input type="text" name="first_name" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Last Name</label>
                <input type="text" name="last_name" class="form-control">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Password *</label>
                <input type="password" name="password" class="form-control" required>
                <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
            </div>
            <div class="form-group">
                <label class="form-label">Role *</label>
                <select name="role_id" class="form-control" required>
                    <option value="">Select Role</option>
                    <?php 
                    $roles->data_seek(0);
                    while ($role = $roles->fetch_assoc()): 
                    ?>
                    <option value="<?php echo $role['id']; ?>"><?php echo ucfirst(str_replace('_', ' ', $role['role_name'])); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="active">Active</option>
                <option value="pending">Pending</option>
                <option value="inactive">Inactive</option>
                <option value="suspended">Suspended</option>
            </select>
        </div>
        
        <div class="flex gap-3 mt-4 pt-4 border-t">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-save"></i> Create User
            </button>
            <button type="button" onclick="hideAddForm()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </button>
        </div>
    </form>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by username, email, name..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/admin/users.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Users Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Username</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Roles</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Last Login</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($users->num_rows === 0): ?>
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">No users found.</td>
                </tr>
                <?php endif; ?>
                <?php while ($u = $users->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold">
                                <?php echo getUserInitials($u['first_name'] ?? '', $u['last_name'] ?? ''); ?>
                            </div>
                            <div>
                                <p class="font-medium text-gray-800">
                                    <?php echo htmlspecialchars(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')); ?>
                                </p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 font-mono text-sm text-gray-600"><?php echo htmlspecialchars($u['username'] ?? ''); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($u['roles'] ?? '-'); ?></td>
                    <td class="px-4 py-3"><?php echo getUserStatusBadge($u['status'] ?? 'pending'); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo !empty($u['last_login']) ? date('M j, Y g:i A', strtotime($u['last_login'])) : '-'; ?></td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <a href="<?php echo BASE_URL; ?>/admin/users/view.php?id=<?php echo $u['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm" title="View">
                                <i class="fa-regular fa-eye"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/admin/users_edit.php?id=<?php echo $u['id']; ?>" class="text-green-600 hover:text-green-800 text-sm" title="Edit">
                                <i class="fa-solid fa-pencil"></i>
                            </a>
                            <form method="POST" class="inline" onsubmit="return confirm('Reset password for <?php echo htmlspecialchars($u['username'] ?? ''); ?>?')">
                                <?php echo CSRF::getTokenField(); ?>
                                <input type="hidden" name="action" value="reset_password">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <button type="submit" class="text-yellow-600 hover:text-yellow-800 text-sm" title="Reset Password">
                                    <i class="fa-solid fa-key"></i>
                                </button>
                            </form>
                            <?php if ($u['id'] != $auth->getUserId()): ?>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete <?php echo htmlspecialchars($u['username'] ?? ''); ?>? This action cannot be undone!')">
                                <?php echo CSRF::getTokenField(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm" title="Delete">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            <form method="POST" class="inline">
                                <?php echo CSRF::getTokenField(); ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <input type="hidden" name="current" value="<?php echo ($u['status'] ?? '') === 'active' ? 1 : 0; ?>">
                                <button type="submit" class="<?php echo ($u['status'] ?? '') === 'active' ? 'text-red-600' : 'text-green-600'; ?> hover:text-<?php echo ($u['status'] ?? '') === 'active' ? 'red' : 'green'; ?>-800 text-sm" title="Toggle Status">
                                    <i class="fa-solid <?php echo ($u['status'] ?? '') === 'active' ? 'fa-pause-circle' : 'fa-play-circle'; ?>"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
        <div class="flex gap-1 flex-wrap">
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300">
                <i class="fa-solid fa-chevron-left text-sm"></i>
            </a>
            <?php endif; ?>
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            for ($i = $start_page; $i <= $end_page; $i++): 
            ?>
            <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300">
                <i class="fa-solid fa-chevron-right text-sm"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function showAddForm() {
    document.getElementById('addForm').style.display = 'block';
    document.getElementById('addForm').scrollIntoView({ behavior: 'smooth' });
}

function hideAddForm() {
    document.getElementById('addForm').style.display = 'none';
}

// Auto-hide flash messages
document.addEventListener('DOMContentLoaded', function() {
    const flashMessages = document.querySelectorAll('.flash-success, .flash-error, .flash-warning, .flash-info');
    flashMessages.forEach(function(msg) {
        setTimeout(function() {
            msg.style.transition = 'opacity 0.5s';
            msg.style.opacity = '0';
            setTimeout(function() { if (msg.parentNode) msg.remove(); }, 500);
        }, 5000);
    });
});
</script>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
</style>

<?php
$content = ob_get_clean();
renderPage('User Management', 'Manage system users and their access', $content);
?>