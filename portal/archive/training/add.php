<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('training.create');

$db = Database::getInstance();
$error = '';
$success = '';

// Get categories for dropdown
$categories = ['Agriculture', 'Poultry', 'Construction', 'Digital', 'Handcrafts', 'Business', 'Finance', 'Marketing', 'Leadership', 'General'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $course_code = sanitize($_POST['course_code'] ?? '');
    $course_name = sanitize($_POST['course_name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $duration_hours = (int)($_POST['duration_hours'] ?? 0);
    $category = sanitize($_POST['category'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    if (empty($course_code)) $errors[] = 'Course code is required';
    if (empty($course_name)) $errors[] = 'Course name is required';
    
    // Check duplicate code
    if ($course_code) {
        $check_sql = "SELECT id FROM training_courses WHERE course_code = ?";
        $check_stmt = $db->prepare($check_sql);
        $check_stmt->bind_param("s", $course_code);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $errors[] = 'Course code already exists';
        }
    }
    
    if (empty($errors)) {
        $sql = "INSERT INTO training_courses (course_code, course_name, description, duration_hours, category, is_active, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("sssissi", $course_code, $course_name, $description, $duration_hours, $category, $is_active, $auth->getUserId());
        
        if ($stmt->execute()) {
            $course_id = $db->lastInsertId();
            
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_training_course', 'training', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $course_id, json_encode(['course_code' => $course_code, 'course_name' => $course_name]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Course <strong>$course_code</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            header('Location: ' . BASE_URL . '/training/view.php?id=' . $course_id);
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
        <a href="<?php echo BASE_URL; ?>/training/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Create Training Course</h1>
            <p class="text-gray-500 text-sm">Add a new training course to the system</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Course Code *</label>
            <input type="text" name="course_code" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['course_code'] ?? ''); ?>" required>
            <p class="text-xs text-gray-500 mt-1">e.g., TRAIN-001, AGR-2024</p>
        </div>
        <div class="form-group">
            <label class="form-label">Course Name *</label>
            <input type="text" name="course_name" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['course_name'] ?? ''); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category" class="form-control">
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat; ?>" <?php echo ($_POST['category'] ?? '') === $cat ? 'selected' : ''; ?>>
                    <?php echo $cat; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Duration (Hours)</label>
            <input type="number" name="duration_hours" class="form-control" min="0"
                   value="<?php echo htmlspecialchars($_POST['duration_hours'] ?? 0); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="4" class="form-control"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" <?php echo isset($_POST['is_active']) || empty($_POST) ? 'checked' : ''; ?>>
            <span class="text-sm text-gray-700">Active</span>
        </label>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Course
        </button>
        <a href="<?php echo BASE_URL; ?>/training/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php
$content = ob_get_clean();
renderPage('Create Training Course', 'Add a new training course', $content);
?>