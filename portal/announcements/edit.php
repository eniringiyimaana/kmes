<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('announcements.edit');

$db = Database::getInstance();
$announcement_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$announcement_id) {
    header('Location: ' . BASE_URL . '/announcements/index.php');
    exit;
}

// Get announcement data
$sql = "SELECT * FROM announcements WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $announcement_id);
$stmt->execute();
$announcement = $stmt->get_result()->fetch_assoc();

if (!$announcement) {
    header('Location: ' . BASE_URL . '/announcements/index.php');
    exit;
}

// Get announcement types
$announcement_types = ['general', 'urgent', 'event', 'policy', 'update'];

// Get priorities
$priorities = ['low', 'medium', 'high', 'urgent'];

// Get statuses
$statuses = ['draft', 'published', 'archived'];

// Get roles for targeting
$roles = $db->query("SELECT id, role_name FROM roles WHERE is_active = 1 ORDER BY role_name");
$current_target_roles = explode(',', $announcement['target_roles'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $title = sanitize($_POST['title'] ?? '');
    $content = sanitize($_POST['content'] ?? '');
    $announcement_type = sanitize($_POST['announcement_type'] ?? 'general');
    $target_roles = isset($_POST['target_roles']) ? implode(',', $_POST['target_roles']) : null;
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $status = sanitize($_POST['status'] ?? 'draft');
    
    $errors = [];
    if (empty($title)) $errors[] = 'Title is required';
    if (empty($content)) $errors[] = 'Content is required';
    if (empty($start_date)) $errors[] = 'Start date is required';
    
    if (empty($errors)) {
        $sql = "UPDATE announcements SET 
                title = ?, content = ?, announcement_type = ?, target_roles = ?,
                start_date = ?, end_date = ?, priority = ?, status = ?
                WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "ssssssssi",
            $title, $content, $announcement_type, $target_roles,
            $start_date, $end_date, $priority, $status,
            $announcement_id
        );
        
        if ($stmt->execute()) {
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'updated_announcement', 'announcements', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $announcement_id, json_encode(['title' => $title]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Announcement <strong>$title</strong> updated successfully!";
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

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/announcements/view.php?id=<?php echo $announcement_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Announcement</h1>
            <p class="text-gray-500 text-sm">Update announcement details</p>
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
               value="<?php echo htmlspecialchars($announcement['title']); ?>" required>
    </div>
    
    <div class="form-group">
        <label class="form-label">Content *</label>
        <textarea name="content" rows="6" class="form-control" required><?php echo htmlspecialchars($announcement['content']); ?></textarea>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Announcement Type</label>
            <select name="announcement_type" class="form-control">
                <?php foreach ($announcement_types as $type): ?>
                <option value="<?php echo $type; ?>" <?php echo $announcement['announcement_type'] === $type ? 'selected' : ''; ?>>
                    <?php echo ucfirst($type); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-control">
                <?php foreach ($priorities as $p): ?>
                <option value="<?php echo $p; ?>" <?php echo $announcement['priority'] === $p ? 'selected' : ''; ?>>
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
                   value="<?php echo htmlspecialchars($announcement['start_date']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">End Date</label>
            <input type="date" name="end_date" class="form-control" 
                   value="<?php echo htmlspecialchars($announcement['end_date']); ?>">
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Target Roles</label>
            <select name="target_roles[]" class="form-control" multiple>
                <option value="">All Roles</option>
                <?php while ($role = $roles->fetch_assoc()): ?>
                <option value="<?php echo $role['id']; ?>" 
                        <?php echo in_array($role['id'], $current_target_roles) ? 'selected' : ''; ?>>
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
                <option value="<?php echo $s; ?>" <?php echo $announcement['status'] === $s ? 'selected' : ''; ?>>
                    <?php echo ucfirst($s); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Announcement
        </button>
        <a href="<?php echo BASE_URL; ?>/announcements/view.php?id=<?php echo $announcement_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Edit Announcement', 'Update announcement details', $content);
?>