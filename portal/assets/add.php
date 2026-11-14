<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$users = $db->query("SELECT id, first_name, last_name FROM users WHERE status = 'active' ORDER BY first_name");
$projects = $db->query("SELECT id, title, project_code FROM projects WHERE status IN ('planning','active') ORDER BY title");

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $asset_type = sanitize($_POST['asset_type'] ?? '');
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $serial_number = sanitize($_POST['serial_number'] ?? '');
    $model = sanitize($_POST['model'] ?? '');
    $manufacturer = sanitize($_POST['manufacturer'] ?? '');
    $purchase_date = sanitize($_POST['purchase_date'] ?? '');
    $purchase_price = floatval($_POST['purchase_price'] ?? 0);
    $current_value = floatval($_POST['current_value'] ?? 0);
    $depreciation_rate = floatval($_POST['depreciation_rate'] ?? 0);
    $warranty_expiry = sanitize($_POST['warranty_expiry'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $assigned_to = intval($_POST['assigned_to'] ?? 0) ?: null;
    $project_id = intval($_POST['project_id'] ?? 0) ?: null;
    $status = sanitize($_POST['status'] ?? 'available');
    $condition = sanitize($_POST['condition'] ?? 'good');
    $quantity = intval($_POST['quantity'] ?? 1);
    $unit = sanitize($_POST['unit'] ?? 'piece');
    $reorder_level = intval($_POST['reorder_level'] ?? 0);
    $notes = sanitize($_POST['notes'] ?? '');

    if (empty($asset_type)) { $errors[] = "Asset type is required."; }
    if (empty($name)) { $errors[] = "Name is required."; }

    if (empty($errors)) {
        $count_result = $db->query("SELECT COUNT(*) as count FROM assets WHERE asset_type = '$asset_type'");
        $count = $count_result->fetch_assoc()['count'] + 1;
        
        $prefixes = ['asset' => 'AST', 'inventory' => 'INV', 'equipment' => 'EQP', 'furniture' => 'FUR', 'vehicle' => 'VEH', 'electronics' => 'ELC', 'other' => 'AST'];
        $prefix = $prefixes[$asset_type] ?? 'AST';
        $asset_code = $prefix . '-' . date('Y') . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);

        $sql = "INSERT INTO assets (asset_code, asset_type, name, description, serial_number, model, manufacturer, purchase_date, purchase_price, current_value, depreciation_rate, warranty_expiry, location, assigned_to, project_id, status, condition, quantity, unit, reorder_level, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $created_by = $auth->getUserId();
        $stmt->bind_param("ssssssssdddssisssisssi", $asset_code, $asset_type, $name, $description, $serial_number, $model, $manufacturer, $purchase_date, $purchase_price, $current_value, $depreciation_rate, $warranty_expiry, $location, $assigned_to, $project_id, $status, $condition, $quantity, $unit, $reorder_level, $notes, $created_by);

        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Asset created successfully.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/assets/view.php?id=' . $db->lastInsertId());
            exit;
        } else { $errors[] = "Error creating asset: " . $stmt->error; }
    }
}

