<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('projects.edit');

$db = Database::getInstance();
$project_id = (int)($_GET['project_id'] ?? 0);
$error = '';

if (!$project_id) {
    header('Location: ' . BASE_URL . '/projects/index.php');
    exit;
}

// Get project info
$project = $db->query("SELECT id, project_name, project_code FROM projects WHERE id = $project_id")->fetch_assoc();

if (!$project) {
    header('Location: ' . BASE_URL . '/projects/index.php');
    exit;
}

// Get existing activities
$activities = $db->query("SELECT * FROM project_activities WHERE project_id = $project_id ORDER BY start_date ASC");

$statuses = ['planned', 'in_progress', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $activity_name = sanitize($_POST['activity_name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $start_date = sanitize($_POST['start_date'] ?? '');
        $end_date = sanitize($_POST['end_date'] ?? '');
        $status = sanitize($_POST['status'] ?? 'planned');
        $progress_percentage = (int)($_POST['progress_percentage'] ?? 0);
        $notes = sanitize($_POST['notes'] ?? '');
        
        $errors = [];
        if (empty($activity_name)) $errors[] = 'Activity name is required';
        if (empty($start_date)) $errors[] = 'Start date is required';
        
        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO project_activities (project_id, activity_name, description, start_date, end_date, status, progress_percentage, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssssis", $project_id, $activity_name, $description, $start_date, $end_date, $status, $progress_percentage, $notes);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Activity added successfully!";
            $_SESSION['flash_type'] = 'success';
            
            // Update project progress
            updateProjectProgress($project_id);
            
            header('Location: ' . BASE_URL . '/projects/activities.php?project_id=' . $project_id);
            exit;
        } else {
            $error = implode('<br>', $errors);
        }
    } elseif ($action === 'delete') {
        $activity_id = (int)($_POST['activity_id'] ?? 0);
        if ($activity_id) {
            $stmt = $db->prepare("DELETE FROM project_activities WHERE id = ? AND project_id = ?");
            $stmt->bind_param("ii", $activity_id, $project_id);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Activity deleted successfully!";
            $_SESSION['flash_type'] = 'success';
            
            updateProjectProgress($project_id);
            
            header('Location: ' . BASE_URL . '/projects/activities.php?project_id=' . $project_id);
            exit;
        }
    } elseif ($action === 'update_status') {
        $activity_id = (int)($_POST['activity_id'] ?? 0);
        $status = sanitize($_POST['status'] ?? 'planned');
        $progress = (int)($_POST['progress'] ?? 0);
        
        if ($activity_id) {
            $stmt = $db->prepare("UPDATE project_activities SET status = ?, progress_percentage = ? WHERE id = ? AND project_id = ?");
            $stmt->bind_param("siii", $status, $progress, $activity_id, $project_id);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Activity updated successfully!";
            $_SESSION['flash_type'] = 'success';
            
            updateProjectProgress($project_id);
            
            header('Location: ' . BASE_URL . '/projects/activities.php?project_id=' . $project_id);
            exit;
        }
    }
}

function updateProjectProgress($project_id) {
    $db = Database::getInstance();
    $avg = $db->query("SELECT AVG(progress_percentage) as avg_progress FROM project_activities WHERE project_id = $project_id");
    $row = $avg->fetch_assoc();
    $progress = round($row['avg_progress'] ?? 0);
    
    $stmt = $db->prepare("UPDATE projects SET progress_percentage = ? WHERE id = ?");
    $stmt->bind_param("ii", $progress, $project_id);
    $stmt->execute();
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/projects/view.php?id=<?php echo $project_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Project
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-tasks"></i> Manage Activities</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($project['project_code']); ?> - <?php echo htmlspecialchars($project['project_name']); ?></p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Add Activity -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-plus-circle"></i> Add Activity</h2>
        
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label class="form-label">Activity Name *</label>
                <input type="text" name="activity_name" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" rows="2" class="form-control"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Start Date *</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <?php foreach ($statuses as $s): ?>
                        <option value="<?php echo $s; ?>"><?php echo ucfirst(str_replace('_', ' ', $s)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Progress (%)</label>
                    <input type="number" name="progress_percentage" class="form-control" min="0" max="100" value="0">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Notes</label>
                <textarea name="notes" rows="2" class="form-control"></textarea>
            </div>
            
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-save"></i> Add Activity
            </button>
        </form>
    </div>
    
    <!-- Activities List -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-list"></i> Activities (<?php echo $activities->num_rows; ?>)</h2>
        
        <?php if ($activities->num_rows === 0): ?>
        <p class="text-gray-500">No activities added yet.</p>
        <?php else: ?>
        <?php while ($act = $activities->fetch_assoc()): ?>
        <div class="border-b border-gray-100 py-3">
            <div class="flex items-start justify-between">
                <div class="flex-1">
                    <div class="flex items-center gap-2">
                        <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($act['activity_name']); ?></h4>
                        <?php echo getStatusBadge($act['status']); ?>
                    </div>
                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($act['description'] ?? ''); ?></p>
                    <div class="flex flex-wrap gap-3 text-xs text-gray-500 mt-1">
                        <span>Start: <?php echo formatDate($act['start_date']); ?></span>
                        <?php if ($act['end_date']): ?>
                        <span>End: <?php echo formatDate($act['end_date']); ?></span>
                        <?php endif; ?>
                        <span>Progress: <?php echo $act['progress_percentage']; ?>%</span>
                    </div>
                    <?php if ($act['notes']): ?>
                    <p class="text-xs text-gray-400 mt-1"><?php echo htmlspecialchars($act['notes']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="flex gap-2 flex-shrink-0">
                    <button onclick="updateActivity(<?php echo $act['id']; ?>, '<?php echo $act['status']; ?>', <?php echo $act['progress_percentage']; ?>)" 
                            class="text-blue-600 hover:text-blue-800 text-sm">
                        <i class="fa-solid fa-pencil"></i>
                    </button>
                    <form method="POST" onsubmit="return confirm('Delete this activity?')">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="activity_id" value="<?php echo $act['id']; ?>">
                        <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        <?php endif; ?>
    </div>
</div>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
</style>

<script>
function updateActivity(id, currentStatus, currentProgress) {
    const statuses = ['planned', 'in_progress', 'completed', 'cancelled'];
    const newStatus = prompt('Enter new status (planned, in_progress, completed, cancelled):', currentStatus);
    if (newStatus && statuses.includes(newStatus)) {
        const newProgress = prompt('Enter progress percentage (0-100):', currentProgress);
        if (newProgress !== null && !isNaN(newProgress) && newProgress >= 0 && newProgress <= 100) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="activity_id" value="${id}">
                <input type="hidden" name="status" value="${newStatus}">
                <input type="hidden" name="progress" value="${newProgress}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
}
</script>

<?php
$content = ob_get_clean();
renderPage('Project Activities', 'Manage project activities', $content);
?>