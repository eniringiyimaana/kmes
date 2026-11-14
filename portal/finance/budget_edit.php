<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('finance.edit');

$db = Database::getInstance();
$budget_id = (int)($_GET['id'] ?? 0);
$error = '';
$success = '';

if (!$budget_id) {
    header('Location: ' . BASE_URL . '/projects/budgets.php');
    exit;
}

// Get budget data
$sql = "SELECT * FROM budgets WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $budget_id);
$stmt->execute();
$budget = $stmt->get_result()->fetch_assoc();

if (!$budget) {
    header('Location: ' . BASE_URL . '/projects/budgets.php');
    exit;
}

// Get budget items
$items_sql = "SELECT * FROM budget_items WHERE budget_id = ? ORDER BY id ASC";
$items_stmt = $db->prepare($items_sql);
$items_stmt->bind_param("i", $budget_id);
$items_stmt->execute();
$budget_items = $items_stmt->get_result();

// Budget types and statuses
$budget_types = ['organization', 'project', 'enterprise', 'department'];
$statuses = ['draft', 'approved', 'active', 'closed'];

// Get projects for dropdown
$projects = $db->query("SELECT id, project_name FROM projects WHERE status != 'closed' ORDER BY project_name");

// Get enterprises for dropdown
$enterprises = $db->query("SELECT id, enterprise_name FROM enterprises WHERE status != 'closed' ORDER BY enterprise_name");

