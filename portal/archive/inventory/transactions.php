<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('inventory.view');

$db = Database::getInstance();

// Handle POST - add new transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();

    $action = sanitize($_POST['action'] ?? '');

    if ($action === 'add_transaction') {
        $item_id = (int)($_POST['item_id'] ?? 0);
        $transaction_type = sanitize($_POST['transaction_type'] ?? 'purchase');
        $quantity = (float)($_POST['quantity'] ?? 0);
        $unit_price = (float)($_POST['unit_price'] ?? 0);
        $transaction_date = sanitize($_POST['transaction_date'] ?? date('Y-m-d'));
        $reference_type = sanitize($_POST['reference_type'] ?? '');
        $reference_id = (int)($_POST['reference_id'] ?? 0);
        $notes = sanitize($_POST['notes'] ?? '');

        $errors = [];
        if (!$item_id) $errors[] = 'Item is required';
        if ($quantity <= 0) $errors[] = 'Quantity must be greater than 0';
        if (empty($transaction_date)) $errors[] = 'Transaction date is required';

        if (empty($errors)) {
            // Generate transaction reference
            $prefix = strtoupper(substr($transaction_type, 0, 3));
            $transaction_ref = $prefix . '-' . date('Ym') . '-' . str_pad((string)$db->query("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_NAME = 'inventory_transactions'")->fetch_assoc()['AUTO_INCREMENT'], 4, '0', STR_PAD_LEFT);

            // Calculate total
            $total_value = $quantity * $unit_price;

            // Auto-create financial transaction for purchases
            $financial_transaction_id = null;
            if ($transaction_type === 'purchase' && $total_value > 0) {
                // Get item name for description
                $item_stmt = $db->prepare("SELECT item_name FROM inventory_items WHERE id = ?");
                $item_stmt->bind_param("i", $item_id);
                $item_stmt->execute();
                $item_data = $item_stmt->get_result()->fetch_assoc();
                $item_name = $item_data['item_name'] ?? 'Unknown Item';

                // Generate financial transaction reference
                $financial_ref = 'TXN-' . date('Ym') . '-' . str_pad((string)$db->query("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_NAME = 'financial_transactions'")->fetch_assoc()['AUTO_INCREMENT'], 4, '0', STR_PAD_LEFT);

                // Insert financial expense transaction
                $financial_sql = "INSERT INTO financial_transactions 
                    (transaction_ref, transaction_date, amount, transaction_type, category, description, 
                     source_type, source_id, payment_method, status, notes, created_by)
                    VALUES (?, ?, ?, 'expense', 'Inventory Purchase', ?, 'inventory_transaction', NULL, 'cash', 'completed', ?, ?)";
                $financial_stmt = $db->prepare($financial_sql);
                $financial_description = "Purchase: {$quantity}x {$item_name} @ UGX " . number_format($unit_price, 2);
                $financial_notes = "Auto-created from inventory transaction {$transaction_ref}";
                $financial_stmt->bind_param("ssdsss", $financial_ref, $transaction_date, $total_value, $financial_description, $financial_notes, $auth->getUserId());
                $financial_stmt->execute();
                $financial_transaction_id = $db->lastInsertId();
            }

            // Insert inventory transaction
            $sql = "INSERT INTO inventory_transactions 
                    (transaction_ref, item_id, transaction_type, quantity, unit_price, total_value, transaction_date, reference_type, reference_id, financial_transaction_id, notes, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("sissddssiiisi", $transaction_ref, $item_id, $transaction_type, $quantity, $unit_price, $total_value, $transaction_date, $reference_type, $reference_id, $financial_transaction_id, $notes, $auth->getUserId());
            $stmt->execute();

            // Update item quantity
            if ($transaction_type === 'purchase' || $transaction_type === 'return') {
                $db->query("UPDATE inventory_items SET current_quantity = current_quantity + $quantity WHERE id = $item_id");
            } elseif ($transaction_type === 'issue') {
                $db->query("UPDATE inventory_items SET current_quantity = current_quantity - $quantity WHERE id = $item_id");
            } else {
                // adjustment - quantity could be +/- 
                $db->query("UPDATE inventory_items SET current_quantity = $quantity WHERE id = $item_id");
            }

            // Update financial transaction with the source_id
            if ($financial_transaction_id) {
                $update_financial = $db->prepare("UPDATE financial_transactions SET source_id = ? WHERE id = ?");
                $inv_txn_id = $db->lastInsertId();
                // Get the actual inventory transaction ID
                $inv_txn_id = $db->query("SELECT id FROM inventory_transactions WHERE transaction_ref = '$transaction_ref'")->fetch_assoc()['id'];
                $update_financial->bind_param("ii", $inv_txn_id, $financial_transaction_id);
                $update_financial->execute();
            }

            $financial_msg = $financial_transaction_id ? " A financial expense record was also created." : '';
            $_SESSION['flash_message'] = "Transaction <strong>$transaction_ref</strong> recorded successfully.{$financial_msg}";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/inventory/transactions.php');
            exit;
        } else {
            $_SESSION['flash_message'] = implode('<br>', $errors);
            $_SESSION['flash_type'] = 'error';
        }
    }
}

// Get items for dropdown
$items = $db->query("SELECT id, item_name, item_code, unit, current_quantity FROM inventory_items WHERE status = 'active' ORDER BY item_name");

