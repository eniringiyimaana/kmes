<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('enterprises.create');

$db = Database::getInstance();
$error = '';
$success = '';

// ============================================================
// LOAD ENTERPRISE TYPES FROM DATABASE
// ============================================================
$enterprise_types = [];
$type_check = $db->query("SHOW TABLES LIKE 'enterprise_types'");
if ($type_check && $type_check->num_rows > 0) {
    $types_sql = "SELECT id, type_key, type_name, icon, category FROM enterprise_types WHERE is_active = 1 ORDER BY sort_order ASC, type_name ASC";
    $types_result = $db->query($types_sql);
    while ($row = $types_result->fetch_assoc()) {
        $enterprise_types[] = $row;
    }
}

// If no types in database, show a message
if (empty($enterprise_types)) {
    $error = 'No enterprise types found. Please add enterprise types first.';
}

// ============================================================
// LOAD CATEGORIES FOR DROPDOWN
// ============================================================
$categories = [];
$cat_check = $db->query("SHOW TABLES LIKE 'enterprise_categories'");
if ($cat_check && $cat_check->num_rows > 0) {
    $cat_sql = "SELECT category_key, category_name FROM enterprise_categories WHERE is_active = 1 ORDER BY sort_order";
    $cat_result = $db->query($cat_sql);
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Get members for manager dropdown
$managers = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name FROM members WHERE status = 'active' ORDER BY first_name");

// Generate enterprise number
if (!isset($_POST['enterprise_number'])) {
    $year = date('Y');
    $count_result = $db->query("SELECT COUNT(*) as count FROM enterprises WHERE enterprise_number LIKE 'ENT-$year%'");
    $count = $count_result->fetch_assoc()['count'] + 1;
    $enterprise_number = 'ENT-' . $year . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if ($csrf_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $enterprise_number = sanitize($_POST['enterprise_number'] ?? '');
    $enterprise_name = sanitize($_POST['enterprise_name'] ?? '');
    $enterprise_type = sanitize($_POST['enterprise_type'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $business_plan = sanitize($_POST['business_plan'] ?? '');
    $manager_id = (int)($_POST['manager_id'] ?? 0) ?: null;
    $startup_capital = (float)($_POST['startup_capital'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'proposed');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Collect type-specific data based on enterprise type
    $type_data = [];
    if (!empty($enterprise_type)) {
        $possible_fields = ['crop_type', 'land_size', 'planting_date', 'expected_harvest',
                           'breed_type', 'total_birds', 'acquisition_cost',
                           'product_type', 'materials_cost', 'production_capacity',
                           'service_type', 'tools_required',
                           'construction_type', 'location', 'estimated_duration',
                           'other_type'];
        
        foreach ($possible_fields as $field) {
            if (isset($_POST[$field]) && !empty($_POST[$field])) {
                $type_data[$field] = trim($_POST[$field]);
            }
        }
    }
    
    $errors = [];
    if (empty($enterprise_number)) $errors[] = 'Enterprise number is required';
    if (empty($enterprise_name)) $errors[] = 'Enterprise name is required';
    if (empty($enterprise_type)) $errors[] = 'Enterprise type is required';
    
    if (empty($errors)) {
        $type_data_json = json_encode($type_data);
        
        // Get enterprise_type_id from the type_key
        $type_id = 0;
        foreach ($enterprise_types as $et) {
            if ($et['type_key'] === $enterprise_type) {
                $type_id = $et['id'];
                break;
            }
        }
        
        $sql = "INSERT INTO enterprises (
            enterprise_number, enterprise_name, enterprise_type, enterprise_type_id,
            description, business_plan, manager_id, startup_capital, 
            current_capital, status, type_data, notes, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $created_by = $auth->getUserId();
        $current_capital = $startup_capital;
        
        $stmt->bind_param(
            "sssissddssdsi",
            $enterprise_number,
            $enterprise_name,
            $enterprise_type,
            $type_id,
            $description,
            $business_plan,
            $manager_id,
            $startup_capital,
            $current_capital,
            $status,
            $type_data_json,
            $notes,
            $created_by
        );
        
        if ($stmt->execute()) {
            $enterprise_id = $db->lastInsertId();
            
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_enterprise', 'enterprises', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $enterprise_id, 
                json_encode(['enterprise_number' => $enterprise_number, 'name' => $enterprise_name]), 
                $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Enterprise <strong>$enterprise_name</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            header('Location: ' . BASE_URL . '/enterprises/view.php?id=' . $enterprise_id);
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
        <a href="<?php echo BASE_URL; ?>/enterprises/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Create Enterprise</h1>
            <p class="text-gray-500 text-sm">Register a new enterprise in the system</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (empty($enterprise_types)): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-lg mb-4">
    <i class="fa-solid fa-triangle-exclamation mr-2"></i>
    No enterprise types found. Please <a href="<?php echo BASE_URL; ?>/enterprises/enterprise_types.php" class="text-blue-600 hover:underline">add enterprise types</a> first.
</div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <!-- Basic Information -->
    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Basic Information</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Enterprise Number *</label>
            <input type="text" name="enterprise_number" class="form-control" 
                   value="<?php echo htmlspecialchars($enterprise_number); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Enterprise Name *</label>
            <input type="text" name="enterprise_name" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['enterprise_name'] ?? ''); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Enterprise Type *</label>
            <select name="enterprise_type" id="enterpriseType" class="form-control" required onchange="toggleFields(this.value)">
                <option value="">Select Type</option>
                <?php foreach ($enterprise_types as $type): ?>
                <option value="<?php echo htmlspecialchars($type['type_key']); ?>" 
                        <?php echo ($_POST['enterprise_type'] ?? '') === $type['type_key'] ? 'selected' : ''; ?>>
                    <i class="fa-solid <?php echo htmlspecialchars($type['icon'] ?? 'fa-building'); ?>"></i>
                    <?php echo htmlspecialchars($type['type_name']); ?>
                    <?php if (!empty($type['category'])): ?>
                    <span class="text-xs text-gray-400">(<?php echo ucfirst($type['category']); ?>)</span>
                    <?php endif; ?>
                </option>
                <?php endforeach; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">
                <a href="<?php echo BASE_URL; ?>/enterprises/enterprise_types.php" class="text-blue-600 hover:underline">Manage enterprise types</a>
            </p>
        </div>
        <div class="form-group">
            <label class="form-label">Manager</label>
            <select name="manager_id" class="form-control">
                <option value="0">Select Manager</option>
                <?php while ($m = $managers->fetch_assoc()): ?>
                <option value="<?php echo $m['id']; ?>" 
                        <?php echo ((int)($_POST['manager_id'] ?? 0)) === $m['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($m['name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Startup Capital (UGX)</label>
            <input type="number" step="0.01" name="startup_capital" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['startup_capital'] ?? 0); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="proposed" <?php echo ($_POST['status'] ?? '') === 'proposed' ? 'selected' : ''; ?>>Proposed</option>
                <option value="under_review" <?php echo ($_POST['status'] ?? '') === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                <option value="approved" <?php echo ($_POST['status'] ?? '') === 'approved' ? 'selected' : ''; ?>>Approved</option>
                <option value="active" <?php echo ($_POST['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="suspended" <?php echo ($_POST['status'] ?? '') === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                <option value="closed" <?php echo ($_POST['status'] ?? '') === 'closed' ? 'selected' : ''; ?>>Closed</option>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="form-label">Business Plan</label>
        <textarea name="business_plan" rows="4" class="form-control"><?php echo htmlspecialchars($_POST['business_plan'] ?? ''); ?></textarea>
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
    
    <!-- Type-Specific Fields - Digital Services -->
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
        <textarea name="notes" rows="2" class="form-control"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Enterprise
        </button>
        <a href="<?php echo BASE_URL; ?>/enterprises/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
    var selected = document.getElementById('enterpriseType');
    if (selected && selected.value) {
        toggleFields(selected.value);
    }
    
    document.getElementById('enterpriseType').addEventListener('change', function() {
        toggleFields(this.value);
    });
});
</script>

<?php
$content = ob_get_clean();
renderPage('Create Enterprise', 'Register a new enterprise', $content);
?>