<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('procurement.edit');

$db = Database::getInstance();
$request_id = (int)($_GET['request_id'] ?? 0);
$error = '';

if (!$request_id) {
    header('Location: ' . BASE_URL . '/procurement/index.php');
    exit;
}

// Get request info
$request = $db->query("SELECT * FROM procurement_requests WHERE id = $request_id")->fetch_assoc();

if (!$request) {
    header('Location: ' . BASE_URL . '/procurement/index.php');
    exit;
}

// Get items
$items = $db->query("SELECT * FROM procurement_items WHERE request_id = $request_id");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $item_name = sanitize($_POST['item_name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $quantity = (float)($_POST['quantity'] ?? 0);
        $unit = sanitize($_POST['unit'] ?? 'piece');
        $unit_price = (float)($_POST['unit_price'] ?? 0);
        
        $errors = [];
        if (empty($item_name)) $errors[] = 'Item name is required';
        if ($quantity <= 0) $errors[] = 'Quantity must be greater than zero';
        if ($unit_price <= 0) $errors[] = 'Unit price must be greater than zero';
        
        if (empty($errors)) {
            $total_price = $quantity * $unit_price;
            
            $stmt = $db->prepare("INSERT INTO procurement_items (request_id, item_name, description, quantity, unit, unit_price, total_price) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issdsdd", $request_id, $item_name, $description, $quantity, $unit, $unit_price, $total_price);
            $stmt->execute();
            
            // Update estimated cost
            updateEstimatedCost($request_id);
            
            $_SESSION['flash_message'] = "Item added successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/procurement/items.php?request_id=' . $request_id);
            exit;
        } else {
            $error = implode('<br>', $errors);
        }
    } elseif ($action === 'delete') {
        $item_id = (int)($_POST['item_id'] ?? 0);
        if ($item_id) {
            $stmt = $db->prepare("DELETE FROM procurement_items WHERE id = ? AND request_id = ?");
            $stmt->bind_param("ii", $item_id, $request_id);
            $stmt->execute();
            
            updateEstimatedCost($request_id);
            
            $_SESSION['flash_message'] = "Item deleted successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/procurement/items.php?request_id=' . $request_id);
            exit;
        }
    }
}

function updateEstimatedCost($request_id) {
    $db = Database::getInstance();
    $total = $db->query("SELECT SUM(total_price) as total FROM procurement_items WHERE request_id = $request_id")->fetch_assoc();
    $cost = $total['total'] ?? 0;
    
    $stmt = $db->prepare("UPDATE procurement_requests SET estimated_cost = ? WHERE id = ?");
    $stmt->bind_param("di", $cost, $request_id);
    $stmt->execute();
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/procurement/view.php?id=<?php echo $request_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Request
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-list"></i> Procurement Items</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($request['request_ref']); ?> - <?php echo htmlspecialchars($request['title']); ?></p>
        </div>
        <div class="flex gap-2">
            <?php if (in_array($request['status'], ['draft', 'submitted']) && $auth->hasPermission('procurement.edit')): ?>
            <button onclick="showAddForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Add Item
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<!-- Add Item Form -->
<div id="addForm" class="bg-white rounded-lg border border-gray-200 p-6 mb-6" style="display: none;">
    <h2 class="text-lg font-semibold text-gray-800 mb-4">Add Procurement Item</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <input type="hidden" name="action" value="add">
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Item Name *</label>
                <input type="text" name="item_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Description</label>
                <input type="text" name="description" class="form-control">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Quantity *</label>
                <input type="number" name="quantity" class="form-control" step="0.01" min="0.01" required>
            </div>
            <div class="form-group">
                <label class="form-label">Unit</label>
                <select name="unit" class="form-control">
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
        </div>
        
        <div class="form-group">
            <label class="form-label">Unit Price (UGX) *</label>
            <input type="number" name="unit_price" class="form-control" step="0.01" min="0.01" required>
        </div>
        
        <div class="flex gap-3 mt-4 pt-4 border-t">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-save"></i> Add Item
            </button>
            <button type="button" onclick="hideAddForm()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </button>
        </div>
    </form>
</div>

<!-- Items Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Qty</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unit</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Unit Price</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($items->num_rows === 0): ?>
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-box text-4xl block mb-2 text-gray-300"></i>
                        No items added yet.
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($item = $items->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800"><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($item['description'] ?? '-'); ?></td>
                    <td class="px-4 py-3 text-sm text-right"><?php echo number_format($item['quantity'], 2); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo ucfirst(htmlspecialchars($item['unit'])); ?></td>
                    <td class="px-4 py-3 text-sm text-right">UGX <?php echo number_format($item['unit_price']); ?></td>
                    <td class="px-4 py-3 text-sm text-right font-medium">UGX <?php echo number_format($item['total_price']); ?></td>
                    <td class="px-4 py-3">
                        <?php if (in_array($request['status'], ['draft', 'submitted']) && $auth->hasPermission('procurement.edit')): ?>
                        <form method="POST" onsubmit="return confirm('Delete this item?')">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($items->num_rows > 0): ?>
                <tr class="bg-gray-50 font-bold">
                    <td colspan="5" class="px-4 py-3 text-right">Total:</td>
                    <td class="px-4 py-3 text-right text-blue-600">UGX <?php echo number_format($request['estimated_cost']); ?></td>
                    <td></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function showAddForm() {
    document.getElementById('addForm').style.display = 'block';
    document.getElementById('addForm').scrollIntoView({ behavior: 'smooth' });
}
function hideAddForm() {
    document.getElementById('addForm').style.display = 'none';
}
</script>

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
renderPage('Procurement Items', 'Manage procurement items', $content);
?>