<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('inventory.edit');

$db = Database::getInstance();
$error = '';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/inventory/index.php');
    exit;
}

$item = $db->query("SELECT * FROM inventory_items WHERE id = $id")->fetch_assoc();
if (!$item) {
    header('Location: ' . BASE_URL . '/inventory/index.php');
    exit;
}

// Get categories from database
$categories_result = $db->query("SELECT category_name FROM inventory_categories WHERE is_active = 1 ORDER BY sort_order ASC, category_name ASC");
$categories = [];
while ($cat = $categories_result->fetch_assoc()) {
    $categories[] = $cat['category_name'];
}
if (empty($categories)) {
    $categories = ['Raw Materials', 'Finished Goods', 'Office Supplies', 'Equipment', 'Consumables', 'Other'];
}

// Get enterprises for dropdown
$enterprises = $db->query("SELECT id, enterprise_name FROM enterprises WHERE status = 'active' ORDER BY enterprise_name");

// Get locations
$locations = $db->query("SELECT location_name FROM inventory_locations WHERE is_active = 1 ORDER BY sort_order ASC");
$location_list = [];
while ($loc = $locations->fetch_assoc()) {
    $location_list[] = $loc['location_name'];
}
if (empty($location_list)) {
    $location_list = ['Main Warehouse', 'Store', 'Office', 'External'];
}

