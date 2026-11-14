<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('meetings.edit');

$db = Database::getInstance();

$meeting_id = (int)($_GET['meeting_id'] ?? 0);
if (!$meeting_id) {
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

$meeting_stmt = $db->prepare("SELECT id, title, meeting_code FROM meetings WHERE id = ?");
$meeting_stmt->bind_param("i", $meeting_id);
$meeting_stmt->execute();
$meeting = $meeting_stmt->get_result()->fetch_assoc();
if (!$meeting) {
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $action = sanitize($_POST['action'] ?? '');

    if ($action === 'add') {
        $a_title = sanitize($_POST['title'] ?? '');
        $a_description_raw = sanitize($_POST['description'] ?? '');
        $a_description = ($a_description_raw !== '') ? $a_description_raw : null;
        $a_responsible = (int)($_POST['responsible_person_id'] ?? 0);
        $a_deadline = sanitize($_POST['deadline'] ?? '');
        $a_priority = sanitize($_POST['priority'] ?? 'medium');
        if (!in_array($a_priority, ['low','medium','high','critical'], true)) $a_priority = 'medium';
        $a_notes_raw = sanitize($_POST['notes'] ?? '');
        $a_notes = ($a_notes_raw !== '') ? $a_notes_raw : null;
        
        $errors = [];
        if (empty($a_title)) $errors[] = 'Title is required';
        if (!$a_responsible) $errors[] = 'Responsible person is required';
        if (empty($a_deadline)) $errors[] = 'Deadline is required';
        
        if (empty($errors)) {
            $created_by = $auth->getUserId();
            $stmt = $db->prepare("INSERT INTO action_items (meeting_id, title, description, responsible_person_id, deadline, priority, status, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?)");
            if ($stmt === false) {
                $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error;
                $_SESSION['flash_type'] = 'error';
            } else {
            $stmt->bind_param("ississsi", $meeting_id, $a_title, $a_description, $a_responsible, $a_deadline, $a_priority, $a_notes, $created_by);
            try {
            $stmt->execute();
            $stmt->close();
            
            $_SESSION['flash_message'] = 'Action item added successfully.';
            $_SESSION['flash_type'] = 'success';
            } catch (mysqli_sql_exception $e) {
                error_log("meetings/action_items add failed: " . $e->getMessage());
                $_SESSION['flash_message'] = 'Error adding action item: ' . $e->getMessage();
                $_SESSION['flash_type'] = 'error';
            }
            }
        } else {
            $_SESSION['flash_message'] = implode('<br>', $errors);
            $_SESSION['flash_type'] = 'error';
        }
        header('Location: ' . BASE_URL . '/meetings/action_items.php?meeting_id=' . $meeting_id);
        exit;
        
    } elseif ($action === 'edit') {
        $ai_id = (int)($_POST['action_item_id'] ?? 0);
        $a_title = sanitize($_POST['title'] ?? '');
        $a_description_raw = sanitize($_POST['description'] ?? '');
        $a_description = ($a_description_raw !== '') ? $a_description_raw : null;
        $a_responsible = (int)($_POST['responsible_person_id'] ?? 0);
        $a_deadline = sanitize($_POST['deadline'] ?? '');
        $a_priority = sanitize($_POST['priority'] ?? 'medium');
        if (!in_array($a_priority, ['low','medium','high','critical'], true)) $a_priority = 'medium';
        $a_status = sanitize($_POST['status'] ?? 'pending');
        if (!in_array($a_status, ['pending','in_progress','completed','overdue','cancelled'], true)) $a_status = 'pending';
        $a_completion_date = !empty($_POST['completion_date']) ? sanitize($_POST['completion_date']) : null;
        $a_notes_raw = sanitize($_POST['notes'] ?? '');
        $a_notes = ($a_notes_raw !== '') ? $a_notes_raw : null;
        
        if (empty($a_title)) {
            $_SESSION['flash_message'] = 'Title is required.';
            $_SESSION['flash_type'] = 'error';
            header('Location: ' . BASE_URL . '/meetings/action_items.php?meeting_id=' . $meeting_id . '&edit=' . $ai_id);
            exit;
        }
        
        $stmt = $db->prepare("UPDATE action_items SET title = ?, description = ?, responsible_person_id = ?, deadline = ?, priority = ?, status = ?, completion_date = ?, notes = ? WHERE id = ? AND meeting_id = ?");
        if ($stmt === false) {
            $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error;
            $_SESSION['flash_type'] = 'error';
        } else {
        $stmt->bind_param("ssississii", $a_title, $a_description, $a_responsible, $a_deadline, $a_priority, $a_status, $a_completion_date, $a_notes, $ai_id, $meeting_id);
        try {
        $stmt->execute();
        $stmt->close();
        
        $_SESSION['flash_message'] = 'Action item updated successfully.';
        $_SESSION['flash_type'] = 'success';
        } catch (mysqli_sql_exception $e) {
            error_log("meetings/action_items edit failed: " . $e->getMessage());
            $_SESSION['flash_message'] = 'Error updating action item: ' . $e->getMessage();
            $_SESSION['flash_type'] = 'error';
        }
        }
        header('Location: ' . BASE_URL . '/meetings/action_items.php?meeting_id=' . $meeting_id);
        exit;
        
    } elseif ($action === 'delete') {
        $ai_id = (int)($_POST['action_item_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM action_items WHERE id = ? AND meeting_id = ?");
        if ($stmt === false) {
            $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error;
            $_SESSION['flash_type'] = 'error';
        } else {
        $stmt->bind_param("ii", $ai_id, $meeting_id);
        try {
        $stmt->execute();
        $stmt->close();
        
        $_SESSION['flash_message'] = 'Action item deleted successfully.';
        $_SESSION['flash_type'] = 'success';
        } catch (mysqli_sql_exception $e) {
            error_log("meetings/action_items delete failed: " . $e->getMessage());
            $_SESSION['flash_message'] = 'Error deleting action item: ' . $e->getMessage();
            $_SESSION['flash_type'] = 'error';
        }
        }
        header('Location: ' . BASE_URL . '/meetings/action_items.php?meeting_id=' . $meeting_id);
        exit;
        
    } elseif ($action === 'update_status') {
        $ai_id = (int)($_POST['action_item_id'] ?? 0);
        $a_status = sanitize($_POST['status'] ?? 'pending');
        if (!in_array($a_status, ['pending','in_progress','completed','overdue','cancelled'], true)) $a_status = 'pending';
        
        $stmt = $db->prepare("UPDATE action_items SET status = ? WHERE id = ? AND meeting_id = ?");
        if ($stmt === false) {
            $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error;
            $_SESSION['flash_type'] = 'error';
        } else {
        $stmt->bind_param("sii", $a_status, $ai_id, $meeting_id);
        try {
        $stmt->execute();
        $stmt->close();
        
        $_SESSION['flash_message'] = 'Action item status updated.';
        $_SESSION['flash_type'] = 'success';
        } catch (mysqli_sql_exception $e) {
            error_log("meetings/action_items status failed: " . $e->getMessage());
            $_SESSION['flash_message'] = 'Error updating status: ' . $e->getMessage();
            $_SESSION['flash_type'] = 'error';
        }
        }
        header('Location: ' . BASE_URL . '/meetings/action_items.php?meeting_id=' . $meeting_id);
        exit;
    }
}

// Get action items with responsible person name
$ai_stmt = $db->prepare("SELECT ai.*, CONCAT(m.first_name, ' ', m.last_name) as responsible_name, m.member_number FROM action_items ai LEFT JOIN members m ON ai.responsible_person_id = m.id WHERE ai.meeting_id = ? ORDER BY CASE ai.priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 END ASC, ai.deadline ASC");
$ai_stmt->bind_param("i", $meeting_id);
$ai_stmt->execute();
$action_items_result = $ai_stmt->get_result();

$action_items = [];
while ($ai = $action_items_result->fetch_assoc()) {
    $action_items[] = $ai;
}

// Get members for dropdown
$members_result = $db->query("
    SELECT m.id, 
           CONCAT(m.first_name, ' ', m.last_name) as name, 
           m.member_number,
           m.status 
    FROM members m 
    WHERE m.status = 'active' 
    ORDER BY m.first_name, m.last_name
");

// Get edit item if requested
$edit_item = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_stmt = $db->prepare("SELECT ai.*, CONCAT(m.first_name, ' ', m.last_name) as responsible_name FROM action_items ai LEFT JOIN members m ON ai.responsible_person_id = m.id WHERE ai.id = ? AND ai.meeting_id = ?");
    $edit_stmt->bind_param("ii", $edit_id, $meeting_id);
    $edit_stmt->execute();
    $edit_item = $edit_stmt->get_result()->fetch_assoc();
}

$priorities = ['low', 'medium', 'high', 'critical'];
$statuses = ['pending', 'in_progress', 'completed', 'overdue', 'cancelled'];

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

// Start output buffering at the BEGINNING of HTML generation
ob_start();
?>

<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/meetings/view.php?id=<?php echo $meeting_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fa-solid fa-list-check"></i> Action Items
            </h1>
            <p class="text-gray-500 text-sm">
                <?php echo htmlspecialchars($meeting['meeting_code']); ?> - <?php echo htmlspecialchars($meeting['title']); ?>
            </p>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Edit Form -->
<?php if ($edit_item): ?>
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4">Edit Action Item</h2>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="action_item_id" value="<?php echo $edit_item['id']; ?>">
        
        <div class="form-group md:col-span-2">
            <label class="form-label">Title *</label>
            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($edit_item['title']); ?>" required>
        </div>
        
        <div class="form-group md:col-span-2">
            <label class="form-label">Description</label>
            <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($edit_item['description']); ?></textarea>
        </div>
        
        <div class="form-group">
            <label class="form-label">Responsible Person *</label>
            <select name="responsible_person_id" class="form-control" required>
                <option value="">-- Select Member --</option>
                <?php 
                $members_result->data_seek(0);
                while ($m = $members_result->fetch_assoc()): 
                ?>
                <option value="<?php echo $m['id']; ?>" <?php echo ($edit_item['responsible_person_id'] == $m['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($m['name'] . ' (#' . $m['member_number'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-control">
                <?php foreach ($priorities as $p): ?>
                <option value="<?php echo $p; ?>" <?php echo (($edit_item['priority'] ?? 'medium') === $p) ? 'selected' : ''; ?>>
                    <?php echo ucfirst($p); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Deadline *</label>
            <input type="date" name="deadline" class="form-control" value="<?php echo htmlspecialchars($edit_item['deadline']); ?>" required>
        </div>
        
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <?php foreach ($statuses as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo (($edit_item['status'] ?? 'pending') === $s) ? 'selected' : ''; ?>>
                    <?php echo ucfirst(str_replace('_', ' ', $s)); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Completion Date</label>
            <input type="date" name="completion_date" class="form-control" value="<?php echo htmlspecialchars($edit_item['completion_date'] ?? ''); ?>">
        </div>
        
        <div class="form-group md:col-span-2">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="2" class="form-control"><?php echo htmlspecialchars($edit_item['notes'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-group md:col-span-2 flex gap-3">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-save"></i> Update Action Item
            </button>
            <a href="<?php echo BASE_URL; ?>/meetings/action_items.php?meeting_id=<?php echo $meeting_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel Edit
            </a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Add Form -->
<?php if (!$edit_item): ?>
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4">Add Action Item</h2>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="add">
        
        <div class="form-group md:col-span-2">
            <label class="form-label">Title *</label>
            <input type="text" name="title" class="form-control" placeholder="Enter action item title..." required>
        </div>
        
        <div class="form-group md:col-span-2">
            <label class="form-label">Description</label>
            <textarea name="description" rows="3" class="form-control" placeholder="Enter description..."></textarea>
        </div>
        
        <div class="form-group">
            <label class="form-label">Responsible Person *</label>
            <select name="responsible_person_id" class="form-control" required>
                <option value="">-- Select Member --</option>
                <?php 
                $members_result->data_seek(0);
                while ($m = $members_result->fetch_assoc()): 
                ?>
                <option value="<?php echo $m['id']; ?>">
                    <?php echo htmlspecialchars($m['name'] . ' (#' . $m['member_number'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-control">
                <?php foreach ($priorities as $p): ?>
                <option value="<?php echo $p; ?>"><?php echo ucfirst($p); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Deadline *</label>
            <input type="date" name="deadline" class="form-control" required>
        </div>
        
        <div class="form-group md:col-span-2">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="2" class="form-control" placeholder="Additional notes..."></textarea>
        </div>
        
        <div class="form-group md:col-span-2">
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-plus"></i> Add Action Item
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Action Items List -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-800">
            <i class="fa-solid fa-list"></i> Action Items (<?php echo count($action_items); ?>)
        </h3>
        <?php if (!$edit_item): ?>
        <span class="text-sm text-gray-500">Use the form above to add new items</span>
        <?php endif; ?>
    </div>
    
    <?php if (empty($action_items)): ?>
    <p class="text-gray-500 text-center py-4">No action items created yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Responsible</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Deadline</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Priority</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($action_items as $ai): 
                    $priority_colors = ['low' => 'gray', 'medium' => 'blue', 'high' => 'orange', 'critical' => 'red'];
                    $is_completed = $ai['status'] === 'completed';
                ?>
                <tr class="<?php echo $is_completed ? 'opacity-60' : ''; ?>">
                    <td class="px-4 py-2">
                        <div class="font-medium text-gray-800 <?php echo $is_completed ? 'line-through' : ''; ?>">
                            <?php echo htmlspecialchars($ai['title']); ?>
                        </div>
                        <?php if ($ai['description']): ?>
                        <div class="text-xs text-gray-500"><?php echo htmlspecialchars(truncateText($ai['description'], 50)); ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-600">
                        <?php echo htmlspecialchars($ai['responsible_name'] ?? 'N/A'); ?>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-600">
                        <?php echo formatDate($ai['deadline']); ?>
                        <?php if ($ai['completion_date']): ?>
                        <span class="text-xs text-green-600 block">Done: <?php echo formatDate($ai['completion_date']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-2">
                        <span class="px-2 py-1 text-xs rounded-full bg-<?php echo $priority_colors[$ai['priority']] ?? 'gray'; ?>-100 text-<?php echo $priority_colors[$ai['priority']] ?? 'gray'; ?>-600">
                            <?php echo ucfirst($ai['priority']); ?>
                        </span>
                    </td>
                    <td class="px-4 py-2"><?php echo getStatusBadge($ai['status']); ?></td>
                    <td class="px-4 py-2">
                        <div class="flex gap-1 flex-wrap">
                            <a href="?meeting_id=<?php echo $meeting_id; ?>&edit=<?php echo $ai['id']; ?>" 
                               class="text-blue-600 hover:text-blue-800 text-sm" title="Edit">
                                <i class="fa-solid fa-pencil"></i>
                            </a>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this action item?')">
                                <?php echo CSRF::getTokenField(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="action_item_id" value="<?php echo $ai['id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm" title="Delete">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                            <form method="POST" class="inline">
                                <?php echo CSRF::getTokenField(); ?>
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="action_item_id" value="<?php echo $ai['id']; ?>">
                                <select name="status" class="text-xs border border-gray-300 rounded px-1 py-0.5" onchange="this.form.submit()">
                                    <?php foreach ($statuses as $s): ?>
                                    <option value="<?php echo $s; ?>" <?php echo $ai['status'] === $s ? 'selected' : ''; ?>>
                                        <?php echo ucfirst(str_replace('_', ' ', $s)); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; font-size: 0.95rem; background: white; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Action Items', 'Manage meeting action items for ' . htmlspecialchars($meeting['title']), $content);
?>