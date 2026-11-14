<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('apprenticeships.edit');

$db = Database::getInstance();
$apprenticeship_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$apprenticeship_id) {
    header('Location: ' . BASE_URL . '/apprenticeships/index.php');
    exit;
}

// Get apprenticeship data
$sql = "SELECT a.*, 
               CONCAT(m.first_name, ' ', m.last_name) as apprentice_name
        FROM apprenticeships a
        LEFT JOIN members m ON a.apprentice_id = m.id
        WHERE a.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $apprenticeship_id);
$stmt->execute();
$apprenticeship = $stmt->get_result()->fetch_assoc();

if (!$apprenticeship) {
    header('Location: ' . BASE_URL . '/apprenticeships/index.php');
    exit;
}

// Get skill level options
$skill_levels = ['beginner', 'intermediate', 'advanced', 'expert'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $attendance_record = sanitize($_POST['attendance_record'] ?? '');
    $progress_notes = sanitize($_POST['progress_notes'] ?? '');
    $skill_level = sanitize($_POST['skill_level'] ?? '');
    $completion_verified = isset($_POST['completion_verified']) ? 1 : 0;
    
    // Update apprenticeship
    $sql = "UPDATE apprenticeships SET 
            attendance_record = ?, progress_notes = CONCAT(progress_notes, '\n', ?),
            completion_verified = ?
            WHERE id = ?";
    $stmt = $db->prepare($sql);
    $date_note = date('Y-m-d H:i') . ' - ' . $progress_notes;
    $stmt->bind_param("sssi", $attendance_record, $date_note, $completion_verified, $apprenticeship_id);
    $stmt->execute();
    
    // Update skill level in member_skills
    if ($skill_level) {
        $check = $db->prepare("SELECT id FROM member_skills WHERE member_id = ? AND skill_id = ?");
        $check->bind_param("ii", $apprenticeship['apprentice_id'], $apprenticeship['skill_id']);
        $check->execute();
        
        if ($check->get_result()->num_rows > 0) {
            $update = $db->prepare("UPDATE member_skills SET skill_level = ? WHERE member_id = ? AND skill_id = ?");
            $update->bind_param("sii", $skill_level, $apprenticeship['apprentice_id'], $apprenticeship['skill_id']);
            $update->execute();
        } else {
            $insert = $db->prepare("INSERT INTO member_skills (member_id, skill_id, skill_level) VALUES (?, ?, ?)");
            $insert->bind_param("iis", $apprenticeship['apprentice_id'], $apprenticeship['skill_id'], $skill_level);
            $insert->execute();
        }
    }
    
    // If completed, update status
    if ($completion_verified) {
        $status_sql = "UPDATE apprenticeships SET status = 'completed' WHERE id = ?";
        $status_stmt = $db->prepare($status_sql);
        $status_stmt->bind_param("i", $apprenticeship_id);
        $status_stmt->execute();
    }
    
    // Log audit
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                  VALUES (?, 'updated_apprenticeship_progress', 'apprenticeships', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $apprenticeship_id, json_encode(['progress' => $progress_notes]), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
    
    $_SESSION['flash_message'] = "Progress updated successfully!";
    $_SESSION['flash_type'] = 'success';
    
    header('Location: ' . BASE_URL . '/apprenticeships/view.php?id=' . $apprenticeship_id . '&tab=progress');
    exit;
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/apprenticeships/view.php?id=<?php echo $apprenticeship_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Apprenticeship
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-chart-line"></i> Update Progress</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($apprenticeship['apprentice_name']); ?> - <?php echo htmlspecialchars($apprenticeship['skill_name'] ?? ''); ?></p>
</div>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-group">
        <label class="form-label">Attendance Record</label>
        <input type="text" name="attendance_record" class="form-control" 
               value="<?php echo htmlspecialchars($apprenticeship['attendance_record'] ?? ''); ?>"
               placeholder="e.g., 90% attendance, 5 sessions attended">
    </div>
    
    <div class="form-group">
        <label class="form-label">Progress Notes *</label>
        <textarea name="progress_notes" rows="4" class="form-control" required 
                  placeholder="Describe the apprentice's progress..."></textarea>
    </div>
    
    <div class="form-group">
        <label class="form-label">Skill Level</label>
        <select name="skill_level" class="form-control">
            <option value="">Select Skill Level</option>
            <?php foreach ($skill_levels as $level): ?>
            <option value="<?php echo $level; ?>"><?php echo ucfirst($level); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="completion_verified" value="1">
            <span class="text-sm text-gray-700">Mark as <strong>Completed</strong> and Verified</span>
        </label>
        <p class="text-xs text-gray-500 mt-1">This will update the apprenticeship status to completed</p>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Progress
        </button>
        <a href="<?php echo BASE_URL; ?>/apprenticeships/view.php?id=<?php echo $apprenticeship_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
</style>

<?php
$content = ob_get_clean();
renderPage('Update Progress', 'Update apprenticeship progress', $content);
?>