$units = ['piece', 'kg', 'gram', 'liter', 'meter', 'box', 'pack', 'set', 'dozen', 'roll', 'sheet', 'pair', 'bottle', 'can', 'bag', 'carton'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $item_code = sanitize($_POST['item_code'] ?? $item['item_code']);
    $item_name = sanitize($_POST['item_name'] ?? '');
    $category = sanitize($_POST['category'] ?? $item['category']);
    $unit = sanitize($_POST['unit'] ?? 'piece');
    $current_quantity = (float)($_POST['current_quantity'] ?? 0);
    $minimum_quantity = (float)($_POST['minimum_quantity'] ?? 0);
    $location = sanitize($_POST['location'] ?? '');
    $unit_cost = (float)($_POST['unit_cost'] ?? 0);
    $selling_price = (float)($_POST['selling_price'] ?? 0);
    $enterprise_id = (int)($_POST['enterprise_id'] ?? 0) ?: null;
    $description = sanitize($_POST['description'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');
    
    $errors = [];
    if (empty($item_name)) $errors[] = 'Item name is required';
    if (empty($category)) $errors[] = 'Category is required';
    if ($unit_cost < 0) $errors[] = 'Unit cost cannot be negative';
    if ($selling_price < 0) $errors[] = 'Selling price cannot be negative';
    
    // Check duplicate code (excluding current record)
    if ($item_code) {
        $check = $db->prepare("SELECT id FROM inventory_items WHERE item_code = ? AND id != ?");
        $check->bind_param("si", $item_code, $id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Item code already exists';
        }
    }
    
    if (empty($errors)) {
        $sql = "UPDATE inventory_items SET 
                item_code = ?, item_name = ?, category = ?, unit = ?, current_quantity = ?,
                minimum_quantity = ?, location = ?, unit_cost = ?, selling_price = ?,
                enterprise_id = ?, description = ?, status = ?, created_by = ?
                WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("ssssddsiddssii", $item_code, $item_name, $category, $unit, $current_quantity, $minimum_quantity,
            $location, $unit_cost, $selling_price, $item['enterprise_id'], $description, $status, $auth->getUserId(), $id);
        
        if ($stmt->execute()) {
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address)
                          VALUES (?, 'updated_inventory_item', 'inventory', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $id, json_encode(['name' => $item_name]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Inventory item <strong>$item_name</strong> updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/inventory/view.php?id=' . $id);
            exit;
        } else {
            $error = 'Database error: ' . $db->getConnection()->error;
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$flash_message = $_SESSION['flash_message'] ?? null;
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/inventory/view.php?id=<?php echo $item['id']; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fa-solid fa-pencil"></i> Edit Inventory Item
            </h1>
            <p class="text-gray-500 text-sm">Modify details for <strong><?php echo htmlspecialchars($item['item_name']); ?></strong></p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($flash_message): ?>
<div class="flash-<?php echo $_SESSION['flash_type'] ?? 'info'; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<form method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Item Information</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="form-group">
                    <label class="form-label">Item Code</label>
                    <input type="text" name="item_code" class="form-control" value="<?php echo htmlspecialchars($item['item_code']); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Item Name *</label>
                    <input type="text" name="item_name" class="form-control" value="<?php echo htmlspecialchars($_POST['item_name'] ?? $item['item_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-control">
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat; ?>" <?php echo (($item['category'] ?? '') === $cat) ? 'selected' : ''; ?>>
                            <?php echo $cat; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Unit *</label>
                    <select name="unit" class="form-control" required>
                        <?php foreach ($units as $u): ?>
                        <option value="<?php echo $u; ?>" <?php echo (($item['unit'] ?? 'piece') === $u) ? 'selected' : ''; ?>>
                            <?php echo $u; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Location</label>
                    <select name="location" class="form-control">
                        <option value="">-- Select Location --</option>
                        <?php foreach ($location_list as $loc): ?>
                        <option value="<?php echo $loc; ?>" <?php echo (($item['location'] ?? '') === $loc) ? 'selected' : ''; ?>>
                            <?php echo $loc; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Enterprise</label>
                    <select name="enterprise_id" class="form-control">
                        <option value="">-- No Enterprise --</option>
                        <?php while ($e = $enterprises->fetch_assoc()): ?>
                        <option value="<?php echo $e['id']; ?>" <?php echo (($item['enterprise_id'] ?? 0) == $e['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($e['enterprise_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
        </div>

            <h3 class="text-lg font-semibold text-gray-800 mb-4">Pricing & Quantities</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="form-group">
                    <label class="form-label">Current Quantity *</label>
                    <input type="number" name="current_quantity" class="form-control" step="0.01" 
                           value="<?php echo htmlspecialchars($item['current_quantity']); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Minimum Quantity</label>
                    <input type="number" name="minimum_quantity" class="form-control" step="0.01" 
                           value="<?php echo htmlspecialchars($item['minimum_quantity']); ?>">
                    <p class="text-xs text-gray-500">Low stock alert threshold</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Unit Cost (UGX)</label>
                    <input type="number" name="unit_cost" class="form-control" step="0.01" 
                           value="<?php echo htmlspecialchars($item['unit_cost']); ?>">
                </div>
                <div class="form-group md:col-span-2">
                    <label class="form-label">Selling Price (UGX)</label>
                    <input type="number" name="selling_price" class="form-control" step="0.01" 
                           value="<?php echo htmlspecialchars($item['selling_price']); ?>">
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Additional Details</h3>
            
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" rows="4" class="form-control" placeholder="Enter item description..."><?php echo htmlspecialchars($item['description']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="active" <?php echo (($item['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo (($item['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    <option value="discontinued" <?php echo (($item['status'] ?? '') === 'discontinued') ? 'selected' : ''; ?>>Discontinued</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Sidebar actions -->
    <div class="space-y-6">
        <div class="bg-white rounded-lg border border-gray-200 p-6 sticky top-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Actions</h3>
            <div class="space-y-2">
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium">
                    <i class="fa-solid fa-save"></i> Save Changes
                </button>
                <a href="<?php echo BASE_URL; ?>/inventory/view.php?id=<?php echo $item['id']; ?>" class="flex items-center justify-center gap-2 text-gray-700 hover:bg-gray-50 p-2 rounded-lg">
                    <i class="fa-solid fa-eye"></i> View Item
                </a>
                <a href="<?php echo BASE_URL; ?>/inventory/view.php?id=<?php echo $item['id']; ?>" class="flex items-center justify-center gap-2 text-gray-600 hover:bg-gray-50 p-2 rounded-lg">
                    <i class="fa-solid fa-cancel"></i> Cancel
                </a>
            </div>
        </div>
    </div>
</div>


<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; font-size: 0.95rem; background: white; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Edit Inventory Item', 'Edit ' . htmlspecialchars($item['item_name']), $content);
?>
