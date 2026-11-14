<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('finance.create');

$db = Database::getInstance();
$enterprise_id = (int)($_GET['enterprise_id'] ?? 0);
$error = '';
$success = '';

if (!$enterprise_id) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Get enterprise info
$enterprise_sql = "SELECT id, enterprise_name, enterprise_number FROM enterprises WHERE id = ?";
$enterprise_stmt = $db->prepare($enterprise_sql);
$enterprise_stmt->bind_param("i", $enterprise_id);
$enterprise_stmt->execute();
$enterprise = $enterprise_stmt->get_result()->fetch_assoc();

if (!$enterprise) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Categories
$income_categories = ['Product Sales', 'Service Revenue', 'Donation', 'Grant', 'Investment Income', 'Other Income'];
$expense_categories = ['Materials', 'Labor', 'Transport', 'Utilities', 'Rent', 'Maintenance', 'Training', 'Administrative', 'Other Expense'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $transaction_ref = generateReference('ENT');
    $transaction_date = sanitize($_POST['transaction_date'] ?? date('Y-m-d'));
    $transaction_type = sanitize($_POST['transaction_type'] ?? 'income');
    $category = sanitize($_POST['category'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');
    $description = sanitize($_POST['description'] ?? '');
    $status = sanitize($_POST['status'] ?? 'completed');
    $notes = sanitize($_POST['notes'] ?? '');
    
    $errors = [];
    if ($amount <= 0) $errors[] = 'Amount must be greater than zero';
    if (empty($category)) $errors[] = 'Category is required';
    if (empty($description)) $errors[] = 'Description is required';
    
    if (empty($errors)) {
        $sql = "INSERT INTO enterprise_transactions (
            enterprise_id, transaction_ref, transaction_date, transaction_type,
            category, amount, payment_method, description, status, notes, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $created_by = $auth->getUserId();
        
        $stmt->bind_param(
            "isssdsssssi",
            $enterprise_id,
            $transaction_ref,
            $transaction_date,
            $transaction_type,
            $category,
            $amount,
            $payment_method,
            $description,
            $status,
            $notes,
            $created_by
        );
        
        if ($stmt->execute()) {
            // Update enterprise financial summary
            if ($transaction_type === 'income') {
                $update_sql = "UPDATE enterprises SET 
                    total_revenue = total_revenue + ?,
                    current_capital = current_capital + ?,
                    net_profit = total_revenue - total_expenses
                    WHERE id = ?";
            } else {
                $update_sql = "UPDATE enterprises SET 
                    total_expenses = total_expenses + ?,
                    current_capital = current_capital - ?,
                    net_profit = total_revenue - total_expenses
                    WHERE id = ?";
            }
            $update_stmt = $db->prepare($update_sql);
            $update_stmt->bind_param("ddi", $amount, $amount, $enterprise_id);
            $update_stmt->execute();
            
            $_SESSION['flash_message'] = "Transaction recorded successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/enterprises/view.php?id=' . $enterprise_id . '&tab=finances');
            exit;
        } else {
            $error = 'Database error: ' . $db->getConnection()->error;
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $enterprise_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Enterprise
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-dollar-sign"></i> Add Transaction</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($enterprise['enterprise_number']); ?> - <?php echo htmlspecialchars($enterprise['enterprise_name']); ?></p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <?php echo CSRF::getTokenField(); ?>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Transaction Date</label>
            <input type="date" name="transaction_date" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['transaction_date'] ?? date('Y-m-d')); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Transaction Type</label>
            <select name="transaction_type" class="form-control" required>
                <option value="income" <?php echo ($_POST['transaction_type'] ?? '') === 'income' ? 'selected' : ''; ?>>Income</option>
                <option value="expense" <?php echo ($_POST['transaction_type'] ?? '') === 'expense' ? 'selected' : ''; ?>>Expense</option>
                <option value="investment" <?php echo ($_POST['transaction_type'] ?? '') === 'investment' ? 'selected' : ''; ?>>Investment</option>
                <option value="withdrawal" <?php echo ($_POST['transaction_type'] ?? '') === 'withdrawal' ? 'selected' : ''; ?>>Withdrawal</option>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Amount (UGX) *</label>
            <input type="number" step="0.01" name="amount" class="form-control" min="0.01"
                   value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-control">
                <option value="cash" <?php echo ($_POST['payment_method'] ?? '') === 'cash' ? 'selected' : ''; ?>>Cash</option>
                <option value="bank_transfer" <?php echo ($_POST['payment_method'] ?? '') === 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                <option value="mobile_money" <?php echo ($_POST['payment_method'] ?? '') === 'mobile_money' ? 'selected' : ''; ?>>Mobile Money</option>
                <option value="check" <?php echo ($_POST['payment_method'] ?? '') === 'check' ? 'selected' : ''; ?>>Check</option>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Category *</label>
            <select name="category" class="form-control" required>
                <option value="">Select Category</option>
                <optgroup label="Income">
                    <?php foreach ($income_categories as $cat): ?>
                    <option value="<?php echo $cat; ?>" <?php echo ($_POST['category'] ?? '') === $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                    <?php endforeach; ?>
                </optgroup>
                <optgroup label="Expense">
                    <?php foreach ($expense_categories as $cat): ?>
                    <option value="<?php echo $cat; ?>" <?php echo ($_POST['category'] ?? '') === $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                    <?php endforeach; ?>
                </optgroup>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="completed" <?php echo ($_POST['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="pending" <?php echo ($_POST['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="cancelled" <?php echo ($_POST['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description *</label>
        <input type="text" name="description" class="form-control"
               value="<?php echo htmlspecialchars($_POST['description'] ?? ''); ?>" required>
    </div>
    
    <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="2" class="form-control"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Record Transaction
        </button>
        <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $enterprise_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php
$content = ob_get_clean();
renderPage('Add Transaction', 'Add a financial transaction to enterprise', $content);
?>