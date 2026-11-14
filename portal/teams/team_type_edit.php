<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();
$id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$id) {
    header('Location: ' . BASE_URL . '/teams/team_types.php');
    exit;
}

// Get team type data
$sql = "SELECT * FROM team_types WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$type = $stmt->get_result()->fetch_assoc();

if (!$type) {
    header('Location: ' . BASE_URL . '/teams/team_types.php');
    exit;
}

$colors = ['blue', 'green', 'yellow', 'orange', 'red', 'purple', 'pink', 'gray', 'teal', 'indigo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $type_key = sanitize(strtolower($_POST['type_key'] ?? ''));
    $type_name = sanitize($_POST['type_name'] ?? '');
    $icon = sanitize($_POST['icon'] ?? 'fa-users');
    $color = sanitize($_POST['color'] ?? 'blue');
    $description = sanitize($_POST['description'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    
    $errors = [];
    if (empty($type_key)) $errors[] = 'Type key is required';
    if (empty($type_name)) $errors[] = 'Type name is required';
    
    // Check for duplicates (excluding current)
    if ($type_key && $type_key !== $type['type_key']) {
        $check = $db->prepare("SELECT id FROM team_types WHERE type_key = ? AND id != ?");
        $check->bind_param("si", $type_key, $id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Type key already exists';
        }
    }
    if ($type_name && $type_name !== $type['type_name']) {
        $check = $db->prepare("SELECT id FROM team_types WHERE type_name = ? AND id != ?");
        $check->bind_param("si", $type_name, $id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Type name already exists';
        }
    }
    
    if (empty($errors)) {
        $sql = "UPDATE team_types SET 
                type_key = ?, type_name = ?, icon = ?, color = ?, 
                description = ?, is_active = ?, sort_order = ?
                WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("sssssiii", $type_key, $type_name, $icon, $color, $description, $is_active, $sort_order, $id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Team type <strong>$type_name</strong> updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/teams/team_types.php');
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
        <a href="<?php echo BASE_URL; ?>/teams/team_types.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Team Type</h1>
            <p class="text-gray-500 text-sm">Update team type details</p>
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
            <label class="form-label">Type Key *</label>
            <input type="text" name="type_key" class="form-control" 
                   value="<?php echo htmlspecialchars($type['type_key']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Type Name *</label>
            <input type="text" name="type_name" class="form-control" 
                   value="<?php echo htmlspecialchars($type['type_name']); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Icon (Font Awesome)</label>
            <input type="text" name="icon" class="form-control" 
                   value="<?php echo htmlspecialchars($type['icon'] ?? 'fa-users'); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Color</label>
            <select name="color" class="form-control">
                <?php foreach ($colors as $c): ?>
                <option value="<?php echo $c; ?>" <?php echo $type['color'] === $c ? 'selected' : ''; ?>>
                    <?php echo ucfirst($c); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Sort Order</label>
            <input type="number" name="sort_order" class="form-control" 
                   value="<?php echo htmlspecialchars($type['sort_order'] ?? 0); ?>">
        </div>
        <div class="form-group flex items-end">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_active" value="1" <?php echo $type['is_active'] ? 'checked' : ''; ?>>
                <span class="text-sm text-gray-700">Active</span>
            </label>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($type['description']); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Team Type
        </button>
        <a href="<?php echo BASE_URL; ?>/teams/team_types.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Edit Team Type', 'Update team type details', $content);
?>