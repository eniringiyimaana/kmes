<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('finance.edit');

$db = Database::getInstance();
$item_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$item_id) {
    header('Location: ' . BASE_URL . '/finance/budget_items.php');
    exit;
}

// Get item data
$sql = "SELECT bi.*, b.budget_ref, b.title, b.id as budget_id, b.status as budget_status
        FROM budget_items bi
        LEFT JOIN budgets b ON bi.budget_id = b.id
        WHERE bi.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $item_id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();

if (!$item || $item['budget_status'] === 'closed') {
    $_SESSION['flash_message'] = "Cannot edit items in closed budgets.";
    $_SESSION['flash_type'] = 'warning';
    header('Location: ' . BASE_URL . '/finance/budget_items.php?budget_id=' . ($item['budget_id'] ?? 0));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $item_name = sanitize($_POST['item_name'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $planned_amount = (float)($_POST['planned_amount'] ?? 0);
    $actual_amount = (float)($_POST['actual_amount'] ?? 0);
    $notes = sanitize($_POST['notes'] ?? '');
    
    $errors = [];
    if (empty($item_name)) $errors[] = 'Item name is required';
    if (empty($category)) $errors[] = 'Category is required';
    if ($planned_amount <= 0) $errors[] = 'Planned amount must be greater than zero';
    
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE budget_items SET 
                              item_name = ?, category = ?, planned_amount = ?, actual_amount = ?, notes = ?
                              WHERE id = ?");
        $stmt->bind_param("ssddsi", $item_name, $category, $planned_amount, $actual_amount, $notes, $item_id);
        $stmt->execute();
        
        // Update budget actual_spent
        updateBudgetActual($item['budget_id']);
        
        $_SESSION['flash_message'] = "Budget item updated successfully!";
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . BASE_URL . '/finance/budget_items.php?budget_id=' . $item['budget_id']);
        exit;
    } else {
        $error = implode('<br>', $errors);
    }
}

function updateBudgetActual($budget_id) {
    recalcBudgetSpending($budget_id); // recomputes budget total + cascades to parent project
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/finance/budget_items.php?budget_id=<?php echo $item['budget_id']; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Budget Items
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Budget Item</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($item['budget_ref']); ?> - <?php echo htmlspecialchars($item['title']); ?></p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Item Name *</label>
            <input type="text" name="item_name" class="form-control" value="<?php echo htmlspecialchars($item['item_name']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Category *</label>
            <select name="category" class="form-control" required>
                <option value="">Select Category</option>
                <option value="Salaries" <?php echo $item['category'] === 'Salaries' ? 'selected' : ''; ?>>Salaries</option>
                <option value="Operations" <?php echo $item['category'] === 'Operations' ? 'selected' : ''; ?>>Operations</option>
                <option value="Materials" <?php echo $item['category'] === 'Materials' ? 'selected' : ''; ?>>Materials</option>
                <option value="Transport" <?php echo $item['category'] === 'Transport' ? 'selected' : ''; ?>>Transport</option>
                <option value="Training" <?php echo $item['category'] === 'Training' ? 'selected' : ''; ?>>Training</option>
                <option value="Equipment" <?php echo $item['category'] === 'Equipment' ? 'selected' : ''; ?>>Equipment</option>
                <option value="Administrative" <?php echo $item['category'] === 'Administrative' ? 'selected' : ''; ?>>Administrative</option>
                <option value="Other" <?php echo $item['category'] === 'Other' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Planned Amount (UGX) *</label>
            <input type="number" name="planned_amount" class="form-control" step="0.01" min="0.01" 
                   value="<?php echo htmlspecialchars($item['planned_amount']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Actual Amount (UGX)</label>
            <input type="number" name="actual_amount" class="form-control" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($item['actual_amount']); ?>">
            <p class="text-xs text-amber-600 mt-1"><i class="fa-solid fa-triangle-exclamation"></i> Editing this overrides the accumulated total. Normally use <strong>Record Spending</strong> on the budget page — it adds to this item automatically.</p>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="2" class="form-control"><?php echo htmlspecialchars($item['notes']); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Item
        </button>
        <a href="<?php echo BASE_URL; ?>/finance/budget_items.php?budget_id=<?php echo $item['budget_id']; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Edit Budget Item', 'Update budget item details', $content);
?>