// Get all transactions
$transactions_result = $db->query("SELECT t.*, i.item_name, i.item_code, u.username as created_by_name,
                                          ft.transaction_ref as financial_ref, ft.id as financial_id
                                   FROM inventory_transactions t
                                   LEFT JOIN inventory_items i ON t.item_id = i.id
                                   LEFT JOIN users u ON t.created_by = u.id
                                   LEFT JOIN financial_transactions ft ON ft.source_type = 'inventory_transaction' AND ft.source_id = t.id
                                   ORDER BY t.created_at DESC
                                   LIMIT 100");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

$transaction_types = ['purchase' => 'Purchase/Add Stock', 'issue' => 'Issue/Remove Stock', 'return' => 'Return', 'adjustment' => 'Stock Adjustment'];
$units_list = ['piece', 'kg', 'gram', 'liter', 'meter', 'box', 'pack', 'set', 'dozen', 'roll', 'sheet', 'pair', 'bottle', 'can', 'bag', 'carton'];

ob_start(); ?>


<div class="mb-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="<?php echo BASE_URL; ?>/inventory/index.php" class="text-gray-600 hover:text-gray-800">
                <i class="fa-solid fa-arrow-left text-xl"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    <i class="fa-solid fa-history"></i> Inventory Transactions
                </h1>
                <p class="text-gray-500 text-sm">Record and view transaction history</p>
            </div>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Add Transaction Form -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">
        <i class="fa-solid fa-plus"></i> Record New Transaction
    </h3>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <input type="hidden" name="action" value="add_transaction">
        
        <div class="form-group">
            <label class="form-label">Item *</label>
            <select name="item_id" class="form-control" required>
                <option value="">-- Select Item --</option>
                <?php while ($it = $items->fetch_assoc()): ?>
                <option value="<?php echo $it['id']; ?>">
                    <?php echo htmlspecialchars($it['item_name']); ?> (<?php echo htmlspecialchars($it['item_code']); ?>)
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Transaction Type *</label>
            <select name="transaction_type" class="form-control" required>
                <?php foreach ($transaction_types as $value => $label): ?>
                <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Quantity *</label>
            <input type="number" name="quantity" class="form-control" step="0.01" required>
        </div>
        
        <div class="form-group">
            <label class="form-label">Unit Price (UGX)</label>
            <input type="number" name="unit_price" class="form-control" step="0.01">
        </div>
        
        <div class="form-group">
            <label class="form-label">Transaction Date *</label>
            <input type="date" name="transaction_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
        
        <div class="form-group">
            <label class="form-label">Reference Type</label>
            <input type="text" name="reference_type" class="form-control" placeholder="e.g., Invoice, PO, Supplier">
        </div>
        
        <div class="form-group md:col-span-2">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="2" class="form-control" placeholder="Additional notes..."></textarea>
        </div>
        
        <div class="form-group md:col-span-3">
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-save"></i> Record Transaction
            </button>
        </div>
    </form>
</div>




<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">
        <i class="fa-solid fa-list"></i> Recent Transactions
    </h3>
    <?php if ($transactions_result->num_rows === 0): ?>
    <p class="text-gray-500 text-sm">No transactions recorded.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Ref</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Item</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="text-right py-2 text-xs font-medium text-gray-500 uppercase">Qty</th>
                    <th class="text-right py-2 text-xs font-medium text-gray-500 uppercase">Unit Price</th>
                    <th class="text-right py-2 text-xs font-medium text-gray-500 uppercase">Total</th>
                    <th class="text-center py-2 text-xs font-medium text-gray-500 uppercase">Finance</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">By</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($t = $transactions_result->fetch_assoc()): ?>
                <tr class="border-b border-gray-100">
                    <td class="py-2 text-xs font-mono"><?php echo htmlspecialchars($t['transaction_ref']); ?></td>
                    <td class="py-2"><?php echo formatDate($t['transaction_date']); ?></td>
                    <td class="py-2">
                        <a href="<?php echo BASE_URL; ?>/inventory/view.php?id=<?php echo $t['item_id']; ?>" class="text-blue-600 hover:underline">
                            <?php echo htmlspecialchars($t['item_name'] ?? 'N/A'); ?>
                        </a>
                    </td>
                    <td class="py-2"><?php echo getTypeBadge($t['transaction_type']); ?></td>
                    <td class="py-2 text-right"><?php echo number_format($t['quantity'], 2); ?></td>
                    <td class="py-2 text-right">UGX <?php echo number_format($t['unit_price'], 2); ?></td>
                    <td class="py-2 text-right font-medium">UGX <?php echo number_format($t['total_value'], 2); ?></td>
                    <td class="py-2 text-center">
                        <?php if (!empty($t['financial_id'])): ?>
                            <a href="<?php echo BASE_URL; ?>/finance/view.php?id=<?php echo $t['financial_id']; ?>"
                               class="inline-flex items-center gap-1 px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs hover:bg-green-200 transition"
                               title="View financial record">
                                <i class="fa-solid fa-link"></i>
                                <?php echo htmlspecialchars($t['financial_ref']); ?>
                            </a>
                        <?php else: ?>
                            <span class="text-gray-400 text-xs">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2 text-sm text-gray-600"><?php echo htmlspecialchars($t['created_by_name'] ?? '-'); ?></td>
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
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; font-size: 0.95rem; background: white; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Inventory Transactions', 'Record and view transaction history', $content);
?>