ob_start();
?>
<div class="mb-6"><div class="flex items-center gap-4"><a href="<?php echo BASE_URL; ?>/assets/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Assets</a></div><h1 class="text-2xl font-bold text-gray-800 mt-2"><i class="fa-solid fa-circle-plus"></i> Add New Asset</h1></div>
<?php if (!empty($errors)): ?><div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700"><ul class="list-disc list-inside"><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Asset Type *</label><select name="asset_type" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Type</option><option value="asset" <?php echo ($_POST['asset_type'] ?? '') === 'asset' ? 'selected' : ''; ?>>Asset</option><option value="inventory" <?php echo ($_POST['asset_type'] ?? '') === 'inventory' ? 'selected' : ''; ?>>Inventory</option><option value="equipment" <?php echo ($_POST['asset_type'] ?? '') === 'equipment' ? 'selected' : ''; ?>>Equipment</option><option value="furniture" <?php echo ($_POST['asset_type'] ?? '') === 'furniture' ? 'selected' : ''; ?>>Furniture</option><option value="vehicle" <?php echo ($_POST['asset_type'] ?? '') === 'vehicle' ? 'selected' : ''; ?>>Vehicle</option><option value="electronics" <?php echo ($_POST['asset_type'] ?? '') === 'electronics' ? 'selected' : ''; ?>>Electronics</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="available" <?php echo ($_POST['status'] ?? 'available') === 'available' ? 'selected' : ''; ?>>Available</option><option value="in_use" <?php echo ($_POST['status'] ?? '') === 'in_use' ? 'selected' : ''; ?>>In Use</option><option value="under_repair" <?php echo ($_POST['status'] ?? '') === 'under_repair' ? 'selected' : ''; ?>>Under Repair</option><option value="disposed" <?php echo ($_POST['status'] ?? '') === 'disposed' ? 'selected' : ''; ?>>Disposed</option><option value="lost" <?php echo ($_POST['status'] ?? '') === 'lost' ? 'selected' : ''; ?>>Lost</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Condition</label><select name="condition" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="excellent" <?php echo ($_POST['condition'] ?? 'good') === 'excellent' ? 'selected' : ''; ?>>Excellent</option><option value="good" <?php echo ($_POST['condition'] ?? 'good') === 'good' ? 'selected' : ''; ?>>Good</option><option value="fair" <?php echo ($_POST['condition'] ?? '') === 'fair' ? 'selected' : ''; ?>>Fair</option><option value="poor" <?php echo ($_POST['condition'] ?? '') === 'poor' ? 'selected' : ''; ?>>Poor</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Location</label><input type="text" name="location" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Asset Details</h3>
<div class="grid grid-cols-1 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Name *</label><input type="text" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Specifications</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Serial Number</label><input type="text" name="serial_number" value="<?php echo htmlspecialchars($_POST['serial_number'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Model</label><input type="text" name="model" value="<?php echo htmlspecialchars($_POST['model'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Manufacturer</label><input type="text" name="manufacturer" value="<?php echo htmlspecialchars($_POST['manufacturer'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Warranty Expiry</label><input type="date" name="warranty_expiry" value="<?php echo htmlspecialchars($_POST['warranty_expiry'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Purchase & Value</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Purchase Date</label><input type="date" name="purchase_date" value="<?php echo htmlspecialchars($_POST['purchase_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Purchase Price</label><input type="number" step="0.01" name="purchase_price" value="<?php echo htmlspecialchars($_POST['purchase_price'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Current Value</label><input type="number" step="0.01" name="current_value" value="<?php echo htmlspecialchars($_POST['current_value'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Depreciation Rate (%)</label><input type="number" step="0.01" name="depreciation_rate" value="<?php echo htmlspecialchars($_POST['depreciation_rate'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Inventory</h3>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label><input type="number" name="quantity" value="<?php echo htmlspecialchars($_POST['quantity'] ?? '1'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Unit</label><input type="text" name="unit" value="<?php echo htmlspecialchars($_POST['unit'] ?? 'piece'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Reorder Level</label><input type="number" name="reorder_level" value="<?php echo htmlspecialchars($_POST['reorder_level'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Assignment</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Assigned To</label><select name="assigned_to" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select User</option><?php while ($user = $users->fetch_assoc()): ?><option value="<?php echo $user['id']; ?>" <?php echo ($_POST['assigned_to'] ?? '') == $user['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></option><?php endwhile; ?></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Project</label><select name="project_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Project</option><?php while ($project = $projects->fetch_assoc()): ?><option value="<?php echo $project['id']; ?>" <?php echo ($_POST['project_id'] ?? '') == $project['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($project['title']); ?></option><?php endwhile; ?></select></div></div>
<div class="mb-6"><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><textarea name="notes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea></div>
<div class="flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save Asset</button><a href="<?php echo BASE_URL; ?>/assets/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg"><i class="fa-solid fa-times"></i> Cancel</a></div>
</form>
<?php $content = ob_get_clean(); renderPage('Add Asset', 'Create a new asset', $content); ?>