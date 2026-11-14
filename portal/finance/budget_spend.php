<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('finance.edit');

$db = Database::getInstance();
$budget_id = (int)($_GET['budget_id'] ?? $_POST['budget_id'] ?? 0);
$preselect_item = (int)($_GET['item_id'] ?? 0);
$error = '';

// Safe redirect: only in-app relative paths
$redirect = '';
if (!empty($_REQUEST['redirect']) && is_string($_REQUEST['redirect'])
    && $_REQUEST['redirect'][0] === '/' && (strlen($_REQUEST['redirect']) < 2 || $_REQUEST['redirect'][1] !== '/')) {
    $redirect = $_REQUEST['redirect'];
}

if (!$budget_id) {
    header('Location: ' . BASE_URL . '/projects/budgets.php');
    exit;
}

// Load budget
$stmt = $db->prepare("SELECT * FROM budgets WHERE id = ?");
$stmt->bind_param("i", $budget_id);
$stmt->execute();
$budget = $stmt->get_result()->fetch_assoc();

if (!$budget) {
    $_SESSION['flash_message'] = 'Budget not found.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/projects/budgets.php');
    exit;
}

$default_redirect = '/finance/budget_view.php?id=' . $budget_id;
if ($redirect === '') {
    $redirect = $default_redirect;
}

if ($budget['status'] === 'closed') {
    $_SESSION['flash_message'] = 'Cannot record spending on a closed budget.';
    $_SESSION['flash_type'] = 'warning';
    header('Location: ' . BASE_URL . $redirect);
    exit;
}

