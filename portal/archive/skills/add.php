<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();
$error = '';

// Get skill categories from database
$categories_result = $db->query("SELECT category_name FROM skill_categories WHERE is_active = 1 ORDER BY sort_order ASC, category_name ASC");
$categories = [];
while ($cat = $categories_result->fetch_assoc()) {
    $categories[] = $cat['category_name'];
}

// Fallback if no categories exist
if (empty($categories)) {
    $categories = ['Agriculture', 'Poultry', 'Construction', 'Digital', 'Handcrafts', 'Business', 'Finance', 'Marketing', 'Leadership', 'General'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $skill_name = sanitize($_POST['skill_name'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    if (empty($skill_name)) $errors[] = 'Skill name is required';
    if (empty($category)) $errors[] = 'Category is required';
    
    // Check duplicate
    if ($skill_name) {
        $check = $db->prepare("SELECT id FROM skills WHERE skill_name = ?");
        $check->bind_param("s", $skill_name);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Skill name already exists';
        }
    }
    
    if (empty($errors)) {
        $sql = "INSERT INTO skills (skill_name, category, is_active) VALUES (?, ?, ?)";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("ssi", $skill_name, $category, $is_active);
        
        if ($stmt->execute()) {
            $skill_id = $db->lastInsertId();
            
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_skill', 'skills', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $skill_id, json_encode(['skill_name' => $skill_name]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Skill <strong>$skill_name</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/skills/view.php?id=' . $skill_id);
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
        <a href="<?php echo BASE_URL; ?>/skills/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Create Skill</h1>
            <p class="text-gray-500 text-sm">Define a new skill for members</p>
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
            <label class="form-label">Skill Name *</label>
            <input type="text" name="skill_name" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['skill_name'] ?? ''); ?>" required>
            <p class="text-xs text-gray-500 mt-1">e.g., "Crop Farming", "Digital Literacy"</p>
        </div>
        <div class="form-group">
            <label class="form-label">Category *</label>
            <select name="category" class="form-control" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat; ?>" <?php echo ($_POST['category'] ?? '') === $cat ? 'selected' : ''; ?>>
                    <?php echo $cat; ?>
                </option>
                <?php endforeach; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">
                <a href="<?php echo BASE_URL; ?>/skills/categories.php" class="text-blue-600 hover:underline">Manage categories</a>
            </p>
        </div>
    </div>
    
    <div class="form-group">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" <?php echo isset($_POST['is_active']) || empty($_POST) ? 'checked' : ''; ?>>
            <span class="text-sm text-gray-700">Active</span>
        </label>
        <p class="text-xs text-gray-500 mt-1">Inactive skills will not appear in member skill selection</p>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Skill
        </button>
        <a href="<?php echo BASE_URL; ?>/skills/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Create Skill', 'Define a new skill for members', $content);
?>