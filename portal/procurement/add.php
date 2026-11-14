<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('procurement.create');

$db = Database::getInstance();
$error = '';

// Get suppliers for dropdown
$suppliers = $db->query("SELECT id, name FROM suppliers WHERE status = 'active' ORDER BY name");

// Get statuses
$statuses = ['draft', 'submitted', 'reviewed', 'approved', 'rejected', 'ordered', 'delivered', 'paid'];

function generateRequestRef() {
    $year = date('Y');
    $db = Database::getInstance();
    $result = $db->query("SELECT COUNT(*) as count FROM procurement_requests WHERE request_ref LIKE 'PR-$year%'");
    $row = $result->fetch_assoc();
    $number = ($row['count'] ?? 0) + 1;
    return 'PR-' . $year . '-' . str_pad($number, 5, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $request_ref = sanitize($_POST['request_ref'] ?? generateRequestRef());
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $estimated_cost = (float)($_POST['estimated_cost'] ?? 0);
    $supplier_id = (int)($_POST['supplier_id'] ?? 0) ?: null;
    $delivery_date = sanitize($_POST['delivery_date'] ?? '');
    $status = sanitize($_POST['status'] ?? 'draft');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Collect items
    $items = [];
    $item_names = $_POST['item_name'] ?? [];
    $item_descriptions = $_POST['item_description'] ?? [];
    $item_quantities = $_POST['item_quantity'] ?? [];
    $item_units = $_POST['item_unit'] ?? [];
    $item_prices = $_POST['item_price'] ?? [];
    
    for ($i = 0; $i < count($item_names); $i++) {
        if (!empty($item_names[$i]) && !empty($item_quantities[$i]) && !empty($item_prices[$i])) {
            $items[] = [
                'name' => $item_names[$i],
                'description' => $item_descriptions[$i] ?? '',
                'quantity' => (float)$item_quantities[$i],
                'unit' => $item_units[$i] ?? 'piece',
                'price' => (float)$item_prices[$i]
            ];
        }
    }
    
    $errors = [];
    if (empty($title)) $errors[] = 'Title is required';
    if ($estimated_cost <= 0) $errors[] = 'Estimated cost must be greater than zero';
    if (empty($items)) $errors[] = 'Please add at least one item';
    
    if (empty($errors)) {
        $requested_at = date('Y-m-d H:i:s');
        
        $db->beginTransaction();
        
        try {
            // Insert procurement request
            $sql = "INSERT INTO procurement_requests (
                request_ref, title, description, requested_by, requested_at,
                estimated_cost, supplier_id, delivery_date, status, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $db->prepare($sql);
            $stmt->bind_param(
                "ssssddsdss",
                $request_ref,
                $title,
                $description,
                $auth->getUserId(),
                $requested_at,
                $estimated_cost,
                $supplier_id,
                $delivery_date,
                $status,
                $notes
            );
            $stmt->execute();
            $request_id = $db->lastInsertId();
            
            // Insert items
            $item_sql = "INSERT INTO procurement_items (
                request_id, item_name, description, quantity, unit, unit_price, total_price
            ) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $item_stmt = $db->prepare($item_sql);
            
            foreach ($items as $item) {
                $total_price = $item['quantity'] * $item['price'];
                $item_stmt->bind_param(
                    "issdsdd",
                    $request_id,
                    $item['name'],
                    $item['description'],
                    $item['quantity'],
                    $item['unit'],
                    $item['price'],
                    $total_price
                );
                $item_stmt->execute();
            }
            
            $db->commit();
            
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_procurement_request', 'procurement', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $request_id, json_encode(['ref' => $request_ref]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Procurement request <strong>$request_ref</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/procurement/view.php?id=' . $request_id);
            exit;
            
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Database error: ' . $e->getMessage();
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
        <a href="<?php echo BASE_URL; ?>/procurement/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Create Procurement Request</h1>
            <p class="text-gray-500 text-sm">Create a new procurement request</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6" id="procurementForm">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Request Information</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Request Reference</label>
            <input type="text" name="request_ref" class="form-control" 
                   value="<?php echo htmlspecialchars($request_ref ?? ''); ?>" readonly>
        </div>
        <div class="form-group">
            <label class="form-label">Title *</label>
            <input type="text" name="title" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Estimated Cost (UGX) *</label>
            <input type="number" name="estimated_cost" class="form-control" step="0.01" min="0.01"
                   value="<?php echo htmlspecialchars($_POST['estimated_cost'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <?php foreach ($statuses as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo ($_POST['status'] ?? '') === $s ? 'selected' : ''; ?>>
                    <?php echo ucfirst($s); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Supplier</label>
            <select name="supplier_id" class="form-control">
                <option value="0">Select Supplier</option>
                <?php while ($s = $suppliers->fetch_assoc()): ?>
                <option value="<?php echo $s['id']; ?>" <?php echo ((int)($_POST['supplier_id'] ?? 0)) === $s['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($s['name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Delivery Date</label>
            <input type="date" name="delivery_date" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['delivery_date'] ?? ''); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="2" class="form-control"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
    </div>
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Items</h2>
    
    <div id="itemsContainer">
        <div class="item-row grid grid-cols-1 md:grid-cols-5 gap-3 mb-3">
            <div class="form-group">
                <label class="form-label">Item Name *</label>
                <input type="text" name="item_name[]" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Description</label>
                <input type="text" name="item_description[]" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Qty *</label>
                <input type="number" name="item_quantity[]" class="form-control" step="0.01" min="0.01" required>
            </div>
            <div class="form-group">
                <label class="form-label">Unit</label>
                <select name="item_unit[]" class="form-control">
                    <option value="piece">Piece</option>
                    <option value="kg">Kilogram</option>
                    <option value="ton">Ton</option>
                    <option value="day">Day</option>
                    <option value="hour">Hour</option>
                    <option value="box">Box</option>
                    <option value="pack">Pack</option>
                    <option value="set">Set</option>
                    <option value="unit">Unit</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Unit Price (UGX) *</label>
                <input type="number" name="item_price[]" class="form-control" step="0.01" min="0.01" required>
            </div>
        </div>
    </div>
    
    <button type="button" onclick="addItemRow()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm">
        <i class="fa-solid fa-plus-circle"></i> Add Another Item
    </button>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Request
        </button>
        <a href="<?php echo BASE_URL; ?>/procurement/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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

<script>
let itemCount = 1;

function addItemRow() {
    const container = document.getElementById('itemsContainer');
    const row = document.createElement('div');
    row.className = 'item-row grid grid-cols-1 md:grid-cols-5 gap-3 mb-3';
    row.innerHTML = `
        <div class="form-group">
            <input type="text" name="item_name[]" class="form-control" placeholder="Item Name" required>
        </div>
        <div class="form-group">
            <input type="text" name="item_description[]" class="form-control" placeholder="Description">
        </div>
        <div class="form-group">
            <input type="number" name="item_quantity[]" class="form-control" step="0.01" min="0.01" placeholder="Qty" required>
        </div>
        <div class="form-group">
            <select name="item_unit[]" class="form-control">
                <option value="piece">Piece</option>
                <option value="kg">Kilogram</option>
                <option value="ton">Ton</option>
                <option value="day">Day</option>
                <option value="hour">Hour</option>
                <option value="box">Box</option>
                <option value="pack">Pack</option>
                <option value="set">Set</option>
                <option value="unit">Unit</option>
            </select>
        </div>
        <div class="form-group flex gap-2">
            <input type="number" name="item_price[]" class="form-control" step="0.01" min="0.01" placeholder="Price" required>
            <button type="button" onclick="this.closest('.item-row').remove()" class="text-red-600 hover:text-red-800 px-2">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>
    `;
    container.appendChild(row);
}
</script>

<?php
$content = ob_get_clean();
renderPage('Create Procurement Request', 'Create a new procurement request', $content);
?>