// Get departments for dropdown (if you have a departments table)
// $departments = $db->query("SELECT id, department_name FROM departments ORDER BY department_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'update_budget') {
        $title = sanitize($_POST['title'] ?? '');
        $budget_type = sanitize($_POST['budget_type'] ?? '');
        $source_id = (int)($_POST['source_id'] ?? 0) ?: null;
        $fiscal_year = sanitize($_POST['fiscal_year'] ?? '');
        $total_amount = (float)($_POST['total_amount'] ?? 0);
        $status = sanitize($_POST['status'] ?? 'draft');
        $notes = sanitize($_POST['notes'] ?? '');
        
        $errors = [];
        if (empty($title)) $errors[] = 'Title is required';
        if (empty($budget_type)) $errors[] = 'Budget type is required';
        if (empty($fiscal_year)) $errors[] = 'Fiscal year is required';
        if ($total_amount <= 0) $errors[] = 'Total amount must be greater than 0';
        
        if (empty($errors)) {
            $sql = "UPDATE budgets SET 
                    title = ?, budget_type = ?, source_id = ?, fiscal_year = ?,
                    total_amount = ?, status = ?, notes = ?
                    WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param(
                "ssisdssi",
                $title,
                $budget_type,
                $source_id,
                $fiscal_year,
                $total_amount,
                $status,
                $notes,
                $budget_id
            );
            
            if ($stmt->execute()) {
                // Log audit
                $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                              VALUES (?, 'updated_budget', 'finance', ?, ?, ?)";
                $audit_stmt = $db->prepare($audit_sql);
                $audit_stmt->bind_param("iiss", $auth->getUserId(), $budget_id, json_encode(['title' => $title]), $_SERVER['REMOTE_ADDR']);
                $audit_stmt->execute();
                
                $_SESSION['flash_message'] = "Budget <strong>$title</strong> updated successfully!";
                $_SESSION['flash_type'] = 'success';
                
                header('Location: ' . BASE_URL . '/finance/budget_view.php?id=' . $budget_id);
                exit;
            } else {
                $error = 'Database error: ' . $db->getConnection()->error;
            }
        } else {
            $error = implode('<br>', $errors);
        }
    } elseif ($action === 'add_item') {
        $item_name = sanitize($_POST['item_name'] ?? '');
        $category = sanitize($_POST['item_category'] ?? '');
        $planned_amount = (float)($_POST['planned_amount'] ?? 0);
        $notes = sanitize($_POST['item_notes'] ?? '');
        
        $errors = [];
        if (empty($item_name)) $errors[] = 'Item name is required';
        if (empty($category)) $errors[] = 'Category is required';
        if ($planned_amount <= 0) $errors[] = 'Planned amount must be greater than 0';
        
        if (empty($errors)) {
            $sql = "INSERT INTO budget_items (budget_id, item_name, category, planned_amount, notes) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("issds", $budget_id, $item_name, $category, $planned_amount, $notes);
            
            if ($stmt->execute()) {
                // Update budget total
                $update_sql = "UPDATE budgets SET total_amount = total_amount + ? WHERE id = ?";
                $update_stmt = $db->prepare($update_sql);
                $update_stmt->bind_param("di", $planned_amount, $budget_id);
                $update_stmt->execute();
                
                $_SESSION['flash_message'] = "Budget item added successfully!";
                $_SESSION['flash_type'] = 'success';
                
                header('Location: ' . BASE_URL . '/finance/budget_edit.php?id=' . $budget_id);
                exit;
            } else {
                $error = 'Database error: ' . $db->getConnection()->error;
            }
        } else {
            $error = implode('<br>', $errors);
        }
    } elseif ($action === 'delete_item') {
        $item_id = (int)($_POST['item_id'] ?? 0);
        
        if ($item_id) {
            // Get item amount to subtract from budget total
            $item_sql = "SELECT planned_amount FROM budget_items WHERE id = ?";
            $item_stmt = $db->prepare($item_sql);
            $item_stmt->bind_param("i", $item_id);
            $item_stmt->execute();
            $item = $item_stmt->get_result()->fetch_assoc();
            
            if ($item) {
                $sql = "DELETE FROM budget_items WHERE id = ?";
                $stmt = $db->prepare($sql);
                $stmt->bind_param("i", $item_id);
                
                if ($stmt->execute()) {
                    // Update budget total
                    $update_sql = "UPDATE budgets SET total_amount = total_amount - ? WHERE id = ?";
                    $update_stmt = $db->prepare($update_sql);
                    $update_stmt->bind_param("di", $item['planned_amount'], $budget_id);
                    $update_stmt->execute();
                    
                    $_SESSION['flash_message'] = "Budget item deleted successfully!";
                    $_SESSION['flash_type'] = 'success';
                    
                    header('Location: ' . BASE_URL . '/finance/budget_edit.php?id=' . $budget_id);
                    exit;
                }
            }
        }
    } elseif ($action === 'update_item') {
        $item_id = (int)($_POST['item_id'] ?? 0);
        $item_name = sanitize($_POST['item_name'] ?? '');
        $category = sanitize($_POST['item_category'] ?? '');
        $planned_amount = (float)($_POST['planned_amount'] ?? 0);
        $actual_amount = (float)($_POST['actual_amount'] ?? 0);
        $item_notes = sanitize($_POST['item_notes'] ?? '');
        
        if ($item_id) {
            // Get old amount for budget total update
            $old_sql = "SELECT planned_amount FROM budget_items WHERE id = ?";
            $old_stmt = $db->prepare($old_sql);
            $old_stmt->bind_param("i", $item_id);
            $old_stmt->execute();
            $old_item = $old_stmt->get_result()->fetch_assoc();
            $old_amount = $old_item['planned_amount'] ?? 0;
            
            $sql = "UPDATE budget_items SET 
                    item_name = ?, category = ?, planned_amount = ?, actual_amount = ?, notes = ?
                    WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("ssddsi", $item_name, $category, $planned_amount, $actual_amount, $item_notes, $item_id);
            
            if ($stmt->execute()) {
                // Update budget total
                $diff = $planned_amount - $old_amount;
                if ($diff != 0) {
                    $update_sql = "UPDATE budgets SET total_amount = total_amount + ? WHERE id = ?";
                    $update_stmt = $db->prepare($update_sql);
                    $update_stmt->bind_param("di", $diff, $budget_id);
                    $update_stmt->execute();
                }
                
                $_SESSION['flash_message'] = "Budget item updated successfully!";
                $_SESSION['flash_type'] = 'success';
                
                header('Location: ' . BASE_URL . '/finance/budget_edit.php?id=' . $budget_id);
                exit;
            }
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>

<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/projects/budgets.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Budget</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($budget['budget_ref']); ?></p>
        </div>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<!-- Budget Edit Form -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Budget Information</h2>
    
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <input type="hidden" name="action" value="update_budget">
        
        <div class="form-group">
            <label class="form-label">Budget Title *</label>
            <input type="text" name="title" class="form-control" 
                   value="<?php echo htmlspecialchars($budget['title']); ?>" required>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Budget Type *</label>
                <select name="budget_type" class="form-control" required>
                    <?php foreach ($budget_types as $t): ?>
                    <option value="<?php echo $t; ?>" <?php echo $budget['budget_type'] === $t ? 'selected' : ''; ?>>
                        <?php echo ucfirst($t); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Fiscal Year *</label>
                <input type="text" name="fiscal_year" class="form-control" 
                       value="<?php echo htmlspecialchars($budget['fiscal_year']); ?>" required
                       placeholder="e.g., 2024-2025">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Source (Project/Enterprise/Department)</label>
                <select name="source_id" class="form-control">
                    <option value="0">-- None --</option>
                    <?php if ($budget['budget_type'] === 'project' || !$budget['budget_type']): ?>
                    <optgroup label="Projects">
                        <?php 
                        $projects->data_seek(0);
                        while ($p = $projects->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $p['id']; ?>" <?php echo $budget['source_id'] == $p['id'] && $budget['budget_type'] === 'project' ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($p['project_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </optgroup>
                    <?php endif; ?>
                    <?php if ($budget['budget_type'] === 'enterprise' || !$budget['budget_type']): ?>
                    <optgroup label="Enterprises">
                        <?php 
                        $enterprises->data_seek(0);
                        while ($e = $enterprises->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $e['id']; ?>" <?php echo $budget['source_id'] == $e['id'] && $budget['budget_type'] === 'enterprise' ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($e['enterprise_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </optgroup>
                    <?php endif; ?>
                </select>
                <p class="text-xs text-gray-500 mt-1">Select the project, enterprise, or department this budget belongs to</p>
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <?php foreach ($statuses as $s): ?>
                    <option value="<?php echo $s; ?>" <?php echo $budget['status'] === $s ? 'selected' : ''; ?>>
                        <?php echo ucfirst($s); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Total Amount (UGX) *</label>
            <input type="number" name="total_amount" class="form-control" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($budget['total_amount']); ?>" required>
            <p class="text-xs text-gray-500 mt-1">This should equal the sum of all budget items</p>
        </div>
        
        <div class="form-group">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="3" class="form-control"><?php echo htmlspecialchars($budget['notes']); ?></textarea>
        </div>
        
        <div class="flex gap-3 mt-4 pt-4 border-t">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-save"></i> Update Budget
            </button>
            <a href="<?php echo BASE_URL; ?>/finance/budget_view.php?id=<?php echo $budget_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </a>
        </div>
    </form>
</div>

<!-- Budget Items -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-lg font-semibold text-gray-800"><i class="fa-solid fa-list"></i> Budget Items</h2>
        <button onclick="showAddItem()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
            <i class="fa-solid fa-plus-circle"></i> Add Item
        </button>
    </div>
    
    <!-- Add Item Form -->
    <div id="addItemForm" class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-4" style="display: none;">
        <h3 class="font-medium text-gray-700 mb-3">Add Budget Item</h3>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="add_item">
            
            <div class="form-group">
                <label class="form-label text-xs">Item Name *</label>
                <input type="text" name="item_name" class="form-control" placeholder="Item name" required>
            </div>
            <div class="form-group">
                <label class="form-label text-xs">Category *</label>
                <input type="text" name="item_category" class="form-control" placeholder="Category" required>
            </div>
            <div class="form-group">
                <label class="form-label text-xs">Amount (UGX) *</label>
                <input type="number" name="planned_amount" class="form-control" step="0.01" min="0.01" placeholder="0.00" required>
            </div>
            <div class="form-group">
                <label class="form-label text-xs">Notes</label>
                <input type="text" name="item_notes" class="form-control" placeholder="Optional notes">
            </div>
            <div class="flex gap-2 col-span-full">
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm">
                    <i class="fa-solid fa-plus"></i> Add Item
                </button>
                <button type="button" onclick="hideAddItem()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm">
                    Cancel
                </button>
            </div>
        </form>
    </div>
    
    <?php if ($budget_items->num_rows === 0): ?>
    <p class="text-gray-500 text-center py-4">No budget items added yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Planned</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Actual</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Notes</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($item = $budget_items->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-800"><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($item['category']); ?></td>
                    <td class="px-4 py-2 text-sm text-right">UGX <?php echo number_format($item['planned_amount']); ?></td>
                    <td class="px-4 py-2 text-sm text-right <?php echo $item['actual_amount'] > $item['planned_amount'] ? 'text-red-600' : 'text-green-600'; ?>">
                        UGX <?php echo number_format($item['actual_amount']); ?>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($item['notes'] ?? '-'); ?></td>
                    <td class="px-4 py-2">
                        <div class="flex gap-1">
                            <button onclick="editItem(<?php echo htmlspecialchars(json_encode($item)); ?>)" 
                                    class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-solid fa-pencil"></i>
                            </button>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this budget item?')">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="action" value="delete_item">
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot class="bg-gray-50 font-bold">
                <tr>
                    <td colspan="2" class="px-4 py-2 text-right">Total:</td>
                    <td class="px-4 py-2 text-right text-blue-600">UGX <?php echo number_format($budget['total_amount']); ?></td>
                    <td class="px-4 py-2 text-right text-green-600">UGX <?php echo number_format($budget['actual_spent']); ?></td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Edit Item Modal -->
<div id="editItemModal" class="modal">
    <div class="modal-content">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Budget Item</h3>
            <button onclick="closeEditItem()" class="text-gray-500 hover:text-gray-700 text-xl">&times;</button>
        </div>
        <form method="POST" id="editItemForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="update_item">
            <input type="hidden" name="item_id" id="editItemId">
            
            <div class="form-group">
                <label class="form-label">Item Name *</label>
                <input type="text" name="item_name" id="editItemName" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Category *</label>
                <input type="text" name="item_category" id="editItemCategory" class="form-control" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Planned Amount (UGX) *</label>
                    <input type="number" name="planned_amount" id="editItemPlanned" class="form-control" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Actual Amount (UGX)</label>
                    <input type="number" name="actual_amount" id="editItemActual" class="form-control" step="0.01" min="0">
                    <p class="text-xs text-amber-600 mt-1"><i class="fa-solid fa-triangle-exclamation"></i> Editing this overrides the accumulated total. Normally use <strong>Record Spending</strong> — it adds automatically.</p>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Notes</label>
                <input type="text" name="item_notes" id="editItemNotes" class="form-control">
            </div>
            
            <div class="flex gap-3 mt-4 pt-4 border-t">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                    <i class="fa-solid fa-save"></i> Update Item
                </button>
                <button type="button" onclick="closeEditItem()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function showAddItem() {
    document.getElementById('addItemForm').style.display = 'block';
    document.getElementById('addItemForm').scrollIntoView({ behavior: 'smooth' });
}

function hideAddItem() {
    document.getElementById('addItemForm').style.display = 'none';
}

function editItem(item) {
    document.getElementById('editItemId').value = item.id;
    document.getElementById('editItemName').value = item.item_name;
    document.getElementById('editItemCategory').value = item.category;
    document.getElementById('editItemPlanned').value = item.planned_amount;
    document.getElementById('editItemActual').value = item.actual_amount || 0;
    document.getElementById('editItemNotes').value = item.notes || '';
    document.getElementById('editItemModal').classList.add('active');
}

function closeEditItem() {
    document.getElementById('editItemModal').classList.remove('active');
}

document.getElementById('editItemModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeEditItem();
});
</script>

<style>
.modal { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none; align-items: center; justify-content: center; padding: 20px; }
.modal.active { display: flex; }
.modal-content { background: white; border-radius: 12px; padding: 24px; max-width: 600px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Edit Budget', 'Edit budget details and items', $content);
?>