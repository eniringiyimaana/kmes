<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('loans.approve');

$db = Database::getInstance();
$app_id = (int)($_GET['id'] ?? 0);
$error = '';
$success = '';

if (!$app_id) {
    header('Location: ' . BASE_URL . '/loans/applications.php');
    exit;
}

// Get application details
$sql = "SELECT la.*, 
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number,
               lp.product_name, lp.interest_rate
        FROM loan_applications la
        LEFT JOIN members m ON la.member_id = m.id
        LEFT JOIN loan_products lp ON la.loan_product_id = lp.id
        WHERE la.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $app_id);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();

if (!$app || $app['status'] !== 'approved') {
    header('Location: ' . BASE_URL . '/loans/applications.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $amount_disbursed = (float)($_POST['amount_disbursed'] ?? 0);
    $disbursement_date = sanitize($_POST['disbursement_date'] ?? date('Y-m-d'));
    $repayment_start_date = sanitize($_POST['repayment_start_date'] ?? date('Y-m-d'));
    $notes = sanitize($_POST['notes'] ?? '');
    
    $errors = [];
    if ($amount_disbursed <= 0) $errors[] = 'Amount must be greater than zero';
    if ($amount_disbursed > $app['amount_requested']) {
        $errors[] = 'Amount exceeds requested amount: UGX ' . number_format($app['amount_requested']);
    }
    if (empty($disbursement_date)) $errors[] = 'Disbursement date is required';
    if (empty($repayment_start_date)) $errors[] = 'Repayment start date is required';
    
    if (empty($errors)) {
        $loan_number = 'LN-' . date('Y') . '-' . str_pad($app_id, 5, '0', STR_PAD_LEFT);
        $interest_amount = $amount_disbursed * ($app['interest_rate'] / 100);
        $total_repayable = $amount_disbursed + $interest_amount;
        $repayment_end_date = date('Y-m-d', strtotime($repayment_start_date . ' + ' . $app['repayment_period_months'] . ' months'));
        
        $db->beginTransaction();
        
        try {
            // Create loan record
            $loan_sql = "INSERT INTO loans (
                loan_number, application_id, member_id, amount_disbursed, 
                interest_rate, interest_amount, total_repayable, outstanding_balance,
                disbursement_date, repayment_start_date, repayment_end_date, status, notes, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?)";
            
            $loan_stmt = $db->prepare($loan_sql);
            $loan_stmt->bind_param(
                "siidddddssssi",
                $loan_number,
                $app_id,
                $app['member_id'],
                $amount_disbursed,
                $app['interest_rate'],
                $interest_amount,
                $total_repayable,
                $total_repayable,
                $disbursement_date,
                $repayment_start_date,
                $repayment_end_date,
                $notes,
                $auth->getUserId()
            );
            $loan_stmt->execute();
            $loan_id = $db->lastInsertId();
            
            // Update application status
            $update_sql = "UPDATE loan_applications 
                          SET status = 'disbursed', disbursed_by = ?, disbursed_at = NOW() 
                          WHERE id = ?";
            $update_stmt = $db->prepare($update_sql);
            $update_stmt->bind_param("ii", $auth->getUserId(), $app_id);
            $update_stmt->execute();
            
            $db->commit();
            
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'disbursed_loan', 'loans', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $loan_id, json_encode(['loan_number' => $loan_number]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Loan <strong>$loan_number</strong> disbursed successfully!";
            $_SESSION['flash_type'] = 'success';
            
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            header('Location: ' . BASE_URL . '/loans/view.php?id=' . $loan_id);
            exit;
            
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error disbursing loan: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/loans/applications.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Applications
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-hand-holding-dollar"></i> Disburse Loan</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($app['member_name']); ?> - <?php echo htmlspecialchars($app['application_ref']); ?></p>
</div>

<!-- Application Summary -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Product</p>
        <p class="font-semibold"><?php echo htmlspecialchars($app['product_name']); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Requested Amount</p>
        <p class="text-2xl font-bold text-blue-600">UGX <?php echo number_format($app['amount_requested']); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Interest Rate</p>
        <p class="font-semibold"><?php echo $app['interest_rate']; ?>%</p>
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
                <label class="form-label">Amount to Disburse (UGX) *</label>
                <input type="number" name="amount_disbursed" class="form-control" step="0.01" min="0.01"
                       value="<?php echo htmlspecialchars($_POST['amount_disbursed'] ?? $app['amount_requested']); ?>" required>
                <p class="text-xs text-gray-500 mt-1">Max: UGX <?php echo number_format($app['amount_requested']); ?></p>
            </div>
            <div class="form-group">
                <label class="form-label">Disbursement Date *</label>
                <input type="date" name="disbursement_date" class="form-control"
                       value="<?php echo htmlspecialchars($_POST['disbursement_date'] ?? date('Y-m-d')); ?>" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Repayment Start Date *</label>
                <input type="date" name="repayment_start_date" class="form-control"
                       value="<?php echo htmlspecialchars($_POST['repayment_start_date'] ?? date('Y-m-d', strtotime('+1 month'))); ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Notes</label>
                <input type="text" name="notes" class="form-control"
                       value="<?php echo htmlspecialchars($_POST['notes'] ?? ''); ?>">
            </div>
        </div>
        
        <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">
            <p class="text-sm text-green-800">
                <i class="fa-solid fa-info-circle mr-2"></i>
                Interest will be calculated at <?php echo $app['interest_rate']; ?>% per annum.
                Total repayable: UGX <?php echo number_format($app['amount_requested'] * (1 + $app['interest_rate'] / 100)); ?>
            </p>
        </div>
        
        <div class="flex gap-3 mt-6 pt-4 border-t">
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-hand-holding-dollar"></i> Disburse Loan
            </button>
            <a href="<?php echo BASE_URL; ?>/loans/applications.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php
$content = ob_get_clean();
renderPage('Disburse Loan', 'Disburse approved loan', $content);
?>