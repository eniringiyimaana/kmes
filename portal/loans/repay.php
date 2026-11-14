<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('loans.repay');

$db = Database::getInstance();
$loan_id = (int)($_GET['id'] ?? 0);
$error = '';
$success = '';

if (!$loan_id) {
    header('Location: ' . BASE_URL . '/loans/index.php');
    exit;
}

// Get loan details
$sql = "SELECT l.*, 
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number,
               lp.product_name
        FROM loans l
        LEFT JOIN members m ON l.member_id = m.id
        LEFT JOIN loan_applications la ON l.application_id = la.id
        LEFT JOIN loan_products lp ON la.loan_product_id = lp.id
        WHERE l.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $loan_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();

if (!$loan || $loan['status'] === 'completed') {
    header('Location: ' . BASE_URL . '/loans/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $amount_paid = (float)($_POST['amount_paid'] ?? 0);
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');
    $receipt_number = sanitize($_POST['receipt_number'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    $errors = [];
    if ($amount_paid <= 0) $errors[] = 'Amount must be greater than zero';
    if ($amount_paid > $loan['outstanding_balance']) {
        $errors[] = 'Amount exceeds outstanding balance. Outstanding: UGX ' . number_format($loan['outstanding_balance']);
    }
    
    if (empty($errors)) {
        $new_balance = $loan['outstanding_balance'] - $amount_paid;
        $repayment_ref = generateReference('REPAY');
        
        $db->beginTransaction();
        
        try {
            // Update loan balance
            $update_sql = "UPDATE loans SET outstanding_balance = ? WHERE id = ?";
            $update_stmt = $db->prepare($update_sql);
            $update_stmt->bind_param("di", $new_balance, $loan_id);
            $update_stmt->execute();
            
            // If balance is 0, mark as completed
            if ($new_balance <= 0) {
                $complete_sql = "UPDATE loans SET status = 'completed' WHERE id = ?";
                $complete_stmt = $db->prepare($complete_sql);
                $complete_stmt->bind_param("i", $loan_id);
                $complete_stmt->execute();
            }
            
            // Record repayment
            $repay_sql = "INSERT INTO loan_repayments (
                loan_id, repayment_ref, amount_paid, principal_paid, interest_paid,
                payment_date, balance_after, payment_method, receipt_number, received_by, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $repay_stmt = $db->prepare($repay_sql);
            $interest_paid = 0; // Simplified - could calculate based on amortization
            $payment_date = date('Y-m-d');
            
            $repay_stmt->bind_param(
                "isddsdsssis",
                $loan_id,
                $repayment_ref,
                $amount_paid,
                $amount_paid,
                $interest_paid,
                $payment_date,
                $new_balance,
                $payment_method,
                $receipt_number,
                $auth->getUserId(),
                $notes
            );
            $repay_stmt->execute();
            
            $db->commit();
            
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'recorded_loan_repayment', 'loans', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $loan_id, json_encode(['amount' => $amount_paid]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Repayment of UGX " . number_format($amount_paid) . " recorded successfully!";
            $_SESSION['flash_type'] = 'success';
            
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            header('Location: ' . BASE_URL . '/loans/view.php?id=' . $loan_id);
            exit;
            
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error recording repayment: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/loans/view.php?id=<?php echo $loan_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Loan Details
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-hand-holding-dollar"></i> Record Loan Repayment</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($loan['member_name']); ?> - <?php echo htmlspecialchars($loan['loan_number']); ?></p>
</div>

<!-- Loan Summary -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Product</p>
        <p class="font-semibold"><?php echo htmlspecialchars($loan['product_name']); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Outstanding Balance</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($loan['outstanding_balance']); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Status</p>
        <p><?php echo getStatusBadge($loan['status']); ?></p>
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
                <label class="form-label">Amount to Pay (UGX) *</label>
                <input type="number" name="amount_paid" class="form-control" step="0.01" min="0.01"
                       value="<?php echo htmlspecialchars($_POST['amount_paid'] ?? ''); ?>" required>
                <p class="text-xs text-gray-500 mt-1">Max: UGX <?php echo number_format($loan['outstanding_balance']); ?></p>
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
        
        <div class="flex gap-3 mt-6 pt-4 border-t">
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-check"></i> Record Payment
            </button>
            <a href="<?php echo BASE_URL; ?>/loans/view.php?id=<?php echo $loan_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php
$content = ob_get_clean();
renderPage('Record Loan Repayment', 'Record a loan repayment', $content);
?>