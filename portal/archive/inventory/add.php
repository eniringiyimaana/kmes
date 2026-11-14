<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('inventory.create');

$db = Database::getInstance();
$error = '';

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

function generateItemCode() {
    $year = date('Y');
    $db = Database::getInstance();
    $result = $db->query("SELECT COUNT(*) as count FROM inventory_items WHERE item_code LIKE 'INV-$year%'");
    $row = $result->fetch_assoc();
    $number = ($row['count'] ?? 0) + 1;
    return 'INV-' . $year . '-' . str_pad($number, 5, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $item_code = sanitize($_POST['item_code'] ?? generateItemCode());
    $item_name = sanitize($_POST['item_name'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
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
    
    // Check duplicate code
    if ($item_code) {
        $check = $db->prepare("SELECT id FROM inventory_items WHERE item_code = ?");
        $check->bind_param("s", $item_code);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Item code already exists';
        }
    }
    
    if (empty($errors)) {
        // FIXED: Removed the space from the bind_param string
        // The format string should be: "ssssddsddissi"
        // Parameters: 13 total - 4 strings, 2 floats, 1 string, 2 floats, 1 int, 1 string, 1 string, 1 int
        $sql = "INSERT INTO inventory_items (
            item_code, item_name, category, unit, current_quantity, minimum_quantity,
            location, unit_cost, selling_price, enterprise_id, description, status, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        // FIX: No space in the format string
        $stmt->bind_param(
            "ssssddsddissi",
            $item_code,      // s
            $item_name,      // s
            $category,       // s
            $unit,           // s
            $current_quantity, // d
            $minimum_quantity, // d
            $location,       // s
            $unit_cost,      // d
            $selling_price,  // d
            $enterprise_id,  // i
            $description,    // s
            $status,         // s
            $auth->getUserId() // i
        );
        
        if ($stmt->execute()) {
            $item_id = $db->lastInsertId();
            
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_inventory_item', 'inventory', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $item_id, json_encode(['name' => $item_name]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Inventory item <strong>$item_name</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/inventory/view.php?id=' . $item_id);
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
        <a href="<?php echo BASE_URL; ?>/inventory/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Add Inventory Item</h1>
            <p class="text-gray-500 text-sm">Add a new item to inventory</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Item Information</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Item Code</label>
            <input type="text" name="item_code" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['item_code'] ?? generateItemCode()); ?>" readonly>
            <p class="text-xs text-gray-500 mt-1">Auto-generated, leave as is</p>
        </div>
        <div class="form-group">
            <label class="form-label">Item Name *</label>
            <input type="text" name="item_name" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['item_name'] ?? ''); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Category *</label>
            <select name="category" class="form-control" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat; ?>" <?php echo (($_POST['category'] ?? '') === $cat) ? 'selected' : ''; ?>>
                    <?php echo $cat; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Unit *</label>
            <select name="unit" class="form-control" required>
                <option value="piece" <?php echo (($_POST['unit'] ?? '') === 'piece') ? 'selected' : ''; ?>>Piece</option>
                <?php foreach ($units as $u): if ($u !== 'piece'): ?>
                <option value="<?php echo $u; ?>" <?php echo (($_POST['unit'] ?? '') === $u) ? 'selected' : ''; ?>>
                    <?php echo ucfirst($u); ?>
                </option>
                <?php endif; endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Location</label>
            <select name="location" class="form-control">
                <option value="">-- Select Location --</option>
                <?php foreach ($location_list as $loc): ?>
                <option value="<?php echo $loc; ?>" <?php echo (($_POST['location'] ?? '') === $loc) ? 'selected' : ''; ?>>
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
                <option value="<?php echo $e['id']; ?>" <?php echo ((int)($_POST['enterprise_id'] ?? 0)) === $e['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($e['enterprise_name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Pricing & Quantities</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Current Quantity *</label>
            <input type="number" name="current_quantity" class="form-control" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($_POST['current_quantity'] ?? 0); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Minimum Quantity</label>
            <input type="number" name="minimum_quantity" class="form-control" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($_POST['minimum_quantity'] ?? 0); ?>">
            <p class="text-xs text-gray-500 mt-1">Low stock alert threshold</p>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Unit Cost (UGX)</label>
            <input type="number" name="unit_cost" class="form-control" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($_POST['unit_cost'] ?? 0); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Selling Price (UGX)</label>
            <input type="number" name="selling_price" class="form-control" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($_POST['selling_price'] ?? 0); ?>">
        </div>
    </div>
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Additional Details</h2>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
            <option value="active" <?php echo (($_POST['status'] ?? '') === 'active') ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo (($_POST['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
            <option value="discontinued" <?php echo (($_POST['status'] ?? '') === 'discontinued') ? 'selected' : ''; ?>>Discontinued</option>
        </select>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Item
        </button>
        <a href="<?php echo BASE_URL; ?>/inventory/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Add Inventory Item', 'Add a new item to inventory', $content);
?>