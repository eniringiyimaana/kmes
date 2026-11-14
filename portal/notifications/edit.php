<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

// Create permissions if they don't exist
$db = Database::getInstance();
if (!$auth->hasPermission('notifications.edit')) {
    $perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'notifications.edit'");
    if ($perm_check->num_rows === 0) {
        $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('notifications.edit', 'Edit Notifications', 'notifications')");
        $perm_id = $db->lastInsertId();
        $db->query("INSERT INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id) ON DUPLICATE KEY UPDATE role_id = 1");
        $auth = new Auth();
        $auth->requireLogin();
    }
}

$auth->requirePermission('notifications.edit');

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/notifications/index.php');
    exit;
}

$notification = $db->query("SELECT * FROM notifications WHERE id = $id")->fetch_assoc();
if (!$notification) {
    header('Location: ' . BASE_URL . '/notifications/index.php');
    exit;
}

$user_id = $auth->getUserId();
$is_admin = $auth->hasPermission('settings.manage');

if (!$is_admin && $notification['user_id'] != $user_id) {
    header('HTTP/1.0 403 Forbidden');
    include BASE_PATH . '/errors/403.php';
    exit;
}

$error = '';
$notification_types = ['system', 'info', 'warning', 'success', 'error', 'announcement', 'meeting', 'finance', 'inventory', 'procurement'];

$users_result = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, username FROM users WHERE status = 'active' ORDER BY first_name, last_name");
$users = [];
while ($u = $users_result->fetch_assoc()) {
    $users[] = $u;
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();

    $user_id_val = (int)($_POST['user_id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $notification_type = sanitize($_POST['notification_type'] ?? 'system');
    $reference_type = sanitize($_POST['reference_type'] ?? '');
    $reference_id = (int)($_POST['reference_id'] ?? 0);

    $errors = [];
    if (!$user_id_val) $errors[] = 'Recipient (user) is required';
    if (empty($title)) $errors[] = 'Title is required';
    if (empty($message)) $errors[] = 'Message is required';
    if (empty($notification_type)) $errors[] = 'Notification type is required';

    if (empty($errors)) {
        $old_values = json_encode(['title' => $notification['title'], 'user_id' => $notification['user_id']]);

        $sql = "UPDATE notifications SET user_id = ?, title = ?, message = ?, notification_type = ?, reference_type = ?, reference_id = ? WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("isssssi", $user_id_val, $title, $message, $notification_type, $reference_type, $reference_id, $id);

        if ($stmt->execute()) {
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, new_values, ip_address, user_agent)
                          VALUES (?, 'updated_notification', 'notifications', ?, ?, ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $audit_stmt->bind_param("iissss", $auth->getUserId(), $id, $old_values, json_encode(['title' => $title]), $_SERVER['REMOTE_ADDR'], $user_agent);
            $audit_stmt->execute();

            $_SESSION['flash_message'] = "Notification <strong>" . htmlspecialchars($title) . "</strong> updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/notifications/view.php?id=' . $id);
            exit;
        } else {
            $error = 'Database error: ' . $db->getConnection()->error;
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
        <a href="<?php echo BASE_URL; ?>/notifications/view.php?id=<?php echo $id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fa-solid fa-pencil"></i> Edit Notification
            </h1>
            <p class="text-gray-500 text-sm">Modify notification details</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

    <h2 class="text-lg font-semibold text-gray-800 mb-4">Notification Details</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="form-group">
            <label class="form-label">Recipient *</label>
            <select name="user_id" class="form-control" required>
                <option value="">-- Select User --</option>
                <?php foreach ($users as $u): ?>
                <option value="<?php echo $u['id']; ?>" <?php echo (($notification['user_id'] ?? 0) == $u['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($u['name']); ?> (<?php echo htmlspecialchars($u['username']); ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label">Type *</label>
            <select name="notification_type" class="form-control" required>
                <?php foreach ($notification_types as $t): ?>
                <option value="<?php echo $t; ?>" <?php echo (($notification['notification_type'] ?? '') === $t) ? 'selected' : ''; ?>>
                    <?php echo ucfirst($t); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group md:col-span-2">
            <label class="form-label">Title *</label>
            <input type="text" name="title" class="form-control"
                   value="<?php echo htmlspecialchars($notification['title']); ?>" required>
        </div>

        <div class="form-group md:col-span-2">
            <label class="form-label">Message *</label>
            <textarea name="message" rows="6" class="form-control" required><?php echo htmlspecialchars($notification['message']); ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label">Reference Type</label>
            <select name="reference_type" class="form-control">
                <option value="">-- None --</option>
                <option value="announcement" <?php echo (($notification['reference_type'] ?? '') === 'announcement') ? 'selected' : ''; ?>>Announcement</option>
                <option value="meeting" <?php echo (($notification['reference_type'] ?? '') === 'meeting') ? 'selected' : ''; ?>>Meeting</option>
                <option value="member" <?php echo (($notification['reference_type'] ?? '') === 'member') ? 'selected' : ''; ?>>Member</option>
                <option value="finance" <?php echo (($notification['reference_type'] ?? '') === 'finance') ? 'selected' : ''; ?>>Finance</option>
                <option value="inventory" <?php echo (($notification['reference_type'] ?? '') === 'inventory') ? 'selected' : ''; ?>>Inventory</option>
                <option value="job" <?php echo (($notification['reference_type'] ?? '') === 'job') ? 'selected' : ''; ?>>Job</option>
                <option value="loan" <?php echo (($notification['reference_type'] ?? '') === 'loan') ? 'selected' : ''; ?>>Loan</option>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label">Reference ID</label>
            <input type="number" name="reference_id" class="form-control" min="0"
                   value="<?php echo (int)($notification['reference_id'] ?? 0); ?>">
        </div>
    </div>

    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Notification
        </button>
        <a href="<?php echo BASE_URL; ?>/notifications/view.php?id=<?php echo $id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>


<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; font-size: 0.95rem; background: white; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
</style>

<?php
$content = ob_get_clean();
renderPage('Edit Notification', 'Edit notification', $content);
?>