// Accounts (optional) - same source as finance/add.php
$accounts = $db->query("SELECT id, account_code, account_name FROM accounts WHERE is_active = 1 ORDER BY account_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();

    $item_id = (int)($_POST['item_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $spend_date = sanitize($_POST['spend_date'] ?? date('Y-m-d'));
    $category = sanitize($_POST['category'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $reference_number = sanitize($_POST['reference_number'] ?? '');
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');
    $account_id = (int)($_POST['account_id'] ?? 0) ?: null;
    $notes = sanitize($_POST['notes'] ?? '');

    $errors = [];
    if ($amount <= 0) $errors[] = 'Amount must be greater than zero';
    if (empty($spend_date)) $errors[] = 'Date is required';
    if (empty($description)) $errors[] = 'Description is required';
    if (!$item_id) $errors[] = 'Please select the budget line item to spend on';

    // Item must belong to this budget
    $item = null;
    if ($item_id && empty($errors)) {
        $stmt = $db->prepare("SELECT id, item_name, category, planned_amount, actual_amount
                              FROM budget_items WHERE id = ? AND budget_id = ?");
        $stmt->bind_param("ii", $item_id, $budget_id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();
        if (!$item) $errors[] = 'The selected line item does not belong to this budget';
    }

    if (empty($errors)) {
        if ($category === '') $category = $item['category'] ?? 'Other Expense';

        $transaction_ref = generateReference('TXN');
        $project_id = $budget['budget_type'] === 'project' ? $budget['source_id'] : null;
        $enterprise_id = $budget['budget_type'] === 'enterprise' ? $budget['source_id'] : null;

        $db->beginTransaction();
        try {
            // 1) Ledger entry: an expense transaction linked to this budget
            $txn_sql = "INSERT INTO financial_transactions (
                            transaction_ref, transaction_date, amount, transaction_type, account_id,
                            category, description, reference_number, payment_method, status,
                            source_type, source_id, project_id, enterprise_id, notes, created_by
                        ) VALUES (?, ?, ?, 'expense', ?, ?, ?, ?, ?, 'completed', 'budget', ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($txn_sql);
            // 13 placeholders: ref(s) date(s) amount(d) account(i) category(s) description(s)
            //                  refnum(s) method(s) source_id(i) project(i) enterprise(i) notes(s) by(i)
            $stmt->bind_param('ssdissssiiisi',
                $transaction_ref, $spend_date, $amount, $account_id,
                $category, $description, $reference_number, $payment_method,
                $budget_id, $project_id, $enterprise_id, $notes, $auth->getUserId());
            $stmt->execute();
            $txn_id = $db->lastInsertId();
            // 2) Item actual increases by the amount spent
            $stmt = $db->prepare("UPDATE budget_items SET actual_amount = actual_amount + ? WHERE id = ? AND budget_id = ?");
            $stmt->bind_param("dii", $amount, $item_id, $budget_id);
            $stmt->execute();

            // 3) Recompute budget actual_spent and cascade to the parent project
            recalcBudgetSpending($budget_id);

            $db->commit();
        } catch (Exception $e) {
            $db->rollback();
            $errors[] = 'Could not record the spending: ' . $e->getMessage();
        }

        if (empty($errors)) {
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address)
                          VALUES (?, 'budget_spending', 'finance', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $budget_id,
                json_encode(['txn_ref' => $transaction_ref, 'txn_id' => $txn_id, 'item' => $item['item_name'],
                             'amount' => $amount, 'budget' => $budget['budget_ref']]),
                $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();

            $over = $amount + (float)$item['actual_amount'] > (float)$item['planned_amount'];
            $_SESSION['flash_message'] = "Spending of <strong>UGX " . number_format($amount) . "</strong> recorded on <strong>" . htmlspecialchars($item['item_name']) . "</strong> (transaction <strong>$transaction_ref</strong>)."
                . ($over ? ' <em>Note: this line item is now over its planned amount.</em>' : '');
            $_SESSION['flash_type'] = $over ? 'warning' : 'success';

            header('Location: ' . BASE_URL . $redirect);
            exit;
        }
    }
    $error = implode('<br>', $errors);
}

// Items with remaining amounts (for the dropdown + JS category map)
$stmt = $db->prepare("SELECT id, item_name, category, planned_amount, actual_amount
                      FROM budget_items WHERE budget_id = ? ORDER BY category, item_name");
$stmt->bind_param("i", $budget_id);
$stmt->execute();
$items = $stmt->get_result();

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL . $default_redirect; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Budget
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-money-bill-transfer"></i> Record Spending</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($budget['budget_ref']); ?> - <?php echo htmlspecialchars($budget['title']); ?></p>
        </div>
        <div class="text-right">
            <p class="text-sm text-gray-500">Budget: <strong>UGX <?php echo number_format($budget['total_amount']); ?></strong></p>
            <p class="text-sm text-gray-500">Spent: <strong class="text-red-600">UGX <?php echo number_format($budget['actual_spent']); ?></strong></p>
            <p class="text-sm text-gray-500">Remaining: <strong class="text-green-600">UGX <?php echo number_format($budget['total_amount'] - $budget['actual_spent']); ?></strong></p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($items->num_rows === 0): ?>
<div class="bg-yellow-50 border border-yellow-200 p-6 rounded-lg text-center">
    <div class="text-4xl text-yellow-600 mb-3"><i class="fa-solid fa-list"></i></div>
    <h2 class="text-lg font-semibold text-yellow-800">This budget has no line items yet</h2>
    <p class="text-yellow-700 mt-2 text-sm">Spending is recorded against budget line items. Add items to this budget first.</p>
    <a href="<?php echo BASE_URL; ?>/finance/budget_items.php?budget_id=<?php echo $budget_id; ?>" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
        <i class="fa-solid fa-plus-circle"></i> Add Budget Items
    </a>
</div>
<?php else: ?>
<form method="POST" id="spendForm" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <input type="hidden" name="budget_id" value="<?php echo $budget_id; ?>">
    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">

    <div class="form-group">
        <label class="form-label">Budget Line Item *</label>
        <select name="item_id" id="itemSelect" class="form-control" required>
            <option value="">-- Select line item --</option>
            <?php
            $cat_map = [];
            $remaining_map = [];
            $items->data_seek(0);
            while ($it = $items->fetch_assoc()):
                $remaining = (float)$it['planned_amount'] - (float)$it['actual_amount'];
                $cat_map[$it['id']] = $it['category'];
                $remaining_map[$it['id']] = max($remaining, 0);
            ?>
            <option value="<?php echo $it['id']; ?>" <?php echo $preselect_item === (int)$it['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($it['item_name']); ?> (<?php echo htmlspecialchars($it['category']); ?>) - Remaining: UGX <?php echo number_format(max($remaining, 0)); ?>
            </option>
            <?php endwhile; ?>
        </select>
        <p class="text-xs text-gray-500 mt-1">The item's <strong>Actual Amount</strong> increases by the amount you enter, and the budget's total spent is recalculated.</p>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Amount (UGX) *</label>
            <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required
                   value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Date *</label>
            <input type="date" name="spend_date" class="form-control" required
                   value="<?php echo htmlspecialchars($_POST['spend_date'] ?? date('Y-m-d')); ?>">
        </div>
    </div>

    <div class="form-group">
        <label class="form-label">Description *</label>
        <input type="text" name="description" class="form-control" required
               placeholder="e.g., Paid transport for field visit"
               value="<?php echo htmlspecialchars($_POST['description'] ?? ''); ?>">
    </div>

    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category" id="categorySelect" class="form-control">
                <?php foreach (['Salaries','Operations','Materials','Transport','Training','Equipment','Administrative','Other'] as $cat): ?>
                <option value="<?php echo $cat; ?>" <?php echo ($_POST['category'] ?? '') === $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                <?php endforeach; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">Auto-filled from the selected line item.</p>
        </div>
        <div class="form-group">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-control">
                <?php foreach (['cash','bank_transfer','mobile_money','check','other'] as $pm): ?>
                <option value="<?php echo $pm; ?>" <?php echo ($_POST['payment_method'] ?? 'cash') === $pm ? 'selected' : ''; ?>><?php echo ucfirst(str_replace('_', ' ', $pm)); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Account (optional)</label>
            <select name="account_id" class="form-control">
                <option value="">-- None --</option>
                <?php if ($accounts): while ($a = $accounts->fetch_assoc()): ?>
                <option value="<?php echo $a['id']; ?>" <?php echo (int)($_POST['account_id'] ?? 0) === (int)$a['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($a['account_name']); ?> (<?php echo htmlspecialchars($a['account_code']); ?>)
                </option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Reference Number</label>
            <input type="text" name="reference_number" class="form-control" placeholder="Receipt / voucher no."
                   value="<?php echo htmlspecialchars($_POST['reference_number'] ?? ''); ?>">
        </div>
    </div>

    <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="2" class="form-control"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
    </div>

    <div class="flex gap-3 mt-4 pt-4 border-t">
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-money-bill-transfer"></i> Record Spending
        </button>
        <a href="<?php echo BASE_URL . $default_redirect; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>

<script>
// Auto-fill category from the selected line item
var itemCategories = <?php echo json_encode($cat_map); ?>;
var itemRemaining = <?php echo json_encode($remaining_map); ?>;
document.getElementById('itemSelect').addEventListener('change', function () {
    var cat = itemCategories[this.value];
    if (cat) {
        var sel = document.getElementById('categorySelect');
        for (var i = 0; i < sel.options.length; i++) {
            if (sel.options[i].value === cat) { sel.selectedIndex = i; break; }
        }
    }
});
// Warn when the amount exceeds the item's remaining budget
document.getElementById('spendForm').addEventListener('submit', function (e) {
    var itemId = document.getElementById('itemSelect').value;
    var amt = parseFloat(document.querySelector('input[name="amount"]').value || 0);
    if (itemId && amt > 0 && typeof itemRemaining[itemId] !== 'undefined' && amt > itemRemaining[itemId]) {
        if (!confirm('UGX ' + amt.toLocaleString() + ' exceeds this line item\'s remaining budget of UGX ' +
            itemRemaining[itemId].toLocaleString() + '.\n\nRecord the over-spend anyway?')) {
            e.preventDefault();
        }
    }
});
</script>

</form>
<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Record Spending', 'Record spending against a budget', $content);

