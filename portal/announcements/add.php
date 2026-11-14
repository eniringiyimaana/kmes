<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('announcements.create');

$db = Database::getInstance();
$error = '';

// Get announcement types
$announcement_types = ['general', 'urgent', 'event', 'policy', 'update'];

// Get priorities
$priorities = ['low', 'medium', 'high', 'urgent'];

// Get statuses
$statuses = ['draft', 'published', 'archived'];

// Get roles for targeting
$roles = $db->query("SELECT id, role_name FROM roles WHERE is_active = 1 ORDER BY role_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $title = sanitize($_POST['title'] ?? '');
    $content = sanitize($_POST['content'] ?? '');
    $announcement_type = sanitize($_POST['announcement_type'] ?? 'general');
    $target_roles = isset($_POST['target_roles']) ? implode(',', $_POST['target_roles']) : null;
    $start_date = sanitize($_POST['start_date'] ?? date('Y-m-d'));
    $end_date = sanitize($_POST['end_date'] ?? '');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $status = sanitize($_POST['status'] ?? 'draft');
    
    $errors = [];
    if (empty($title)) $errors[] = 'Title is required';
    if (empty($content)) $errors[] = 'Content is required';
    if (empty($start_date)) $errors[] = 'Start date is required';
    
    if (empty($errors)) {
        $sql = "INSERT INTO announcements (
            title, content, announcement_type, target_roles, 
            start_date, end_date, priority, status, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "ssssssssi",
            $title, $content, $announcement_type, $target_roles,
            $start_date, $end_date, $priority, $status,
            $auth->getUserId()
        );
        
        if ($stmt->execute()) {
            $announcement_id = $db->lastInsertId();
            
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_announcement', 'announcements', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $announcement_id, json_encode(['title' => $title]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            // If published, create notifications for targeted users
            if ($status === 'published') {
                createAnnouncementNotifications($announcement_id, $target_roles);
            }
            
            $_SESSION['flash_message'] = "Announcement <strong>$title</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/announcements/view.php?id=' . $announcement_id);
            exit;
        } else {
            $error = 'Database error: ' . $db->getConnection()->error;
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

function createAnnouncementNotifications($announcement_id, $target_roles) {
    $db = Database::getInstance();
    
    // Build user query
    $sql = "SELECT id FROM users WHERE status = 'active'";
    if ($target_roles) {
        $role_ids = explode(',', $target_roles);
        $placeholders = implode(',', array_fill(0, count($role_ids), '?'));
        $sql .= " AND id IN (SELECT user_id FROM user_roles WHERE role_id IN ($placeholders))";
    }
    
    $stmt = $db->prepare($sql);
    if ($target_roles) {
        $stmt->bind_param(str_repeat('i', count($role_ids)), ...$role_ids);
    }
    $stmt->execute();
    $users = $stmt->get_result();
    
    // Get announcement title
    $announcement = $db->query("SELECT title FROM announcements WHERE id = $announcement_id")->fetch_assoc();
    
    $notif_sql = "INSERT INTO notifications (user_id, title, message, notification_type, reference_type, reference_id) 
                  VALUES (?, ?, ?, 'announcement', 'announcement', ?)";
    $notif_stmt = $db->prepare($notif_sql);
    
    while ($user = $users->fetch_assoc()) {
        $notif_stmt->bind_param("issi", $user['id'], 'New Announcement: ' . $announcement['title'], 'A new announcement has been published.', $announcement_id);
        $notif_stmt->execute();
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/announcements/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Create Announcement</h1>
            <p class="text-gray-500 text-sm">Create a new organization-wide announcement</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-group">
        <label class="form-label">Title *</label>
        <input type="text" name="title" class="form-control" 
               value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
    </div>
    
    <div class="form-group">
        <label class="form-label">Content *</label>
        <textarea name="content" rows="6" class="form-control" required><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Announcement Type</label>
            <select name="announcement_type" class="form-control">
                <?php foreach ($announcement_types as $type): ?>
                <option value="<?php echo $type; ?>" <?php echo ($_POST['announcement_type'] ?? '') === $type ? 'selected' : ''; ?>>
                    <?php echo ucfirst($type); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-control">
                <?php foreach ($priorities as $p): ?>
                <option value="<?php echo $p; ?>" <?php echo ($_POST['priority'] ?? '') === $p ? 'selected' : ''; ?>>
                    <?php echo ucfirst($p); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Start Date *</label>
            <input type="date" name="start_date" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['start_date'] ?? date('Y-m-d')); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">End Date</label>
            <input type="date" name="end_date" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>">
            <p class="text-xs text-gray-500 mt-1">Leave empty for no expiry</p>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Target Roles</label>
            <select name="target_roles[]" class="form-control" multiple>
                <option value="">All Roles</option>
                <?php while ($role = $roles->fetch_assoc()): ?>
                <option value="<?php echo $role['id']; ?>" 
                        <?php echo (isset($_POST['target_roles']) && in_array($role['id'], $_POST['target_roles'])) ? 'selected' : ''; ?>>
                    <?php echo ucfirst(str_replace('_', ' ', $role['role_name'])); ?>
                </option>
                <?php endwhile; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">Hold Ctrl/Cmd to select multiple roles</p>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <?php foreach ($statuses as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo ($_POST['status'] ?? '') === $s ? 'selected' : ''; ?>>
                    <?php echo ucfirst($s); ?>
                </option>
                <?php endforeach; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">Published announcements will be visible and send notifications</p>
        </div>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Announcement
        </button>
        <a href="<?php echo BASE_URL; ?>/announcements/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
select[multiple] { height: 100px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Create Announcement', 'Create a new organization-wide announcement', $content);
?>