<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('notifications.create');

$db = Database::getInstance();
$error = '';

$notification_types = ['system', 'info', 'warning', 'success', 'error', 'announcement', 'meeting', 'finance', 'inventory', 'procurement'];

// Get users for recipient dropdown
$users_result = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, username FROM users WHERE status = 'active' ORDER BY first_name, last_name");
$users = [];
while ($u = $users_result->fetch_assoc()) {
    $users[] = $u;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();

    $user_id = (int)($_POST['user_id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $notification_type = sanitize($_POST['notification_type'] ?? 'system');
    $reference_type = sanitize($_POST['reference_type'] ?? '');
    $reference_id = (int)($_POST['reference_id'] ?? 0);

    $errors = [];
    if (!$user_id) $errors[] = 'Recipient (user) is required';
    if (empty($title)) $errors[] = 'Title is required';
    if (empty($message)) $errors[] = 'Message is required';
    if (empty($notification_type)) $errors[] = 'Notification type is required';

    if (empty($errors)) {
        $sql = "INSERT INTO notifications (user_id, title, message, notification_type, reference_type, reference_id)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("isssss", $user_id, $title, $message, $notification_type, $reference_type, $reference_id);

        if ($stmt->execute()) {
            $notif_id = $db->lastInsertId();

            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address)
                          VALUES (?, 'created_notification', 'notifications', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $notif_id, json_encode(['title' => $title]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();

            $_SESSION['flash_message'] = "Notification <strong>" . htmlspecialchars($title) . "</strong> sent successfully!";
            $_SESSION['flash_type'] = 'success';

            header('Location: ' . BASE_URL . '/notifications/view.php?id=' . $notif_id);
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
        <a href="<?php echo BASE_URL; ?>/notifications/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Send Notification</h1>
            <p class="text-gray-500 text-sm">Create and send a notification to a user</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Notification Details</h2>

    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Recipient User *</label>
            <select name="user_id" class="form-control" required>
                <option value="">-- Select User --</option>
                <?php foreach ($users as $u): ?>
                <option value="<?php echo $u['id']; ?>" <?php echo (($_POST['user_id'] ?? '') == $u['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($u['name'] ?: $u['username']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Notification Type *</label>
            <select name="notification_type" class="form-control" required>
                <option value="">-- Select Type --</option>
                <?php foreach ($notification_types as $t): ?>
                <option value="<?php echo $t; ?>" <?php echo (($_POST['notification_type'] ?? '') === $t) ? 'selected' : ''; ?>>
                    <?php echo ucfirst($t); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="form-group">
        <label class="form-label">Title *</label>
        <input type="text" name="title" class="form-control"
               value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
    </div>

    <div class="form-group">
        <label class="form-label">Message *</label>
        <textarea name="message" rows="6" class="form-control" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
    </div>

    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2 mt-6">Reference (Optional)</h2>
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Reference Type</label>
            <select name="reference_type" class="form-control">
                <option value="">-- None --</option>
                <option value="announcement" <?php echo (($_POST['reference_type'] ?? '') === 'announcement') ? 'selected' : ''; ?>>Announcement</option>
                <option value="meeting" <?php echo (($_POST['reference_type'] ?? '') === 'meeting') ? 'selected' : ''; ?>>Meeting</option>
                <option value="member" <?php echo (($_POST['reference_type'] ?? '') === 'member') ? 'selected' : ''; ?>>Member</option>
                <option value="finance" <?php echo (($_POST['reference_type'] ?? '') === 'finance') ? 'selected' : ''; ?>>Finance</option>
                <option value="inventory" <?php echo (($_POST['reference_type'] ?? '') === 'inventory') ? 'selected' : ''; ?>>Inventory</option>
                <option value="job" <?php echo (($_POST['reference_type'] ?? '') === 'job') ? 'selected' : ''; ?>>Job</option>
                <option value="loan" <?php echo (($_POST['reference_type'] ?? '') === 'loan') ? 'selected' : ''; ?>>Loan</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Reference ID</label>
            <input type="number" name="reference_id" class="form-control"
                   value="<?php echo (int)($_POST['reference_id'] ?? ''); ?>" min="0">
            <p class="text-xs text-gray-500 mt-1">Enter the ID of the related record</p>
        </div>
    </div>

    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Send Notification
        </button>
        <a href="<?php echo BASE_URL; ?>/notifications/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; font-size: 0.95rem; background: white; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
</style>

<?php
$content = ob_get_clean();
renderPage('Send Notification', 'Create and send a notification to a user', $content);
?>
