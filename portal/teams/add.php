<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('teams.create');

$db = Database::getInstance();
$error = '';

// Get team types from database
$team_types = $db->query("SELECT type_key, type_name, icon, color FROM team_types WHERE is_active = 1 ORDER BY sort_order ASC, type_name ASC");

// Get members for team leader dropdown
$members = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name FROM members WHERE status = 'active' ORDER BY first_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $team_name = sanitize($_POST['team_name'] ?? '');
    $team_type = sanitize($_POST['team_type'] ?? '');
    $team_leader_id = (int)($_POST['team_leader_id'] ?? 0) ?: null;
    $description = sanitize($_POST['description'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');
    
    $errors = [];
    if (empty($team_name)) $errors[] = 'Team name is required';
    if (empty($team_type)) $errors[] = 'Team type is required';
    
    // Check for duplicate name
    if ($team_name) {
        $check = $db->prepare("SELECT id FROM teams WHERE team_name = ?");
        $check->bind_param("s", $team_name);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Team name already exists';
        }
    }
    
    if (empty($errors)) {
        $sql = "INSERT INTO teams (team_name, team_type, team_leader_id, description, status, created_by) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $created_by = $auth->getUserId();
        $stmt->bind_param("ssissi", $team_name, $team_type, $team_leader_id, $description, $status, $created_by);
        
        if ($stmt->execute()) {
            $team_id = $db->lastInsertId();
            
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_team', 'teams', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_user_id = $auth->getUserId();
            $audit_values = json_encode(['team_name' => $team_name]);
            $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $audit_stmt->bind_param("iiss", $audit_user_id, $team_id, $audit_values, $audit_ip);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Team <strong>$team_name</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/teams/view.php?id=' . $team_id);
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
        <a href="<?php echo BASE_URL; ?>/teams/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-users"></i> Create Team</h1>
            <p class="text-gray-500 text-sm">Create a new work team</p>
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
            <label class="form-label">Team Name *</label>
            <input type="text" name="team_name" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['team_name'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Team Type *</label>
            <select name="team_type" class="form-control" required>
                <option value="">Select Type</option>
                <?php while ($tt = $team_types->fetch_assoc()): ?>
                <option value="<?php echo htmlspecialchars($tt['type_key']); ?>" 
                        <?php echo ($_POST['team_type'] ?? '') === $tt['type_key'] ? 'selected' : ''; ?>>
                    <i class="fa-solid <?php echo htmlspecialchars($tt['icon'] ?? 'fa-users'); ?>"></i>
                    <?php echo htmlspecialchars($tt['type_name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">
                <a href="<?php echo BASE_URL; ?>/teams/team_types.php" class="text-blue-600 hover:underline">Manage team types</a>
            </p>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Team Leader</label>
        <select name="team_leader_id" class="form-control">
            <option value="0">Select Team Leader</option>
            <?php while ($m = $members->fetch_assoc()): ?>
            <option value="<?php echo $m['id']; ?>" <?php echo ((int)($_POST['team_leader_id'] ?? 0)) === $m['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($m['name']); ?>
            </option>
            <?php endwhile; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
            <option value="active" <?php echo ($_POST['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo ($_POST['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Team
        </button>
        <a href="<?php echo BASE_URL; ?>/teams/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Create Team', 'Create a new work team', $content);
?>