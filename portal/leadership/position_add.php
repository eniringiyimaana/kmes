<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('leadership.create');

$db = Database::getInstance();
$error = '';

$levels = ['executive', 'senior', 'mid', 'junior'];
$categories = ['governance', 'finance', 'membership', 'enterprise', 'projects', 'training', 'communications', 'procurement', 'operations', 'audit', 'general'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $position_key = sanitize(strtolower(str_replace(' ', '_', $_POST['position_key'] ?? '')));
    $position_name = sanitize($_POST['position_name'] ?? '');
    $position_level = sanitize($_POST['position_level'] ?? 'mid');
    $category = sanitize($_POST['category'] ?? 'general');
    $description = sanitize($_POST['description'] ?? '');
    $responsibilities = sanitize($_POST['responsibilities'] ?? '');
    $qualifications = sanitize($_POST['qualifications'] ?? '');
    $is_elected = isset($_POST['is_elected']) ? 1 : 0;
    $term_years = (int)($_POST['term_years'] ?? 1);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    
    $errors = [];
    if (empty($position_key)) $errors[] = 'Position key is required';
    if (empty($position_name)) $errors[] = 'Position name is required';
    
    // Check duplicates
    if ($position_key) {
        $check = $db->prepare("SELECT id FROM leadership_positions WHERE position_key = ?");
        $check->bind_param("s", $position_key);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Position key already exists';
        }
    }
    if ($position_name) {
        $check = $db->prepare("SELECT id FROM leadership_positions WHERE position_name = ?");
        $check->bind_param("s", $position_name);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Position name already exists';
        }
    }
    
    if (empty($errors)) {
        $sql = "INSERT INTO leadership_positions (
            position_key, position_name, position_level, category,
            description, responsibilities, qualifications,
            is_elected, term_years, is_active, sort_order, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $created_by = $auth->getUserId();
        $stmt->bind_param(
            "sssssssiiiii",
            $position_key, $position_name, $position_level, $category,
            $description, $responsibilities, $qualifications,
            $is_elected, $term_years, $is_active, $sort_order,
            $created_by
        );
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Position <strong>$position_name</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/leadership/positions.php');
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
        <a href="<?php echo BASE_URL; ?>/leadership/positions.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Create Leadership Position</h1>
            <p class="text-gray-500 text-sm">Define a new leadership position</p>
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
            <label class="form-label">Position Key *</label>
            <input type="text" name="position_key" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['position_key'] ?? ''); ?>" required>
            <p class="text-xs text-gray-500 mt-1">e.g., "chairperson", "treasurer"</p>
        </div>
        <div class="form-group">
            <label class="form-label">Position Name *</label>
            <input type="text" name="position_name" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['position_name'] ?? ''); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Level</label>
            <select name="position_level" class="form-control">
                <?php foreach ($levels as $l): ?>
                <option value="<?php echo $l; ?>" <?php echo ($_POST['position_level'] ?? '') === $l ? 'selected' : ''; ?>>
                    <?php echo ucfirst($l); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category" class="form-control">
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat; ?>" <?php echo ($_POST['category'] ?? '') === $cat ? 'selected' : ''; ?>>
                    <?php echo ucfirst($cat); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Term (Years)</label>
            <input type="number" name="term_years" class="form-control" min="1"
                   value="<?php echo htmlspecialchars($_POST['term_years'] ?? 1); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Sort Order</label>
            <input type="number" name="sort_order" class="form-control" min="0"
                   value="<?php echo htmlspecialchars($_POST['sort_order'] ?? 0); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="flex items-center gap-4">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_elected" value="1" <?php echo isset($_POST['is_elected']) ? 'checked' : ''; ?>>
                <span class="text-sm text-gray-700">Elected Position</span>
            </label>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_active" value="1" <?php echo isset($_POST['is_active']) || empty($_POST) ? 'checked' : ''; ?>>
                <span class="text-sm text-gray-700">Active</span>
            </label>
        </label>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="2" class="form-control"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="form-label">Responsibilities</label>
        <textarea name="responsibilities" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['responsibilities'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="form-label">Qualifications</label>
        <textarea name="qualifications" rows="2" class="form-control"><?php echo htmlspecialchars($_POST['qualifications'] ?? ''); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Position
        </button>
        <a href="<?php echo BASE_URL; ?>/leadership/positions.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Create Leadership Position', 'Define a new leadership position', $content);
?>