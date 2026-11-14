<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('apprenticeships.create');

$db = Database::getInstance();
$error = '';

// Get apprentices (members)
$apprentices = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, member_number FROM members WHERE status = 'active' ORDER BY first_name");

// Get mentors (members)
$mentors = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name FROM members WHERE status = 'active' ORDER BY first_name");

// Get skills
$skills = $db->query("SELECT id, skill_name, category FROM skills WHERE is_active = 1 ORDER BY category, skill_name");

// Statuses
$statuses = ['active', 'completed', 'withdrawn', 'suspended'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $apprentice_id = (int)($_POST['apprentice_id'] ?? 0);
    $mentor_id = (int)($_POST['mentor_id'] ?? 0) ?: null;
    $skill_id = (int)($_POST['skill_id'] ?? 0);
    $organization_name = sanitize($_POST['organization_name'] ?? '');
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');
    $attendance_record = sanitize($_POST['attendance_record'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    $errors = [];
    if (!$apprentice_id) $errors[] = 'Please select an apprentice';
    if (!$skill_id) $errors[] = 'Please select a skill';
    if (empty($start_date)) $errors[] = 'Start date is required';
    
    if (empty($errors)) {
        $sql = "INSERT INTO apprenticeships (
            apprentice_id, mentor_id, skill_id, organization_name, 
            start_date, end_date, status, attendance_record, progress_notes, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "iiissssssi",
            $apprentice_id, $mentor_id, $skill_id, $organization_name,
            $start_date, $end_date, $status, $attendance_record, $notes,
            $auth->getUserId()
        );
        
        if ($stmt->execute()) {
            $apprenticeship_id = $db->lastInsertId();
            
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_apprenticeship', 'apprenticeships', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $apprenticeship_id, json_encode(['apprentice_id' => $apprentice_id]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Apprenticeship created successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/apprenticeships/view.php?id=' . $apprenticeship_id);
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
        <a href="<?php echo BASE_URL; ?>/apprenticeships/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-user-graduate"></i> Create Apprenticeship</h1>
            <p class="text-gray-500 text-sm">Register a new apprenticeship program</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Apprenticeship Details</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Apprentice *</label>
            <select name="apprentice_id" class="form-control" required>
                <option value="">Select Apprentice</option>
                <?php while ($a = $apprentices->fetch_assoc()): ?>
                <option value="<?php echo $a['id']; ?>" <?php echo ((int)($_POST['apprentice_id'] ?? 0)) === $a['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($a['name'] . ' (#' . $a['member_number'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Mentor</label>
            <select name="mentor_id" class="form-control">
                <option value="0">Select Mentor</option>
                <?php while ($m = $mentors->fetch_assoc()): ?>
                <option value="<?php echo $m['id']; ?>" <?php echo ((int)($_POST['mentor_id'] ?? 0)) === $m['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($m['name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Skill *</label>
            <select name="skill_id" class="form-control" required>
                <option value="">Select Skill</option>
                <?php while ($s = $skills->fetch_assoc()): ?>
                <option value="<?php echo $s['id']; ?>" <?php echo ((int)($_POST['skill_id'] ?? 0)) === $s['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($s['skill_name'] . ' (' . $s['category'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Organization</label>
            <input type="text" name="organization_name" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['organization_name'] ?? ''); ?>">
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
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <?php foreach ($statuses as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo ($_POST['status'] ?? '') === $s ? 'selected' : ''; ?>>
                    <?php echo ucfirst($s); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Attendance Record</label>
            <input type="text" name="attendance_record" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['attendance_record'] ?? ''); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Progress Notes</label>
        <textarea name="notes" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Apprenticeship
        </button>
        <a href="<?php echo BASE_URL; ?>/apprenticeships/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Create Apprenticeship', 'Register a new apprenticeship program', $content);
?>