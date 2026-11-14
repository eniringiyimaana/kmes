<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('finance.view');

$db = Database::getInstance();

// Get budget_id from URL
$budget_id = (int)($_GET['budget_id'] ?? 0);
$error = '';
$success = '';

// If no budget_id, show list of all budget items across all budgets
if (!$budget_id) {
    // Get all budget items with budget info
    $search = sanitize($_GET['search'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;
    
    $where_conditions = [];
    $params = [];
    $types = '';
    
    if ($search) {
        $where_conditions[] = "(bi.item_name LIKE ? OR bi.category LIKE ? OR b.title LIKE ?)";
        $search_param = "%$search%";
        $params = array_merge($params, [$search_param, $search_param, $search_param]);
        $types .= 'sss';
    }
    
    $where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Get total count
    $count_sql = "SELECT COUNT(*) as total FROM budget_items bi 
                  LEFT JOIN budgets b ON bi.budget_id = b.id $where";
    $count_stmt = $db->prepare($count_sql);
    if ($params) {
        $count_stmt->bind_param($types, ...$params);
    }
    $count_stmt->execute();
    $total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $total_pages = ceil($total / $limit);
    
    // Get budget items
    $sql = "SELECT bi.*, b.title as budget_title, b.budget_ref, b.status as budget_status
            FROM budget_items bi
            LEFT JOIN budgets b ON bi.budget_id = b.id
            $where
            ORDER BY bi.created_at DESC
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $items = $stmt->get_result();
    
    // Stats
    $total_items = getCount('budget_items');
    $total_planned = getSum('budget_items', 'planned_amount');
    $total_actual = getSum('budget_items', 'actual_amount');
    
    ob_start(); ?>
    <div class="mb-6">
        <div class="flex flex-wrap items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-list"></i> Budget Items</h1>
                <p class="text-gray-500 text-sm">Manage budget line items across all budgets</p>
            </div>
            <div class="flex gap-2">
                <a href="<?php echo BASE_URL; ?>/finance/budgets.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                    <i class="fa-solid fa-arrow-left"></i> Back to Budgets
                </a>
            </div>
        </div>
    </div>
    
    <!-- Stats -->
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="stat-card">
            <p class="text-gray-500 text-sm">Total Items</p>
            <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_items); ?></p>
        </div>
        <div class="stat-card">
            <p class="text-gray-500 text-sm">Total Planned</p>
            <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_planned); ?></p>
        </div>
        <div class="stat-card">
            <p class="text-gray-500 text-sm">Total Actual</p>
            <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_actual); ?></p>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
        <form method="GET" class="flex flex-wrap gap-3">
            <div class="flex-1 min-w-[200px]">
                <input type="text" name="search" placeholder="Search by item name, category, or budget..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
            <a href="<?php echo BASE_URL; ?>/finance/budget_items.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
                <i class="fa-solid fa-undo"></i> Reset
            </a>
        </form>
    </div>
    
    <!-- Items Table -->
    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Budget</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Planned</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actual</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Variance</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if ($items->num_rows === 0): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                            <i class="fa-solid fa-list text-4xl block mb-2 text-gray-300"></i>
                            No budget items found.
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php while ($item = $items->fetch_assoc()): 
                        $variance = $item['planned_amount'] - $item['actual_amount'];
                    ?>
                    <tr>
                        <td class="px-4 py-3 font-medium text-gray-800"><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <a href="<?php echo BASE_URL; ?>/finance/budget_view.php?id=<?php echo $item['budget_id']; ?>" class="text-blue-600 hover:underline">
                                <?php echo htmlspecialchars($item['budget_ref'] ?? 'N/A'); ?>
                            </a>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($item['category']); ?></td>
                        <td class="px-4 py-3 text-sm text-right text-gray-600">UGX <?php echo number_format($item['planned_amount']); ?></td>
                        <td class="px-4 py-3 text-sm text-right text-red-600">UGX <?php echo number_format($item['actual_amount']); ?></td>
                        <td class="px-4 py-3 text-sm text-right <?php echo $variance >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                            UGX <?php echo number_format($variance); ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex gap-2">
                                <a href="<?php echo BASE_URL; ?>/finance/budget_item_edit.php?id=<?php echo $item['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                    <i class="fa-solid fa-pencil"></i>
                                </a>
                                <a href="#" onclick="confirmDelete(<?php echo $item['id']; ?>)" class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($total_pages > 1): ?>
        <div class="px-4 py-3 border-t border-gray-200 flex items-center justify-between">
            <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
            <div class="flex gap-1">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                   class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Delete Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
            <p class="text-gray-600 mb-4">Are you sure you want to delete this budget item? This action cannot be undone.</p>
            <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/finance/budget_item_delete.php">
                <?php echo CSRF::getTokenField(); ?>
                <input type="hidden" name="id" id="deleteItemId">
                <div class="flex gap-3">
                    <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                    <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    function confirmDelete(id) {
        document.getElementById('deleteItemId').value = id;
        document.getElementById('deleteModal').classList.add('active');
    }
    function closeDelete() {
        document.getElementById('deleteModal').classList.remove('active');
    }
    document.getElementById('deleteModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeDelete();
    });
    </script>
    
    <style>
    .modal { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none; align-items: center; justify-content: center; }
    .modal.active { display: flex; }
    .modal-content { background: white; border-radius: 12px; padding: 24px; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; }
    </style>
    
    <?php
    $content = ob_get_clean();
    renderPage('Budget Items', 'Manage budget line items across all budgets', $content);
    exit;
}

