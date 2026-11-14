<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('savings.withdraw');

$db = Database::getInstance();
$error = '';
$success = '';

// Get active accounts with balance
$accounts_sql = "SELECT sa.id, sa.account_number, sa.account_name, sa.current_balance,
                        CONCAT(m.first_name, ' ', m.last_name) as member_name
                 FROM savings_accounts sa
                 LEFT JOIN members m ON sa.member_id = m.id
                 WHERE sa.status = 'active' AND sa.current_balance > 0
                 ORDER BY sa.account_number";
$accounts = $db->query($accounts_sql);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $account_id = (int)($_POST['account_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');
    $receipt_number = sanitize($_POST['receipt_number'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    $transaction_date = sanitize($_POST['transaction_date'] ?? date('Y-m-d'));
    
    $errors = [];
    if (!$account_id) $errors[] = 'Please select an account';
    if ($amount <= 0) $errors[] = 'Amount must be greater than zero';
    
    if (empty($errors)) {
        // Get current balance
        $balance_sql = "SELECT current_balance FROM savings_accounts WHERE id = ?";
        $balance_stmt = $db->prepare($balance_sql);
        $balance_stmt->bind_param("i", $account_id);
        $balance_stmt->execute();
        $result = $balance_stmt->get_result();
        $account = $result->fetch_assoc();
        
        if (!$account) {
            $error = 'Account not found';
        } elseif ($amount > $account['current_balance']) {
            $error = 'Insufficient balance. Available: UGX ' . number_format($account['current_balance']);
        } else {
            $new_balance = $account['current_balance'] - $amount;
            $transaction_ref = generateReference('SAV');
            
            $db->beginTransaction();
            
            try {
                // Update account balance
                $update_sql = "UPDATE savings_accounts SET current_balance = ? WHERE id = ?";
                $update_stmt = $db->prepare($update_sql);
                $update_stmt->bind_param("di", $new_balance, $account_id);
                $update_stmt->execute();
                
                // Record transaction
                $txn_sql = "INSERT INTO savings_transactions (
                    account_id, transaction_ref, transaction_type, amount, balance_after,
                    transaction_date, description, receipt_number, authorized_by, notes
                ) VALUES (?, ?, 'withdrawal', ?, ?, ?, ?, ?, ?, ?)";
                $txn_stmt = $db->prepare($txn_sql);
                $txn_stmt->bind_param(
                    "isdssssis",
                    $account_id,
                    $transaction_ref,
                    $amount,
                    $new_balance,
                    $transaction_date,
                    $notes,
                    $receipt_number,
                    $auth->getUserId(),
                    $notes
                );
                $txn_stmt->execute();
                
                $db->commit();
                
                $_SESSION['flash_message'] = "Withdrawal of UGX " . number_format($amount) . " processed successfully!";
                $_SESSION['flash_type'] = 'success';
                
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                
                header('Location: ' . BASE_URL . '/savings/account_view.php?id=' . $account_id);
                exit;
                
            } catch (Exception $e) {
                $db->rollback();
                $error = 'Error processing withdrawal: ' . $e->getMessage();
            }
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/savings/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-arrow-right-from-bracket"></i> Process Withdrawal</h1>
            <p class="text-gray-500 text-sm">Process a savings withdrawal for a member</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<div class="bg-white rounded-lg border border-gray-200 p-6">
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Select Account *</label>
                <select name="account_id" class="form-control" required>
                    <option value="">Select Account</option>
                    <?php while ($acc = $accounts->fetch_assoc()): ?>
                    <option value="<?php echo $acc['id']; ?>" <?php echo ((int)($_GET['account_id'] ?? 0)) === $acc['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($acc['account_number'] . ' - ' . $acc['account_name'] . ' (' . $acc['member_name'] . ')'); ?>
                        (Balance: UGX <?php echo number_format($acc['current_balance']); ?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Amount (UGX) *</label>
                <input type="number" name="amount" class="form-control" step="0.01" min="0.01"
                       value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Date</label>
                <input type="date" name="transaction_date" class="form-control"
                       value="<?php echo htmlspecialchars($_POST['transaction_date'] ?? date('Y-m-d')); ?>">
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
                <label class="form-label">Receipt Number</label>
                <input type="text" name="receipt_number" class="form-control"
                       value="<?php echo htmlspecialchars($_POST['receipt_number'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Notes</label>
                <input type="text" name="notes" class="form-control"
                       value="<?php echo htmlspecialchars($_POST['notes'] ?? ''); ?>">
            </div>
        </div>
        
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
            <p class="text-sm text-yellow-800">
                <i class="fa-solid fa-triangle-exclamation mr-2"></i>
                Please verify the account balance before processing withdrawal.
            </p>
        </div>
        
        <div class="flex gap-3 mt-6 pt-4 border-t">
            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-check"></i> Process Withdrawal
            </button>
            <a href="<?php echo BASE_URL; ?>/savings/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php
$content = ob_get_clean();
renderPage('Process Withdrawal', 'Process a savings withdrawal for a member', $content);
?>