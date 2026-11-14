<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('enterprises.edit');

$db = Database::getInstance();
$enterprise_id = (int)($_GET['id'] ?? 0);
$error = '';
$success = '';

if (!$enterprise_id) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Get enterprise data
$sql = "SELECT * FROM enterprises WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $enterprise_id);
$stmt->execute();
$enterprise = $stmt->get_result()->fetch_assoc();

if (!$enterprise) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Decode type data
$type_data = json_decode($enterprise['type_data'] ?? '{}', true);

// Enterprise types with fields
$enterprise_types = [
    'agriculture' => [
        'label' => '🌾 Agriculture',
        'fields' => ['crop_type', 'land_size', 'planting_date', 'expected_harvest']
    ],
    'poultry' => [
        'label' => '🐔 Poultry',
        'fields' => ['breed_type', 'total_birds', 'acquisition_cost']
    ],
    'handcrafts' => [
        'label' => '✂️ Handcrafts',
        'fields' => ['product_type', 'materials_cost', 'production_capacity']
    ],
    'digital' => [
        'label' => '💻 Digital Services',
        'fields' => ['service_type', 'tools_required']
    ],
    'construction' => [
        'label' => '🏗️ Construction',
        'fields' => ['project_type', 'location', 'estimated_duration']
    ],
];

// Get members for manager dropdown
$managers = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name FROM members WHERE status = 'active' ORDER BY first_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $enterprise_number = sanitize($_POST['enterprise_number'] ?? '');
    $enterprise_name = sanitize($_POST['enterprise_name'] ?? '');
    $enterprise_type = sanitize($_POST['enterprise_type'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $manager_id = (int)($_POST['manager_id'] ?? 0) ?: null;
    $startup_capital = (float)($_POST['startup_capital'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'proposed');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Collect type-specific data
    $type_data_new = [];
    if ($enterprise_type && isset($enterprise_types[$enterprise_type])) {
        foreach ($enterprise_types[$enterprise_type]['fields'] as $field) {
            $type_data_new[$field] = sanitize($_POST[$field] ?? '');
        }
    }
    
    $errors = [];
    if (empty($enterprise_number)) $errors[] = 'Enterprise number is required';
    if (empty($enterprise_name)) $errors[] = 'Enterprise name is required';
    if (empty($enterprise_type)) $errors[] = 'Enterprise type is required';
    
    if (empty($errors)) {
        $sql = "UPDATE enterprises SET 
            enterprise_number = ?, enterprise_name = ?, enterprise_type = ?,
            description = ?, manager_id = ?, startup_capital = ?,
            status = ?, type_data = ?, notes = ?
        WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        $type_data_json = json_encode($type_data_new);
        
        $stmt->bind_param(
            "ssssidsssi",
            $enterprise_number,
            $enterprise_name,
            $enterprise_type,
            $description,
            $manager_id,
            $startup_capital,
            $status,
            $type_data_json,
            $notes,
            $enterprise_id
        );
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Enterprise <strong>$enterprise_name</strong> updated successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/enterprises/view.php?id=' . $enterprise_id);
            exit;
        } else {
            $error = 'Database error: ' . $db->getConnection()->error;
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $enterprise_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Enterprise</h1>
            <p class="text-gray-500 text-sm">Update enterprise details</p>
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
            <label class="form-label">Enterprise Number *</label>
            <input type="text" name="enterprise_number" class="form-control" 
                   value="<?php echo htmlspecialchars($enterprise['enterprise_number']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Enterprise Name *</label>
            <input type="text" name="enterprise_name" class="form-control" 
                   value="<?php echo htmlspecialchars($enterprise['enterprise_name']); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Enterprise Type *</label>
            <select name="enterprise_type" id="enterpriseType" class="form-control" required>
                <option value="">Select Type</option>
                <?php foreach ($enterprise_types as $key => $type): ?>
                <option value="<?php echo $key; ?>" <?php echo $enterprise['enterprise_type'] === $key ? 'selected' : ''; ?>>
                    <?php echo $type['label']; ?>
                </option>
                <?php endforeach; ?>
                <option value="other" <?php echo $enterprise['enterprise_type'] === 'other' ? 'selected' : ''; ?>>📦 Other</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Manager</label>
            <select name="manager_id" class="form-control">
                <option value="0">Select Manager</option>
                <?php while ($m = $managers->fetch_assoc()): ?>
                <option value="<?php echo $m['id']; ?>" 
                        <?php echo (int)$enterprise['manager_id'] === $m['id'] ? 'selected' : ''; ?>>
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
                   value="<?php echo htmlspecialchars($enterprise['startup_capital']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="proposed" <?php echo $enterprise['status'] === 'proposed' ? 'selected' : ''; ?>>Proposed</option>
                <option value="active" <?php echo $enterprise['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="suspended" <?php echo $enterprise['status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                <option value="closed" <?php echo $enterprise['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                <option value="completed" <?php echo $enterprise['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="2" class="form-control"><?php echo htmlspecialchars($enterprise['description']); ?></textarea>
    </div>
    
    <!-- Type-Specific Fields -->
    <div id="typeFieldsContainer">
        <?php foreach ($enterprise_types as $key => $type): ?>
        <div id="typeFields_<?php echo $key; ?>" class="type-fields" style="display: none;">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">
                <?php echo $type['label']; ?> Details
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($type['fields'] as $field): ?>
                <div class="form-group">
                    <label class="form-label"><?php echo ucfirst(str_replace('_', ' ', $field)); ?></label>
                    <input type="text" name="<?php echo $field; ?>" class="form-control" 
                           value="<?php echo htmlspecialchars($type_data[$field] ?? ''); ?>">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="form-group mt-4">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="2" class="form-control"><?php echo htmlspecialchars($enterprise['notes']); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Enterprise
        </button>
        <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $enterprise_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<script>
function toggleFields(type) {
    document.querySelectorAll('.type-fields').forEach(el => el.style.display = 'none');
    if (type && type !== 'other') {
        const fields = document.getElementById('typeFields_' + type);
        if (fields) fields.style.display = 'block';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const selectedType = document.getElementById('enterpriseType').value;
    if (selectedType) toggleFields(selectedType);
});
</script>

<?php
$content = ob_get_clean();
renderPage('Edit Enterprise', 'Update enterprise details', $content);
?>