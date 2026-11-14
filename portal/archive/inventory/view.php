<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('inventory.view');

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/inventory/index.php');
    exit;
}

// Fetch item with enterprise info
$item = $db->query("SELECT i.*, e.enterprise_name
                    FROM inventory_items i
                    LEFT JOIN enterprises e ON i.enterprise_id = e.id
                    WHERE i.id = $id")->fetch_assoc();

if (!$item) {
    header('Location: ' . BASE_URL . '/inventory/index.php');
    exit;
}

$can_edit = $auth->hasPermission('inventory.edit');
$can_delete = $auth->hasPermission('inventory.delete');

// Get category info
$cat = $db->query("SELECT icon, color FROM inventory_categories WHERE category_name = '" . $db->escape($item['category']) . "' LIMIT 1")->fetch_assoc();

// Get recent transactions
$txns = $db->query("SELECT it.*, i.item_name
                    FROM inventory_transactions it
                    LEFT JOIN inventory_items i ON it.item_id = i.id
                    WHERE it.item_id = $id
                    ORDER BY it.created_at DESC
                    LIMIT 20");

// Stats
$low_stock = $item['current_quantity'] <= $item['minimum_quantity'] && $item['minimum_quantity'] > 0;
$total_value = $item['current_quantity'] * $item['unit_cost'];

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>

<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/inventory/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fa-solid fa-box-open"></i> <?php echo htmlspecialchars($item['item_name']); ?>
            </h1>
            <p class="text-gray-500 text-sm">
                <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-mono">
                    <?php echo htmlspecialchars($item['item_code']); ?>
                </span>
                <?php echo getStatusBadge($item['status']); ?>
                <?php if ($low_stock): ?>
                <span class="text-xs bg-red-100 text-red-800 px-2 py-0.5 rounded ml-1">Low Stock</span>
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-4 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Current Stock</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($item['current_quantity']); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Minimum Stock</p>
        <p class="text-2xl font-bold text-gray-500"><?php echo number_format($item['minimum_quantity']); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Value</p>
        <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($total_value); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Unit Cost / Selling Price</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($item['unit_cost']); ?> / <?php echo number_format($item['selling_price']); ?></p>
    </div>
</div>


<!-- Item Details -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-info-circle"></i> Item Details</h3>
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                <div>
                    <dt class="text-gray-500">Item Name</dt>
                    <dd class="font-medium text-gray-800"><?php echo htmlspecialchars($item['item_name']); ?></dd>
                </div>
                <div>
                    <dt class="text-gray-500">Item Code</dt>
                    <dd class="font-medium text-gray-800"><?php echo htmlspecialchars($item['item_code']); ?></dd>
                </div>
                <div>
                    <dt class="text-gray-500">Category</dt>
                    <dd class="font-medium text-gray-800"><?php echo htmlspecialchars($item['category']); ?></dd>
                </div>
                <div>
                    <dt class="text-gray-500">Unit</dt>
                    <dd class="font-medium text-gray-800"><?php echo htmlspecialchars($item['unit']); ?></dd>
                </div>
                <div>
                    <dt class="text-gray-500">Location</dt>
                    <dd class="font-medium text-gray-800"><?php echo htmlspecialchars($item['location'] ?? '-'); ?></dd>
                </div>
                <div>
                    <dt class="text-gray-500">Enterprise</dt>
                    <dd class="font-medium text-gray-800"><?php echo htmlspecialchars($item['enterprise_name'] ?? '-'); ?></dd>
                </div>
            </dl>
            <?php if ($item['description']): ?>
            <div class="mt-4">
                <dt class="text-gray-500">Description</dt>
                <dd class="font-medium text-gray-800 mt-1"><?php echo nl2br(htmlspecialchars($item['description'])); ?></dd>
            </div>
            <?php endif; ?>
        </div>

        <!-- Transactions -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800">
                    <i class="fa-solid fa-history"></i> Transaction History
                </h3>
                <a href="<?php echo BASE_URL; ?>/inventory/transactions.php?item_id=<?php echo $id; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                    <i class="fa-solid fa-arrow-right"></i> View All
                </a>
            </div>
            <?php if ($txns->num_rows === 0): ?>
            <p class="text-gray-500 text-sm">No transactions recorded for this item.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="text-left py-2 text-xs font-medium text-gray-500">Date</th>
                            <th class="text-left py-2 text-xs font-medium text-gray-500">Type</th>
                            <th class="text-right py-2 text-xs font-medium text-gray-500">Qty</th>
                            <th class="text-right py-2 text-xs font-medium text-gray-500">Unit Price</th>
                            <th class="text-right py-2 text-xs font-medium text-gray-500">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($t = $txns->fetch_assoc()): ?>
                        <tr class="border-b border-gray-100">
                            <td class="py-2"><?php echo formatDate($t['transaction_date']); ?></td>
                            <td class="py-2"><?php echo ucfirst($t['transaction_type']); ?></td>
                            <td class="py-2 text-right"><?php echo number_format($t['quantity']); ?></td>
                            <td class="py-2 text-right">UGX <?php echo number_format($t['unit_price'], 2); ?></td>
                            <td class="py-2 text-right">UGX <?php echo number_format($t['total_value'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>


    <!-- Sidebar: Actions & Info -->
    <div class="space-y-6">
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Actions</h3>
            <div class="space-y-2">
                <?php if ($can_edit): ?>
                <a href="<?php echo BASE_URL; ?>/inventory/edit.php?id=<?php echo $item['id']; ?>" class="flex items-center gap-2 text-gray-700 hover:bg-gray-50 p-2 rounded-lg">
                    <i class="fa-solid fa-pencil"></i> Edit Item
                </a>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>/inventory/transactions.php?item_id=<?php echo $item['id']; ?>" class="flex items-center gap-2 text-gray-700 hover:bg-gray-50 p-2 rounded-lg">
                    <i class="fa-solid fa-history"></i> Transaction History
                </a>
                <a href="<?php echo BASE_URL; ?>/inventory/stock_take.php?item_id=<?php echo $item['id']; ?>" class="flex items-center gap-2 text-gray-700 hover:bg-gray-50 p-2 rounded-lg">
                    <i class="fa-solid fa-clipboard-check"></i> Stock Take
                </a>
                <?php if ($can_delete): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>/inventory/delete.php" class="inline w-full">
                    <?php echo CSRF::getTokenField(); ?>
                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                    <button type="submit" onclick="return confirm('Delete this item? This action cannot be undone.')" class="w-full flex items-center gap-2 text-red-700 hover:bg-red-50 p-2 rounded-lg">
                        <i class="fa-solid fa-trash-can"></i> Delete Item
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Inventory Info</h3>
            <table class="w-full text-sm">
                <tbody>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Item ID</th>
                        <td class="text-left py-2 text-gray-700">#<?php echo $item['id']; ?></td>
                    </tr>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Unit Cost</th>
                        <td class="text-left py-2 text-gray-700">UGX <?php echo number_format($item['unit_cost'], 2); ?></td>
                    </tr>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Selling Price</th>
                        <td class="text-left py-2 text-gray-700">UGX <?php echo number_format($item['selling_price'], 2); ?></td>
                    </tr>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Profit/Item</th>
                        <td class="text-left py-2 text-gray-700">UGX <?php echo number_format($item['selling_price'] - $item['unit_cost'], 2); ?></td>
                    </tr>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Stock Status</th>
                        <td class="text-left py-2"><?php echo $low_stock ? '<span class="text-red-600 font-medium">Low Stock</span>' : '<span class="text-green-600 font-medium">In Stock</span>'; ?></td>
                    </tr>
                    <tr>
                        <th class="text-left py-2 text-gray-500">Created</th>
                        <td class="text-left py-2 text-gray-700"><?php echo formatDate($item['created_at'], 'M j, Y g:i A'); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.stat-card { background: #f8fafc; border-radius: 8px; padding: 12px 16px; border: 1px solid #e2e8f0; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('View Inventory Item', 'Details for ' . htmlspecialchars($item['item_name']), $content);
?>
