<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/assets/index.php');
    exit;
}

$stmt = $db->prepare("SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) as assignee_name, CONCAT(c.first_name, ' ', c.last_name) as creator_name, p.title as project_title, p.project_code FROM assets a LEFT JOIN users u ON a.assigned_to = u.id LEFT JOIN users c ON a.created_by = c.id LEFT JOIN projects p ON a.project_id = p.id WHERE a.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$asset = $result->fetch_assoc();

if (!$asset) {
    $_SESSION['flash_message'] = "Asset not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/assets/index.php');
    exit;
}

$can_edit = $auth->hasPermission('assets.edit') || $auth->hasPermission('inventory.edit');
$can_delete = $auth->hasPermission('assets.delete') || $auth->hasPermission('inventory.delete');

// Get maintenance history
$maintenance = $db->prepare("SELECT * FROM asset_maintenance WHERE asset_id = ? ORDER BY maintenance_date DESC");
$maintenance->bind_param("i", $id);
$maintenance->execute();
$maintenance_result = $maintenance->get_result();

// Get transactions
$transactions = $db->prepare("SELECT t.*, CONCAT(u1.first_name, ' ', u1.last_name) as from_user, CONCAT(u2.first_name, ' ', u2.last_name) as to_user FROM asset_transactions t LEFT JOIN users u1 ON t.from_user_id = u1.id LEFT JOIN users u2 ON t.to_user_id = u2.id WHERE t.asset_id = ? ORDER BY t.transaction_date DESC");
$transactions->bind_param("i", $id);
$transactions->execute();
$transaction_result = $transactions->get_result();

ob_start();
?>
<div class="mb-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="<?php echo BASE_URL; ?>/assets/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Assets</a>
        </div>
        <div class="flex gap-2">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/assets/edit.php?id=<?php echo $asset['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <a href="<?php echo BASE_URL; ?>/assets/index.php?delete=<?php echo $asset['id']; ?>" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg" onclick="return confirm('Delete this asset?');"><i class="fa-solid fa-trash-can"></i> Delete</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Asset Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex items-start gap-6">
        <div class="w-20 h-20 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
            <i class="fa-solid fa-<?php echo $asset['asset_type'] === 'vehicle' ? 'car' : ($asset['asset_type'] === 'electronics' ? 'laptop' : ($asset['asset_type'] === 'furniture' ? 'couch' : ($asset['asset_type'] === 'equipment' ? 'toolbox' : 'box'))); ?> text-blue-600 text-3xl"></i>
        </div>
        <div class="flex-1">
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($asset['name']); ?></h1>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $asset['asset_type'] === 'asset' ? 'bg-blue-100 text-blue-600' : ($asset['asset_type'] === 'inventory' ? 'bg-green-100 text-green-600' : ($asset['asset_type'] === 'equipment' ? 'bg-yellow-100 text-yellow-600' : 'bg-purple-100 text-purple-600')); ?>"><?php echo ucfirst($asset['asset_type']); ?></span>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $asset['status'] === 'available' ? 'bg-green-100 text-green-600' : ($asset['status'] === 'in_use' ? 'bg-blue-100 text-blue-600' : 'bg-red-100 text-red-600'); ?>"><?php echo ucfirst(str_replace('_', ' ', $asset['status'])); ?></span>
            </div>
            <p class="text-gray-500 font-mono text-sm"><?php echo htmlspecialchars($asset['asset_code']); ?></p>
            <?php if($asset['serial_number']): ?><p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-barcode"></i> <?php echo htmlspecialchars($asset['serial_number']); ?></p><?php endif; ?>
            <?php if($asset['location']): ?><p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($asset['location']); ?></p><?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <?php if($asset['description']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-info-circle"></i> Description</h3>
            <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($asset['description'])); ?></p>
        </div>
        <?php endif; ?>

        <!-- Specifications -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-clipboard-list"></i> Specifications</h3>
            <div class="grid grid-cols-2 gap-4">
                <?php if($asset['model']): ?><div><p class="text-sm text-gray-500">Model</p><p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($asset['model']); ?></p></div><?php endif; ?>
                <?php if($asset['manufacturer']): ?><div><p class="text-sm text-gray-500">Manufacturer</p><p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($asset['manufacturer']); ?></p></div><?php endif; ?>
                <?php if($asset['warranty_expiry']): ?><div><p class="text-sm text-gray-500">Warranty Expiry</p><p class="text-sm font-medium text-gray-800"><?php echo date('d M Y', strtotime($asset['warranty_expiry'])); ?></p></div><?php endif; ?>
                <div><p class="text-sm text-gray-500">Condition</p><p class="text-sm font-medium text-gray-800"><?php echo ucfirst($asset['condition']); ?></p></div>
            </div>
        </div>

        <!-- Maintenance History -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-wrench"></i> Maintenance History (<?php echo $maintenance_result->num_rows; ?>)</h3>
            <?php if($maintenance_result->num_rows > 0): ?>
            <div class="space-y-2">
                <?php while($m = $maintenance_result->fetch_assoc()): ?>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div>
                        <p class="text-sm font-medium text-gray-800"><?php echo ucfirst($m['maintenance_type']); ?> - <?php echo date('d M Y', strtotime($m['maintenance_date'])); ?></p>
                        <p class="text-xs text-gray-500"><?php echo htmlspecialchars($m['description'] ?? ''); ?></p>
                    </div>
                    <span class="px-2 py-1 text-xs rounded-full <?php echo $m['status'] === 'completed' ? 'bg-green-100 text-green-600' : 'bg-yellow-100 text-yellow-600'; ?>"><?php echo ucfirst($m['status']); ?></span>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-sm">No maintenance records yet.</p>
            <?php endif; ?>
        </div>

        <!-- Transaction History -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-exchange-alt"></i> Transaction History (<?php echo $transaction_result->num_rows; ?>)</h3>
            <?php if($transaction_result->num_rows > 0): ?>
            <div class="space-y-2">
                <?php while($t = $transaction_result->fetch_assoc()): ?>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div>
                        <p class="text-sm font-medium text-gray-800"><?php echo ucfirst(str_replace('_', ' ', $t['transaction_type'])); ?> - <?php echo date('d M Y', strtotime($t['transaction_date'])); ?></p>
                        <p class="text-xs text-gray-500">From: <?php echo htmlspecialchars($t['from_user'] ?? $t['from_location'] ?? 'N/A'); ?> | To: <?php echo htmlspecialchars($t['to_user'] ?? $t['to_location'] ?? 'N/A'); ?></p>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-sm">No transaction records yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <!-- Purchase Info -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-money-bill"></i> Purchase Info</h3>
            <div class="space-y-3">
                <?php if($asset['purchase_date']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Purchase Date</span><span class="text-sm text-gray-800"><?php echo date('d M Y', strtotime($asset['purchase_date'])); ?></span></div><?php endif; ?>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Purchase Price</span><span class="text-sm text-gray-800">UGX <?php echo number_format($asset['purchase_price']); ?></span></div>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Current Value</span><span class="text-sm text-gray-800">UGX <?php echo number_format($asset['current_value']); ?></span></div>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Depreciation</span><span class="text-sm text-gray-800"><?php echo $asset['depreciation_rate']; ?>%</span></div>
            </div>
        </div>

        <!-- Inventory -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-boxes-stacked"></i> Inventory</h3>
            <div class="space-y-3">
                <div class="flex justify-between"><span class="text-sm text-gray-500">Quantity</span><span class="text-sm text-gray-800"><?php echo $asset['quantity']; ?> <?php echo $asset['unit']; ?></span></div>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Reorder Level</span><span class="text-sm text-gray-800"><?php echo $asset['reorder_level']; ?></span></div>
            </div>
        </div>

        <!-- Assignment -->
        <?php if($asset['assignee_name'] || $asset['project_title']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-user-check"></i> Assignment</h3>
            <?php if($asset['assignee_name']): ?><p class="text-sm text-gray-800 mb-2"><strong>Assigned To:</strong> <?php echo htmlspecialchars($asset['assignee_name']); ?></p><?php endif; ?>
            <?php if($asset['project_title']): ?><p class="text-sm text-gray-800"><strong>Project:</strong> <?php echo htmlspecialchars($asset['project_title']); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if($asset['notes']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-sticky-note"></i> Notes</h3>
            <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($asset['notes'])); ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('View Asset', htmlspecialchars($asset['name']), $content);