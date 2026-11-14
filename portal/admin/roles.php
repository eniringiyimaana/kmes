<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();

// ============================================================
// HANDLE POST ACTIONS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $role_name = sanitize(strtolower(str_replace(' ', '_', $_POST['role_name'] ?? '')));
        $role_description = sanitize($_POST['role_description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $errors = [];
        if (empty($role_name)) $errors[] = 'Role name is required';
        
        $check = $db->prepare("SELECT id FROM roles WHERE role_name = ?");
        $check->bind_param("s", $role_name);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Role name already exists';
        }
        
        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO roles (role_name, role_description, is_active) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $role_name, $role_description, $is_active);
            $stmt->execute();
            $_SESSION['flash_message'] = "Role created successfully!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = implode('<br>', $errors);
            $_SESSION['flash_type'] = 'error';
        }
        header('Location: ' . BASE_URL . '/admin/roles.php');
        exit;
    } elseif ($action === 'edit') {
        $role_id = (int)($_POST['role_id'] ?? 0);
        $role_name = sanitize(strtolower(str_replace(' ', '_', $_POST['role_name'] ?? '')));
        $role_description = sanitize($_POST['role_description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $errors = [];
        if (empty($role_name)) $errors[] = 'Role name is required';
        
        $check = $db->prepare("SELECT id FROM roles WHERE role_name = ? AND id != ?");
        $check->bind_param("si", $role_name, $role_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Role name already exists';
        }
        
        if (empty($errors)) {
            $stmt = $db->prepare("UPDATE roles SET role_name = ?, role_description = ?, is_active = ? WHERE id = ?");
            $stmt->bind_param("ssii", $role_name, $role_description, $is_active, $role_id);
            $stmt->execute();
            $_SESSION['flash_message'] = "Role updated successfully!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = implode('<br>', $errors);
            $_SESSION['flash_type'] = 'error';
        }
        header('Location: ' . BASE_URL . '/admin/roles.php');
        exit;
    } elseif ($action === 'delete') {
        $role_id = (int)($_POST['role_id'] ?? 0);
        
        // Check if role is in use
        $check = $db->prepare("SELECT COUNT(*) as count FROM user_roles WHERE role_id = ?");
        $check->bind_param("i", $role_id);
        $check->execute();
        $count = $check->get_result()->fetch_assoc()['count'] ?? 0;
        
        if ($count > 0) {
            $_SESSION['flash_message'] = "Cannot delete role. It has $count user(s) assigned to it.";
            $_SESSION['flash_type'] = 'warning';
        } else {
            $stmt = $db->prepare("DELETE FROM roles WHERE id = ?");
            $stmt->bind_param("i", $role_id);
            $stmt->execute();
            $_SESSION['flash_message'] = "Role deleted successfully!";
            $_SESSION['flash_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/roles.php');
        exit;
    } elseif ($action === 'toggle') {
        $role_id = (int)($_POST['role_id'] ?? 0);
        $current = (int)($_POST['current'] ?? 0);
        $new = $current ? 0 : 1;
        
        $stmt = $db->prepare("UPDATE roles SET is_active = ? WHERE id = ?");
        $stmt->bind_param("ii", $new, $role_id);
        $stmt->execute();
        header('Location: ' . BASE_URL . '/admin/roles.php');
        exit;
    }
}

// ============================================================
// GET ROLES DATA
// ============================================================
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(role_name LIKE ? OR role_description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
    $types .= 'ss';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM roles $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get roles with user count
$sql = "SELECT r.*, 
               (SELECT COUNT(*) FROM user_roles WHERE role_id = r.id) as user_count
        FROM roles r
        $where
        ORDER BY r.role_name ASC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$roles = $stmt->get_result();

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-shield-halved"></i> Role Management</h1>
            <p class="text-gray-500 text-sm">Manage roles and their permissions</p>
        </div>
        <button onclick="showAddForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
            <i class="fa-solid fa-plus-circle"></i> Add Role
        </button>
    </div>
</div>

<!-- Quick Links to Other Admin Modules -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <a href="<?php echo BASE_URL; ?>/admin/users.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-user-gear text-2xl text-blue-600 mb-2 block"></i>
        <span class="text-sm font-medium">Users</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/admin/audit.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-clipboard text-2xl text-green-600 mb-2 block"></i>
        <span class="text-sm font-medium">Audit Logs</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/admin/settings.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-gear text-2xl text-purple-600 mb-2 block"></i>
        <span class="text-sm font-medium">Settings</span>
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Add/Edit Form -->
<div id="roleForm" class="bg-white rounded-lg border border-gray-200 p-6 mb-6" style="display: none;">
    <h2 id="formTitle" class="text-lg font-semibold text-gray-800 mb-4">Add New Role</h2>
    <form method="POST">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" id="formAction" value="add">
        <input type="hidden" name="role_id" id="formRoleId" value="0">
        
        <div class="form-group">
            <label class="form-label">Role Name *</label>
            <input type="text" name="role_name" id="formRoleName" class="form-control" required>
            <p class="text-xs text-gray-500 mt-1">e.g., "finance_officer", "project_manager"</p>
        </div>
        
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="role_description" id="formRoleDescription" rows="2" class="form-control"></textarea>
        </div>
        
        <div class="form-group">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_active" id="formIsActive" value="1" checked>
                <span class="text-sm text-gray-700">Active</span>
            </label>
        </div>
        
        <div class="flex gap-3 mt-4 pt-4 border-t">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-save"></i> <span id="formSubmitText">Save Role</span>
            </button>
            <button type="button" onclick="hideForm()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </button>
        </div>
    </form>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search roles..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/admin/roles.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Roles Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Users</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($roles->num_rows === 0): ?>
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">No roles found.</td>
                </tr>
                <?php endif; ?>
                <?php while ($role = $roles->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800">
                        <?php echo ucfirst(str_replace('_', ' ', $role['role_name'])); ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($role['role_description'] ?? '-'); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo number_format($role['user_count']); ?></td>
                    <td class="px-4 py-3">
                        <form method="POST" class="inline">
                            <?php echo CSRF::getTokenField(); ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="role_id" value="<?php echo $role['id']; ?>">
                            <input type="hidden" name="current" value="<?php echo $role['is_active']; ?>">
                            <button type="submit" class="text-sm <?php echo $role['is_active'] ? 'text-green-600' : 'text-red-600'; ?> hover:underline">
                                <?php echo $role['is_active'] ? '✅ Active' : '❌ Inactive'; ?>
                            </button>
                        </form>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <button onclick="editRole(<?php echo htmlspecialchars(json_encode($role)); ?>)" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-solid fa-pencil"></i> Edit
                            </button>
                            <?php if ($role['user_count'] == 0): ?>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this role?')">
                                <?php echo CSRF::getTokenField(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="role_id" value="<?php echo $role['id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fa-solid fa-trash-can"></i> Delete
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex items-center justify-between">
        <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
        <div class="flex gap-1">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function showAddForm() {
    document.getElementById('roleForm').style.display = 'block';
    document.getElementById('formTitle').textContent = 'Add New Role';
    document.getElementById('formAction').value = 'add';
    document.getElementById('formRoleId').value = '0';
    document.getElementById('formRoleName').value = '';
    document.getElementById('formRoleDescription').value = '';
    document.getElementById('formIsActive').checked = true;
    document.getElementById('formSubmitText').textContent = 'Save Role';
    document.getElementById('roleForm').scrollIntoView({ behavior: 'smooth' });
}

function hideForm() {
    document.getElementById('roleForm').style.display = 'none';
}

function editRole(role) {
    document.getElementById('roleForm').style.display = 'block';
    document.getElementById('formTitle').textContent = 'Edit Role';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formRoleId').value = role.id;
    document.getElementById('formRoleName').value = role.role_name;
    document.getElementById('formRoleDescription').value = role.role_description || '';
    document.getElementById('formIsActive').checked = role.is_active == 1;
    document.getElementById('formSubmitText').textContent = 'Update Role';
    document.getElementById('roleForm').scrollIntoView({ behavior: 'smooth' });
}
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
</style>

<?php
$content = ob_get_clean();
renderPage('Role Management', 'Manage roles and their permissions', $content);
?>