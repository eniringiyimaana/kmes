<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();
$id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$id) {
    header('Location: ' . BASE_URL . '/jobs/service_types.php');
    exit;
}

// Get service type data
$sql = "SELECT * FROM service_types WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$service = $stmt->get_result()->fetch_assoc();

if (!$service) {
    header('Location: ' . BASE_URL . '/jobs/service_types.php');
    exit;
}

$categories = ['agriculture', 'construction', 'digital', 'handcrafts', 'poultry', 'general'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $service_name = sanitize($_POST['service_name'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $default_price = (float)($_POST['default_price'] ?? 0);
    $unit = sanitize($_POST['unit'] ?? 'day');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    if (empty($service_name)) $errors[] = 'Service name is required';
    if (empty($category)) $errors[] = 'Category is required';
    
    // Check for duplicate name (excluding current)
    if ($service_name && $service_name !== $service['service_name']) {
        $check = $db->prepare("SELECT id FROM service_types WHERE service_name = ? AND id != ?");
        $check->bind_param("si", $service_name, $id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Service name already exists';
        }
    }
    
    if (empty($errors)) {
        $sql = "UPDATE service_types SET 
                service_name = ?, category = ?, description = ?, 
                default_price = ?, unit = ?, is_active = ?
                WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("sssdsii", $service_name, $category, $description, $default_price, $unit, $is_active, $id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Service type <strong>$service_name</strong> updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/jobs/service_types.php');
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
        <a href="<?php echo BASE_URL; ?>/jobs/service_types.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Service Type</h1>
            <p class="text-gray-500 text-sm">Update service type details</p>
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
            <label class="form-label">Service Name *</label>
            <input type="text" name="service_name" class="form-control" 
                   value="<?php echo htmlspecialchars($service['service_name']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Category *</label>
            <select name="category" class="form-control" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat; ?>" <?php echo $service['category'] === $cat ? 'selected' : ''; ?>>
                    <?php echo ucfirst($cat); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Default Price (UGX)</label>
            <input type="number" name="default_price" class="form-control" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($service['default_price'] ?? 0); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Unit</label>
            <select name="unit" class="form-control">
                <option value="day" <?php echo $service['unit'] === 'day' ? 'selected' : ''; ?>>Day</option>
                <option value="hour" <?php echo $service['unit'] === 'hour' ? 'selected' : ''; ?>>Hour</option>
                <option value="piece" <?php echo $service['unit'] === 'piece' ? 'selected' : ''; ?>>Piece</option>
                <option value="kg" <?php echo $service['unit'] === 'kg' ? 'selected' : ''; ?>>Kilogram</option>
                <option value="ton" <?php echo $service['unit'] === 'ton' ? 'selected' : ''; ?>>Ton</option>
                <option value="project" <?php echo $service['unit'] === 'project' ? 'selected' : ''; ?>>Project</option>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($service['description']); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" <?php echo $service['is_active'] ? 'checked' : ''; ?>>
            <span class="text-sm text-gray-700">Active</span>
        </label>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Service Type
        </button>
        <a href="<?php echo BASE_URL; ?>/jobs/service_types.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Edit Service Type', 'Update service type details', $content);
?>