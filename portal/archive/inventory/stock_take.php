<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('inventory.view');

$db = Database::getInstance();
$error = '';

// Handle POST - perform stock take
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();

    $stock_take_date = sanitize($_POST['stock_take_date'] ?? date('Y-m-d'));
    $reference = sanitize($_POST['reference'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    $item_ids = isset($_POST['item_id']) ? $_POST['item_id'] : [];
    $quantities = isset($_POST['quantity_found']) ? $_POST['quantity_found'] : [];

    if (empty($item_ids)) {
        $error = 'Please select at least one item';
    } else {
        $adjusted = 0;

        foreach ($item_ids as $idx => $iid) {
            $iid = (int)$iid;
            $found = (float)($quantities[$idx] ?? 0);
            $item_notes = sanitize($_POST['item_notes'][$idx] ?? '');

            // Get current item info
            $item_info = $db->query("SELECT current_quantity, unit_cost FROM inventory_items WHERE id = $iid")->fetch_assoc();
            if (!$item_info) continue;

            $system_qty = (float)$item_info['current_quantity'];
            $diff = $found - $system_qty;

            // Update item quantity to counted value
            $db->query("UPDATE inventory_items SET current_quantity = $found WHERE id = $iid");

            // Record adjustment transaction if quantity changed
            if ($diff != 0) {
                $unit_cost_val = (float)($item_info['unit_cost'] ?? 0);
                $txn_ref = 'ADJ-' . date('Ym') . '-' . str_pad($iid, 4, '0', STR_PAD_LEFT);
                $txn_total = abs($diff) * $unit_cost_val;
                $txn_notes = 'Stock take adjustment: ' . $notes . ($item_notes ? ' - ' . $item_notes : '');

                $txn_sql = $db->prepare("INSERT INTO inventory_transactions 
                    (transaction_ref, item_id, transaction_type, quantity, unit_price, total_value, transaction_date, notes, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $txn_type = 'adjustment';
                $txn_sql->bind_param("sissddssi", $txn_ref, $iid, $txn_type, abs($diff), $unit_cost_val, $txn_total, $stock_take_date, $txn_notes, $auth->getUserId());
                $txn_sql->execute();
                $adjusted++;
            }
        }

        // Log audit
        $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address)
                      VALUES (?, 'completed_stock_take', 'inventory', ?, ?, ?)";
        $audit_stmt = $db->prepare($audit_sql);
        $audit_stmt->bind_param("iiss", $auth->getUserId(), 0, json_encode(['reference' => $reference, 'items_adjusted' => $adjusted]), $_SERVER['REMOTE_ADDR']);
        $audit_stmt->execute();

        $_SESSION['flash_message'] = "Stock take <strong>" . ($reference ?: date('Y-m-d')) . "</strong> completed. $adjusted item(s) adjusted.";
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . BASE_URL . '/inventory/stock_take.php');
        exit;
    }
}

// Get items for stock take
$items = $db->query("SELECT id, item_name, item_code, current_quantity, unit, category, location FROM inventory_items WHERE status = 'active' ORDER BY item_name");

// Get recent adjustment transactions as stock takes
$recent_stock_takes = $db->query("SELECT it.*, i.item_name, i.item_code, u.username as taken_by_name
                                  FROM inventory_transactions it
                                  LEFT JOIN inventory_items i ON it.item_id = i.id
                                  LEFT JOIN users u ON it.created_by = u.id
                                  WHERE it.transaction_type = 'adjustment'
                                  ORDER BY it.created_at DESC LIMIT 10");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="mb-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="<?php echo BASE_URL; ?>/inventory/index.php" class="text-gray-600 hover:text-gray-800">
                <i class="fa-solid fa-arrow-left text-xl"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    <i class="fa-solid fa-clipboard-check"></i> Stock Take
                </h1>
                <p class="text-gray-500 text-sm">Perform physical stock counts and record adjustments</p>
            </div>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stock Take Form -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Perform Stock Take</h3>
    <form method="POST" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="form-group">
                <label class="form-label">Stock Take Date</label>
                <input type="date" name="stock_take_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Reference</label>
                <input type="text" name="reference" class="form-control" placeholder="e.g., Stock Take #001">
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="2" class="form-control" placeholder="General notes for this stock take..."></textarea>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">#</th>
                        <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Item Code</th>
                        <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Item Name</th>
                        <th class="text-right py-2 text-xs font-medium text-gray-500 uppercase">System Qty</th>
                        <th class="text-right py-2 text-xs font-medium text-gray-500 uppercase">Physical Qty</th>
                        <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $idx = 0; while ($it = $items->fetch_assoc()): ?>
                    <tr class="border-b border-gray-100">
                        <td class="py-2"><?php echo ++$idx; ?></td>
                        <td class="py-2 text-xs font-mono"><?php echo htmlspecialchars($it['item_code']); ?></td>
                        <td class="py-2"><?php echo htmlspecialchars($it['item_name']); ?></td>
                        <td class="py-2 text-right"><?php echo number_format($it['current_quantity'], 2); ?></td>
                        <td class="py-2">
                            <input type="number" name="quantity_found[]" step="0.01" min="0" class="w-24 border border-gray-300 rounded px-2 py-1 text-right">
                        </td>
                        <td class="py-2">
                            <input type="text" name="item_notes[]" class="w-full border border-gray-300 rounded px-2 py-1 text-xs">
                        </td>
                        <input type="hidden" name="item_id[]" value="<?php echo $it['id']; ?>">
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <div class="flex gap-3 pt-4 border-t">
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-save"></i> Complete Stock Take
            </button>
            <button type="reset" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-redo"></i> Reset
            </button>
        </div>
    </form>
</div>




<!-- Recent Stock Takes -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Recent Adjustments</h3>
    <?php if ($recent_stock_takes->num_rows === 0): ?>
    <p class="text-gray-500 text-sm">No recent stock takes.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Item</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="text-right py-2 text-xs font-medium text-gray-500 uppercase">Qty Changed</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">By</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($t = $recent_stock_takes->fetch_assoc()): ?>
                <tr class="border-b border-gray-100">
                    <td class="py-2"><?php echo formatDate($t['transaction_date'] ?? $t['created_at']); ?></td>
                    <td class="py-2"><?php echo htmlspecialchars($t['item_name'] ?? 'N/A'); ?> (<?php echo htmlspecialchars($t['item_code'] ?? ''); ?>)</td>
                    <td class="py-2"><?php echo getTypeBadge($t['transaction_type']); ?></td>
                    <td class="py-2 text-right"><?php echo number_format($t['quantity'], 2); ?></td>
                    <td class="py-2 text-sm text-gray-600"><?php echo htmlspecialchars($t['taken_by_name'] ?? '-'); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 0.95rem; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Stock Take', 'Perform physical inventory count', $content);
?>
