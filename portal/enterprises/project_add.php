<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('enterprises.create');

$db = Database::getInstance();
$enterprise_id = (int)($_GET['enterprise_id'] ?? 0);
$error = '';
$success = '';

if (!$enterprise_id) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Get enterprise info
$enterprise_sql = "SELECT id, enterprise_name, enterprise_number FROM enterprises WHERE id = ?";
$enterprise_stmt = $db->prepare($enterprise_sql);
$enterprise_stmt->bind_param("i", $enterprise_id);
$enterprise_stmt->execute();
$enterprise = $enterprise_stmt->get_result()->fetch_assoc();

if (!$enterprise) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// ============================================================
// LOAD PROJECT TYPES FROM DATABASE
// ============================================================
$project_types = [];
$type_check = $db->query("SHOW TABLES LIKE 'project_types'");
if ($type_check && $type_check->num_rows > 0) {
    $types_sql = "SELECT pt.type_key, pt.type_name, pt.icon, pt.category, ec.category_name as category_display
                  FROM project_types pt
                  LEFT JOIN enterprise_categories ec ON pt.category = ec.category_key
                  WHERE pt.is_active = 1 
                  ORDER BY pt.sort_order ASC, pt.type_name ASC";
    $types_result = $db->query($types_sql);
    while ($row = $types_result->fetch_assoc()) {
        $project_types[] = $row;
    }
}

// If no types in database, show a message
if (empty($project_types)) {
    $error = 'No project types found. Please add project types first.';
}

// Get categories for color mapping
$categories_map = [];
$cat_sql = "SELECT category_key, color FROM enterprise_categories WHERE is_active = 1";
$cat_result = $db->query($cat_sql);
while ($cat = $cat_result->fetch_assoc()) {
    $categories_map[$cat['category_key']] = $cat['color'];
}

