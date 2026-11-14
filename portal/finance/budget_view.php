<?php
require_once __DIR__ . '/../includes/page_start.php';
// $auth->requirePermission('finance.view');

$db = Database::getInstance();
$budget_id = (int)($_GET['id'] ?? 0);

if (!$budget_id) {
    header('Location: ' . BASE_URL . '/finance/budgets.php');
    exit;
}

$sql = "SELECT b.*,
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name,
               CONCAT(a.first_name, ' ', a.last_name) as approved_by_name
        FROM budgets b
        LEFT JOIN users u ON b.created_by = u.id
        LEFT JOIN users a ON b.approved_by = a.id
        WHERE b.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $budget_id);
$stmt->execute();
$budget = $stmt->get_result()->fetch_assoc();

if (!$budget) {
    header('Location: ' . BASE_URL . '/finance/budgets.php');
    exit;
}

// Get budget items
$items_sql = "SELECT * FROM budget_items WHERE budget_id = ?";
$items_stmt = $db->prepare($items_sql);
$items_stmt->bind_param("i", $budget_id);
$items_stmt->execute();
$items = $items_stmt->get_result();

// Get spending transactions linked to this budget (recorded via budget_spend.php)
$spend_sql = "SELECT t.transaction_ref, t.transaction_date, t.amount, t.category, t.description,
                     t.payment_method, t.status, CONCAT(u.first_name, ' ', u.last_name) AS recorded_by
              FROM financial_transactions t
              LEFT JOIN users u ON t.created_by = u.id
              WHERE t.source_type = 'budget' AND t.source_id = ?
              ORDER BY t.transaction_date DESC, t.id DESC
              LIMIT 10";
$spend_stmt = $db->prepare($spend_sql);
$spend_stmt->bind_param("i", $budget_id);
$spend_stmt->execute();
$spending = $spend_stmt->get_result();

$variance = $budget['total_amount'] - $budget['actual_spent'];
$percentage = $budget['total_amount'] > 0 ? ($budget['actual_spent'] / $budget['total_amount']) * 100 : 0;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/finance/budgets.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Budgets
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($budget['budget_ref']); ?></span>
                <span class="text-sm bg-<?php echo $budget['status'] === 'active' ? 'green' : ($budget['status'] === 'approved' ? 'blue' : ($budget['status'] === 'closed' ? 'red' : 'gray')); ?>-100 text-<?php echo $budget['status'] === 'active' ? 'green' : ($budget['status'] === 'approved' ? 'blue' : ($budget['status'] === 'closed' ? 'red' : 'gray')); ?>-600 px-2 py-1 rounded">
                    <?php echo ucfirst($budget['status']); ?>
                </span>
                <span class="text-sm bg-purple-100 text-purple-600 px-2 py-1 rounded"><?php echo ucfirst($budget['budget_type']); ?></span>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($budget['title']); ?></h1>
            <p class="text-gray-500 text-sm">Fiscal Year: <?php echo $budget['fiscal_year']; ?></p>
        </div>
        <div class="flex gap-2">
            <?php $csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32)); $_SESSION['csrf_token'] = $csrf_token; ?>
            <?php if ($auth->hasPermission('finance.edit') && $budget['status'] !== 'closed'): ?>
            <a href="<?php echo BASE_URL; ?>/finance/budget_edit.php?id=<?php echo $budget['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <a href="<?php echo BASE_URL; ?>/finance/budget_spend.php?budget_id=<?php echo $budget['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-money-bill-transfer"></i> Record Spending
            </a>
            <a href="<?php echo BASE_URL; ?>/finance/budget_items.php?budget_id=<?php echo $budget['id']; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-list"></i> Manage Items
            </a>
            <?php endif; ?>
            <?php if ($auth->hasPermission('finance.delete')): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/finance/budget_delete.php" class="inline"
                  onsubmit="return confirm('Delete budget <?php echo htmlspecialchars($budget['budget_ref']); ?>?<?php echo (float)$budget['actual_spent'] > 0 ? ' It has recorded spending, so it will be closed instead.' : ' Its items will also be removed. This cannot be undone.'; ?>');">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="budget_id" value="<?php echo $budget['id']; ?>">
                <input type="hidden" name="redirect" value="/finance/budgets.php">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                    <i class="fa-solid fa-trash-can"></i> Delete
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Budget Summary -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Budget</p>
        <p class="text-2xl font-bold text-gray-800">UGX <?php echo number_format($budget['total_amount']); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Actual Spent</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($budget['actual_spent']); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Remaining</p>
        <p class="text-2xl font-bold <?php echo $variance >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
            UGX <?php echo number_format($variance); ?>
        </p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Utilization</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($percentage, 1); ?>%</p>
        <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
            <div class="bg-<?php echo $percentage > 90 ? 'red' : ($percentage > 70 ? 'yellow' : 'blue'); ?>-600 h-2 rounded-full" style="width: <?php echo min($percentage, 100); ?>%"></div>
        </div>
    </div>
</div>

<!-- Budget Items -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Budget Items</h3>
    
    <?php if ($items->num_rows === 0): ?>
    <p class="text-gray-500">No budget items added yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Item</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Category</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Planned</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Actual</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Variance</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($item = $items->fetch_assoc()): 
                    $item_variance = $item['planned_amount'] - $item['actual_amount'];
                    $item_percentage = $item['planned_amount'] > 0 ? ($item['actual_amount'] / $item['planned_amount']) * 100 : 0;
                ?>
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-800"><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($item['category']); ?></td>
                    <td class="px-4 py-2 text-sm text-right">UGX <?php echo number_format($item['planned_amount']); ?></td>
                    <td class="px-4 py-2 text-sm text-right text-red-600">UGX <?php echo number_format($item['actual_amount']); ?></td>
                    <td class="px-4 py-2 text-sm text-right <?php echo $item_variance >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($item_variance); ?>
                    </td>
                    <td class="px-4 py-2">
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-<?php echo $item_percentage > 90 ? 'red' : ($item_percentage > 70 ? 'yellow' : 'blue'); ?>-600 h-2 rounded-full" style="width: <?php echo min($item_percentage, 100); ?>%"></div>
                        </div>
                        <span class="text-xs text-gray-500"><?php echo number_format($item_percentage, 1); ?>%</span>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Spending History -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mt-6">
    <div class="flex justify-between items-center mb-4">
        <h3 class="font-semibold text-gray-700">Spending History</h3>
        <?php if ($auth->hasPermission('finance.edit') && $budget['status'] !== 'closed'): ?>
        <a href="<?php echo BASE_URL; ?>/finance/budget_spend.php?budget_id=<?php echo $budget_id; ?>" class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1">
            <i class="fa-solid fa-plus"></i> Record Spending
        </a>
        <?php endif; ?>
    </div>
    <?php if ($spending->num_rows === 0): ?>
    <p class="text-gray-500 text-sm">No spending has been recorded against this budget yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Date</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Reference</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Description</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Category</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Method</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Amount</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Recorded By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($sp = $spending->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($sp['transaction_date']); ?></td>
                    <td class="px-4 py-2 font-mono text-xs text-gray-600"><?php echo htmlspecialchars($sp['transaction_ref']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-800"><?php echo htmlspecialchars($sp['description']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($sp['category']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $sp['payment_method']))); ?></td>
                    <td class="px-4 py-2 text-sm text-right text-red-600 font-medium">UGX <?php echo number_format($sp['amount']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-500"><?php echo htmlspecialchars($sp['recorded_by'] ?? '-'); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Budget Details', 'View budget details', $content);
?>