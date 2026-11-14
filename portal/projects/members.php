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

// Get current members
$current_members = $db->query("
    SELECT pm.*, CONCAT(m.first_name, ' ', m.last_name) as member_name, m.member_number
    FROM project_members pm
    LEFT JOIN members m ON pm.member_id = m.id
    WHERE pm.project_id = $project_id AND pm.is_active = 1
    ORDER BY pm.start_date DESC
");

// Get available members (not in project)
$available_members = $db->query("
    SELECT id, member_number, CONCAT(first_name, ' ', last_name) as name
    FROM members
    WHERE status = 'active'
    AND id NOT IN (SELECT member_id FROM project_members WHERE project_id = $project_id AND is_active = 1)
    ORDER BY first_name
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $member_id = (int)($_POST['member_id'] ?? 0);
        $role = sanitize($_POST['role'] ?? 'member');
        $start_date = sanitize($_POST['start_date'] ?? date('Y-m-d'));
        $end_date = sanitize($_POST['end_date'] ?? '');
        
        if ($member_id) {
            $stmt = $db->prepare("INSERT INTO project_members (project_id, member_id, role, start_date, end_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iisss", $project_id, $member_id, $role, $start_date, $end_date);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Member added to project successfully!";
            $_SESSION['flash_type'] = 'success';
        }
    } elseif ($action === 'remove') {
        $member_id = (int)($_POST['member_id'] ?? 0);
        
        if ($member_id) {
            $stmt = $db->prepare("UPDATE project_members SET is_active = 0 WHERE project_id = ? AND member_id = ?");
            $stmt->bind_param("ii", $project_id, $member_id);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Member removed from project.";
            $_SESSION['flash_type'] = 'success';
        }
    }
    
    header('Location: ' . BASE_URL . '/projects/members.php?project_id=' . $project_id);
    exit;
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
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-users"></i> Manage Project Members</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($project['project_code']); ?> - <?php echo htmlspecialchars($project['project_name']); ?></p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Add Member -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-user-plus"></i> Add Member</h2>
        
        <?php if ($available_members->num_rows === 0): ?>
        <p class="text-gray-500">No available members to add. All active members are already in this project.</p>
        <?php else: ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label class="form-label">Select Member</label>
                <select name="member_id" class="form-control" required>
                    <option value="">Select Member</option>
                    <?php while ($m = $available_members->fetch_assoc()): ?>
                    <option value="<?php echo $m['id']; ?>">
                        <?php echo htmlspecialchars($m['name'] . ' (#' . $m['member_number'] . ')'); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control">
                        <option value="member">Member</option>
                        <option value="manager">Manager</option>
                        <option value="supervisor">Supervisor</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control">
                <p class="text-xs text-gray-500 mt-1">Leave empty if ongoing</p>
            </div>
            
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-user-plus"></i> Add Member
            </button>
        </form>
        <?php endif; ?>
    </div>
    
    <!-- Current Members -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-users"></i> Current Members (<?php echo $current_members->num_rows; ?>)</h2>
        
        <?php if ($current_members->num_rows === 0): ?>
        <p class="text-gray-500">No members in this project yet.</p>
        <?php else: ?>
        <?php while ($member = $current_members->fetch_assoc()): ?>
        <div class="border-b border-gray-100 py-3">
            <div class="flex items-start justify-between">
                <div>
                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($member['member_name']); ?></p>
                    <p class="text-sm text-gray-500">#<?php echo htmlspecialchars($member['member_number']); ?> • <?php echo ucfirst(htmlspecialchars($member['role'])); ?></p>
                    <p class="text-xs text-gray-400">Started: <?php echo formatDate($member['start_date']); ?>
                    <?php if ($member['end_date']): ?> • Ended: <?php echo formatDate($member['end_date']); ?><?php endif; ?></p>
                </div>
                <form method="POST" onsubmit="return confirm('Remove this member from the project?')">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="member_id" value="<?php echo $member['member_id']; ?>">
                    <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </form>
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

<?php
$content = ob_get_clean();
renderPage('Project Members', 'Manage project members', $content);
?>