// Get POST values
$post_project_name = $_POST['project_name'] ?? '';
$post_project_type = $_POST['project_type'] ?? '';
$post_description = $_POST['description'] ?? '';
$post_status = $_POST['status'] ?? 'planned';
$post_start_date = $_POST['start_date'] ?? '';
$post_end_date = $_POST['end_date'] ?? '';
$post_budget = $_POST['budget'] ?? 0;
$post_notes = $_POST['notes'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if ($csrf_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $project_name = trim($_POST['project_name'] ?? '');
    $project_type = trim($_POST['project_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = trim($_POST['status'] ?? 'planned');
    $start_date = trim($_POST['start_date'] ?? '');
    $end_date = trim($_POST['end_date'] ?? '');
    $budget = (float)($_POST['budget'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    
    $errors = [];
    if (empty($project_name)) $errors[] = 'Project name is required';
    if (empty($project_type)) $errors[] = 'Project type is required';
    
    // Collect type-specific data
    $project_data = [];
    if (!empty($project_type)) {
        $possible_fields = ['crop_type', 'land_size', 'planting_date', 'expected_harvest',
                           'breed_type', 'total_birds', 'acquisition_cost',
                           'product_type', 'materials_cost', 'production_capacity',
                           'service_type', 'tools_required',
                           'construction_type', 'location', 'estimated_duration',
                           'other_type'];
        
        foreach ($possible_fields as $field) {
            if (isset($_POST[$field]) && !empty($_POST[$field])) {
                $project_data[$field] = trim($_POST[$field]);
            }
        }
    }
    
    if (empty($errors)) {
        $project_data_json = json_encode($project_data);
        
        $sql = "INSERT INTO enterprise_projects (
            enterprise_id, project_name, project_type, description, status,
            start_date, end_date, budget, project_data, notes, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $created_by = $auth->getUserId();
        
        $stmt->bind_param(
            "issssssdssi",
            $enterprise_id,
            $project_name,
            $project_type,
            $description,
            $status,
            $start_date,
            $end_date,
            $budget,
            $project_data_json,
            $notes,
            $created_by
        );
        
        if ($stmt->execute()) {
            $project_id = $db->lastInsertId();
            
            $_SESSION['flash_message'] = "Project <strong>$project_name</strong> added successfully!";
            $_SESSION['flash_type'] = 'success';
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            header('Location: ' . BASE_URL . '/enterprises/view.php?id=' . $enterprise_id . '&tab=projects');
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
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $enterprise_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Enterprise
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Add Project</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($enterprise['enterprise_number']); ?> - <?php echo htmlspecialchars($enterprise['enterprise_name']); ?></p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (empty($project_types)): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-lg mb-4">
    <i class="fa-solid fa-triangle-exclamation mr-2"></i>
    No project types found. Please <a href="<?php echo BASE_URL; ?>/enterprises/types.php" class="text-blue-600 hover:underline">add project types</a> first.
</div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Project Name *</label>
            <input type="text" name="project_name" class="form-control"
                   value="<?php echo htmlspecialchars($post_project_name); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Project Type *</label>
            <select name="project_type" id="projectType" class="form-control" required>
                <option value="">-- Select Type --</option>
                <?php foreach ($project_types as $type): 
                    $color = $categories_map[$type['category']] ?? 'blue';
                    $color_map = [
                        'blue' => 'text-blue-600',
                        'green' => 'text-green-600',
                        'yellow' => 'text-yellow-600',
                        'orange' => 'text-orange-600',
                        'red' => 'text-red-600',
                        'purple' => 'text-purple-600',
                        'pink' => 'text-pink-600',
                        'gray' => 'text-gray-500'
                    ];
                    $color_class = $color_map[$color] ?? 'text-gray-600';
                ?>
                <option value="<?php echo htmlspecialchars($type['type_key']); ?>" <?php echo $post_project_type === $type['type_key'] ? 'selected' : ''; ?>>
                    <i class="fa-solid <?php echo htmlspecialchars($type['icon'] ?? 'fa-folder'); ?>"></i>
                    <span class="<?php echo $color_class; ?>">●</span>
                    <?php echo htmlspecialchars($type['type_name']); ?>
                    <?php if (!empty($type['category_display'])): ?>
                    <span class="text-xs text-gray-400">(<?php echo htmlspecialchars($type['category_display']); ?>)</span>
                    <?php endif; ?>
                </option>
                <?php endforeach; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">
                <a href="<?php echo BASE_URL; ?>/enterprises/types.php" class="text-blue-600 hover:underline">Manage project types</a>
            </p>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="2" class="form-control"><?php echo htmlspecialchars($post_description); ?></textarea>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Start Date</label>
            <input type="date" name="start_date" class="form-control"
                   value="<?php echo htmlspecialchars($post_start_date); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">End Date</label>
            <input type="date" name="end_date" class="form-control"
                   value="<?php echo htmlspecialchars($post_end_date); ?>">
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Budget (UGX)</label>
            <input type="number" step="0.01" name="budget" class="form-control" min="0"
                   value="<?php echo htmlspecialchars($post_budget); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="planned" <?php echo $post_status === 'planned' ? 'selected' : ''; ?>>Planned</option>
                <option value="active" <?php echo $post_status === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="in_progress" <?php echo $post_status === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                <option value="completed" <?php echo $post_status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="suspended" <?php echo $post_status === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
            </select>
        </div>
    </div>
    
    <!-- Type-Specific Fields - Agriculture -->
    <div id="agricultureFields" class="type-fields" style="display: none;">
        <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">🌾 Agriculture Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="form-group"><label>Crop Type</label><input type="text" name="crop_type" class="form-control" value="<?php echo htmlspecialchars($_POST['crop_type'] ?? ''); ?>"></div>
            <div class="form-group"><label>Land Size (acres)</label><input type="number" step="0.01" name="land_size" class="form-control" value="<?php echo htmlspecialchars($_POST['land_size'] ?? ''); ?>"></div>
            <div class="form-group"><label>Planting Date</label><input type="date" name="planting_date" class="form-control" value="<?php echo htmlspecialchars($_POST['planting_date'] ?? ''); ?>"></div>
            <div class="form-group"><label>Expected Harvest (kg)</label><input type="number" step="0.01" name="expected_harvest" class="form-control" value="<?php echo htmlspecialchars($_POST['expected_harvest'] ?? ''); ?>"></div>
        </div>
    </div>
    
    <!-- Type-Specific Fields - Poultry -->
    <div id="poultryFields" class="type-fields" style="display: none;">
        <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">🐔 Poultry Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="form-group"><label>Breed Type</label><input type="text" name="breed_type" class="form-control" value="<?php echo htmlspecialchars($_POST['breed_type'] ?? ''); ?>"></div>
            <div class="form-group"><label>Total Birds</label><input type="number" name="total_birds" class="form-control" value="<?php echo htmlspecialchars($_POST['total_birds'] ?? ''); ?>"></div>
            <div class="form-group"><label>Acquisition Cost (UGX)</label><input type="number" step="0.01" name="acquisition_cost" class="form-control" value="<?php echo htmlspecialchars($_POST['acquisition_cost'] ?? ''); ?>"></div>
        </div>
    </div>
    
    <!-- Type-Specific Fields - Handcrafts -->
    <div id="handcraftsFields" class="type-fields" style="display: none;">
        <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">✂️ Handcrafts Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="form-group"><label>Product Type</label><input type="text" name="product_type" class="form-control" value="<?php echo htmlspecialchars($_POST['product_type'] ?? ''); ?>"></div>
            <div class="form-group"><label>Materials Cost (UGX)</label><input type="number" step="0.01" name="materials_cost" class="form-control" value="<?php echo htmlspecialchars($_POST['materials_cost'] ?? ''); ?>"></div>
            <div class="form-group"><label>Production Capacity</label><input type="text" name="production_capacity" class="form-control" value="<?php echo htmlspecialchars($_POST['production_capacity'] ?? ''); ?>"></div>
        </div>
    </div>
    
    <!-- Type-Specific Fields - Digital -->
    <div id="digitalFields" class="type-fields" style="display: none;">
        <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">💻 Digital Services Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="form-group"><label>Service Type</label><input type="text" name="service_type" class="form-control" value="<?php echo htmlspecialchars($_POST['service_type'] ?? ''); ?>"></div>
            <div class="form-group"><label>Tools/Software Required</label><input type="text" name="tools_required" class="form-control" value="<?php echo htmlspecialchars($_POST['tools_required'] ?? ''); ?>"></div>
        </div>
    </div>
    
    <!-- Type-Specific Fields - Construction -->
    <div id="constructionFields" class="type-fields" style="display: none;">
        <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">🏗️ Construction Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="form-group"><label>Project Type</label><input type="text" name="construction_type" class="form-control" value="<?php echo htmlspecialchars($_POST['construction_type'] ?? ''); ?>"></div>
            <div class="form-group"><label>Location</label><input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>"></div>
            <div class="form-group"><label>Estimated Duration (months)</label><input type="number" name="estimated_duration" class="form-control" value="<?php echo htmlspecialchars($_POST['estimated_duration'] ?? ''); ?>"></div>
        </div>
    </div>
    
    <!-- Type-Specific Fields - Other -->
    <div id="otherFields" class="type-fields" style="display: none;">
        <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">📦 Other Details</h2>
        <div class="form-group"><label>Other Type Description</label><input type="text" name="other_type" class="form-control" value="<?php echo htmlspecialchars($_POST['other_type'] ?? ''); ?>"></div>
    </div>
    
    <div class="form-group mt-4">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="2" class="form-control"><?php echo htmlspecialchars($post_notes); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Add Project
        </button>
        <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $enterprise_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<script>
function toggleFields(type) {
    var fields = ['agricultureFields', 'poultryFields', 'handcraftsFields', 'digitalFields', 'constructionFields', 'otherFields'];
    fields.forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
    
    if (type && type !== '' && type !== 'other') {
        var target = document.getElementById(type + 'Fields');
        if (target) target.style.display = 'block';
    } else if (type === 'other') {
        var target = document.getElementById('otherFields');
        if (target) target.style.display = 'block';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var selected = document.getElementById('projectType');
    if (selected && selected.value) {
        toggleFields(selected.value);
    }
    
    document.getElementById('projectType').addEventListener('change', function() {
        toggleFields(this.value);
    });
});
</script>

<?php
$content = ob_get_clean();
renderPage('Add Project', 'Add a project to enterprise', $content);
?>