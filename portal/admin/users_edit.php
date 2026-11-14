<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();
$user_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$user_id) {
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// Get user data
$sql = "SELECT u.*, GROUP_CONCAT(r.id) as role_ids 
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

$current_role_ids = explode(',', $user['role_ids'] ?? '');

// Get roles for dropdown
$roles = $db->query("SELECT id, role_name FROM roles WHERE is_active = 1 ORDER BY role_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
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
    $check->bind_param("si", $username, $user_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $errors[] = 'Username already exists';
    }
    
    // Check duplicate email (excluding current)
    $check = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $check->bind_param("si", $email, $user_id);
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
                $stmt->bind_param("ssssssi", $username, $email, $password_hash, $first_name, $last_name, $status, $user_id);
            } else {
                $stmt = $db->prepare("UPDATE users SET username = ?, email = ?, first_name = ?, last_name = ?, status = ? WHERE id = ?");
                $stmt->bind_param("sssssi", $username, $email, $first_name, $last_name, $status, $user_id);
            }
            $stmt->execute();
            
            // Update role
            $role_stmt = $db->prepare("DELETE FROM user_roles WHERE user_id = ?");
            $role_stmt->bind_param("i", $user_id);
            $role_stmt->execute();
            
            $role_stmt = $db->prepare("INSERT INTO user_roles (user_id, role_id, assigned_by) VALUES (?, ?, ?)");
            $role_stmt->bind_param("iii", $user_id, $role_id, $auth->getUserId());
            $role_stmt->execute();
            
            $db->commit();
            
            $_SESSION['flash_message'] = "User updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/admin/users.php');
            exit;
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Database error: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/admin/users.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit User</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($user['username']); ?></p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <?php echo CSRF::getTokenField(); ?>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Username *</label>
            <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Email *</label>
            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">First Name</label>
            <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($user['first_name']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Last Name</label>
            <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($user['last_name']); ?>">
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">New Password</label>
            <input type="password" name="password" class="form-control">
            <p class="text-xs text-gray-500 mt-1">Leave blank to keep current password. Minimum 6 characters.</p>
        </div>
        <div class="form-group">
            <label class="form-label">Role *</label>
            <select name="role_id" class="form-control" required>
                <option value="">Select Role</option>
                <?php while ($role = $roles->fetch_assoc()): ?>
                <option value="<?php echo $role['id']; ?>" <?php echo in_array($role['id'], $current_role_ids) ? 'selected' : ''; ?>>
                    <?php echo ucfirst(str_replace('_', ' ', $role['role_name'])); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
            <option value="active" <?php echo $user['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="pending" <?php echo $user['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
            <option value="inactive" <?php echo $user['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            <option value="suspended" <?php echo $user['status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
        </select>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update User
        </button>
        <a href="<?php echo BASE_URL; ?>/admin/users.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
</style>

<?php
$content = ob_get_clean();
renderPage('Edit User', 'Edit user details', $content);
?>