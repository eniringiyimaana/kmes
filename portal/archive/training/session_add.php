<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('training.create');

$db = Database::getInstance();
$course_id = (int)($_GET['course_id'] ?? 0);
$error = '';
$success = '';

if (!$course_id) {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

// Get course info
$course_sql = "SELECT id, course_name, course_code FROM training_courses WHERE id = ?";
$course_stmt = $db->prepare($course_sql);
$course_stmt->bind_param("i", $course_id);
$course_stmt->execute();
$course = $course_stmt->get_result()->fetch_assoc();

if (!$course) {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $session_code = sanitize($_POST['session_code'] ?? '');
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 0);
    $trainer_name = sanitize($_POST['trainer_name'] ?? '');
    $trainer_contact = sanitize($_POST['trainer_contact'] ?? '');
    $status = sanitize($_POST['status'] ?? 'scheduled');
    $notes = sanitize($_POST['notes'] ?? '');
    
    $errors = [];
    if (empty($session_code)) $errors[] = 'Session code is required';
    if (empty($start_date)) $errors[] = 'Start date is required';
    if (empty($end_date)) $errors[] = 'End date is required';
    
    if (empty($errors)) {
        $sql = "INSERT INTO training_sessions (course_id, session_code, start_date, end_date, location, capacity, trainer_name, trainer_contact, status, notes, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("issssissssi", $course_id, $session_code, $start_date, $end_date, $location, $capacity, $trainer_name, $trainer_contact, $status, $notes, $auth->getUserId());
        
        if ($stmt->execute()) {
            $session_id = $db->lastInsertId();
            
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_training_session', 'training', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $session_id, json_encode(['session_code' => $session_code]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Session <strong>$session_code</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            header('Location: ' . BASE_URL . '/training/session_view.php?id=' . $session_id);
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

// Generate session code if not provided
if (!isset($_POST['session_code'])) {
    $year = date('Y');
    $count_result = $db->query("SELECT COUNT(*) as count FROM training_sessions WHERE session_code LIKE 'SESS-$year%'");
    $count = $count_result->fetch_assoc()['count'] + 1;
    $session_code = 'SESS-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
} else {
    $session_code = $_POST['session_code'];
}

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/training/view.php?id=<?php echo $course_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Add Training Session</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($course['course_code']); ?> - <?php echo htmlspecialchars($course['course_name']); ?></p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Session Code *</label>
            <input type="text" name="session_code" class="form-control" 
                   value="<?php echo htmlspecialchars($session_code); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Capacity</label>
            <input type="number" name="capacity" class="form-control" min="0"
                   value="<?php echo htmlspecialchars($_POST['capacity'] ?? 0); ?>">
            <p class="text-xs text-gray-500 mt-1">0 = unlimited</p>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Start Date *</label>
            <input type="date" name="start_date" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['start_date'] ?? date('Y-m-d')); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">End Date *</label>
            <input type="date" name="end_date" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['end_date'] ?? date('Y-m-d', strtotime('+7 days'))); ?>" required>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Location</label>
        <input type="text" name="location" class="form-control"
               value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>">
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Trainer Name</label>
            <input type="text" name="trainer_name" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['trainer_name'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Trainer Contact</label>
            <input type="text" name="trainer_contact" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['trainer_contact'] ?? ''); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
            <option value="scheduled" <?php echo ($_POST['status'] ?? '') === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
            <option value="ongoing" <?php echo ($_POST['status'] ?? '') === 'ongoing' ? 'selected' : ''; ?>>Ongoing</option>
            <option value="completed" <?php echo ($_POST['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="cancelled" <?php echo ($_POST['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
        </select>
    </div>
    
    <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Session
        </button>
        <a href="<?php echo BASE_URL; ?>/training/view.php?id=<?php echo $course_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php
$content = ob_get_clean();
renderPage('Add Training Session', 'Add a new training session', $content);
?>