// ============================================================
// If budget_id is provided, show items for that specific budget
// ============================================================

// Get budget info
$budget = $db->query("SELECT * FROM budgets WHERE id = $budget_id")->fetch_assoc();
if (!$budget) {
    header('Location: ' . BASE_URL . '/finance/budgets.php');
    exit;
}

// Get budget items
$items = $db->query("SELECT * FROM budget_items WHERE budget_id = $budget_id ORDER BY category, item_name");

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $item_name = sanitize($_POST['item_name'] ?? '');
        $category = sanitize($_POST['category'] ?? '');
        $planned_amount = (float)($_POST['planned_amount'] ?? 0);
        $actual_amount = 0; // actuals come only from recorded spending (Record Spending)
        $notes = sanitize($_POST['notes'] ?? '');
        
        $errors = [];
        if (empty($item_name)) $errors[] = 'Item name is required';
        if (empty($category)) $errors[] = 'Category is required';
        if ($planned_amount <= 0) $errors[] = 'Planned amount must be greater than zero';
        
        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO budget_items (budget_id, item_name, category, planned_amount, actual_amount, notes) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issdds", $budget_id, $item_name, $category, $planned_amount, $actual_amount, $notes);
            $stmt->execute();
            
            // Update budget actual_spent
            updateBudgetActual($budget_id);
            
            $_SESSION['flash_message'] = "Budget item added successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/finance/budget_items.php?budget_id=' . $budget_id);
            exit;
        } else {
            $error = implode('<br>', $errors);
        }
    } elseif ($action === 'delete') {
        $item_id = (int)($_POST['item_id'] ?? 0);
        if ($item_id) {
            $stmt = $db->prepare("DELETE FROM budget_items WHERE id = ? AND budget_id = ?");
            $stmt->bind_param("ii", $item_id, $budget_id);
            $stmt->execute();
            
            updateBudgetActual($budget_id);
            
            $_SESSION['flash_message'] = "Budget item deleted successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/finance/budget_items.php?budget_id=' . $budget_id);
            exit;
        }
    }
}

function updateBudgetActual($budget_id) {
    recalcBudgetSpending($budget_id); // recomputes budget total + cascades to parent project
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/finance/budget_view.php?id=<?php echo $budget_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Budget
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-list"></i> Budget Items</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($budget['budget_ref']); ?> - <?php echo htmlspecialchars($budget['title']); ?></p>
        </div>
        <div class="flex gap-2">
            <?php if ($auth->hasPermission('finance.edit') && $budget['status'] !== 'closed'): ?>
            <button onclick="showAddForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Add Item
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Add Item Form -->
<div id="addForm" class="bg-white rounded-lg border border-gray-200 p-6 mb-6" style="display: none;">
    <h2 class="text-lg font-semibold text-gray-800 mb-4">Add Budget Item</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <input type="hidden" name="action" value="add">
        
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Item Name *</label>
                <input type="text" name="item_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Category *</label>
                <select name="category" class="form-control" required>
                    <option value="">Select Category</option>
                    <option value="Salaries">Salaries</option>
                    <option value="Operations">Operations</option>
                    <option value="Materials">Materials</option>
                    <option value="Transport">Transport</option>
                    <option value="Training">Training</option>
                    <option value="Equipment">Equipment</option>
                    <option value="Administrative">Administrative</option>
                    <option value="Other">Other</option>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Planned Amount (UGX) *</label>
                <input type="number" name="planned_amount" class="form-control" step="0.01" min="0.01" required>
            </div>
            <div class="form-group">
                <label class="form-label">Actual Amount (UGX)</label>
                <input type="text" class="form-control bg-gray-100" value="UGX 0" disabled>
                <p class="text-xs text-gray-500 mt-1">Actuals start at 0 — use <strong>Record Spending</strong> to record expenditure.</p>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="2" class="form-control"></textarea>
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
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Planned</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actual</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Variance</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($items->num_rows === 0): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-list text-4xl block mb-2 text-gray-300"></i>
                        No budget items found.
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($item = $items->fetch_assoc()): 
                    $variance = $item['planned_amount'] - $item['actual_amount'];
                ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800"><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($item['category']); ?></td>
                    <td class="px-4 py-3 text-sm text-right text-gray-600">UGX <?php echo number_format($item['planned_amount']); ?></td>
                    <td class="px-4 py-3 text-sm text-right text-red-600">UGX <?php echo number_format($item['actual_amount']); ?></td>
                    <td class="px-4 py-3 text-sm text-right <?php echo $variance >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($variance); ?>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <?php if ($auth->hasPermission('finance.edit') && $budget['status'] !== 'closed'): ?>
                            <a href="<?php echo BASE_URL; ?>/finance/budget_spend.php?budget_id=<?php echo $budget_id; ?>&item_id=<?php echo $item['id']; ?>&redirect=<?php echo urlencode('/finance/budget_items.php?budget_id=' . $budget_id); ?>"
                               class="text-emerald-600 hover:text-emerald-800 text-sm" title="Record spending on this item">
                                <i class="fa-solid fa-money-bill-transfer"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/finance/budget_item_edit.php?id=<?php echo $item['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-solid fa-pencil"></i>
                            </a>
                            <form method="POST" onsubmit="return confirm('Delete this item?')">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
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
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
</style>

<?php
$content = ob_get_clean();
renderPage('Budget Items', 'Manage budget items', $content);
?>