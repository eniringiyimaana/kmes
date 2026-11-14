<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('loans.create');

$db = Database::getInstance();
$error = '';
$success = '';

// Get members for dropdown
$members_sql = "SELECT id, CONCAT(first_name, ' ', last_name) as name, member_number FROM members WHERE status = 'active' ORDER BY first_name";
$members = $db->query($members_sql);

// Get loan products for dropdown
$products_sql = "SELECT id, product_name, interest_rate, max_amount, repayment_period_months FROM loan_products WHERE is_active = 1 ORDER BY product_name";
$products = $db->query($products_sql);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $member_id = (int)($_POST['member_id'] ?? 0);
    $loan_product_id = (int)($_POST['loan_product_id'] ?? 0);
    $amount_requested = (float)($_POST['amount_requested'] ?? 0);
    $repayment_period_months = (int)($_POST['repayment_period_months'] ?? 1);
    $purpose = sanitize($_POST['purpose'] ?? '');
    
    $errors = [];
    if (!$member_id) $errors[] = 'Please select a member';
    if (!$loan_product_id) $errors[] = 'Please select a loan product';
    if ($amount_requested <= 0) $errors[] = 'Amount must be greater than zero';
    if (empty($purpose)) $errors[] = 'Please state the purpose of the loan';
    
    if (empty($errors)) {
        $application_ref = generateReference('LAPP');
        
        $sql = "INSERT INTO loan_applications (
            application_ref, member_id, loan_product_id, amount_requested, 
            purpose, repayment_period_months, status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, 'applied', NOW())";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param("siidsi", $application_ref, $member_id, $loan_product_id, $amount_requested, $purpose, $repayment_period_months);
        
        if ($stmt->execute()) {
            $app_id = $db->lastInsertId();
            
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_loan_application', 'loans', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $app_id, json_encode(['ref' => $application_ref]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Loan application <strong>$application_ref</strong> submitted successfully!";
            $_SESSION['flash_type'] = 'success';
            
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            header('Location: ' . BASE_URL . '/loans/applications.php');
            exit;
        } else {
            $error = 'Database error: ' . $db->getConnection()->error;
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
        <a href="<?php echo BASE_URL; ?>/loans/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-file-invoice"></i> Apply for Loan</h1>
            <p class="text-gray-500 text-sm">Submit a new loan application</p>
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
                <label class="form-label">Member *</label>
                <select name="member_id" class="form-control" required>
                    <option value="">Select Member</option>
                    <?php while ($m = $members->fetch_assoc()): ?>
                    <option value="<?php echo $m['id']; ?>" <?php echo ((int)($_POST['member_id'] ?? 0)) === $m['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($m['name'] . ' (#' . $m['member_number'] . ')'); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Loan Product *</label>
                <select name="loan_product_id" class="form-control" required>
                    <option value="">Select Product</option>
                    <?php while ($p = $products->fetch_assoc()): ?>
                    <option value="<?php echo $p['id']; ?>" 
                            data-interest="<?php echo $p['interest_rate']; ?>"
                            data-max="<?php echo $p['max_amount']; ?>"
                            data-period="<?php echo $p['repayment_period_months']; ?>"
                            <?php echo ((int)($_POST['loan_product_id'] ?? 0)) === $p['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($p['product_name']); ?>
                        (<?php echo $p['interest_rate']; ?>% interest, up to UGX <?php echo number_format($p['max_amount']); ?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Amount Requested (UGX) *</label>
                <input type="number" name="amount_requested" class="form-control" step="0.01" min="0.01"
                       value="<?php echo htmlspecialchars($_POST['amount_requested'] ?? ''); ?>" required>
                <p class="text-xs text-gray-500 mt-1" id="amountHint"></p>
            </div>
            <div class="form-group">
                <label class="form-label">Repayment Period (Months)</label>
                <input type="number" name="repayment_period_months" class="form-control" min="1"
                       value="<?php echo htmlspecialchars($_POST['repayment_period_months'] ?? 12); ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Purpose of Loan *</label>
            <textarea name="purpose" rows="4" class="form-control" required><?php echo htmlspecialchars($_POST['purpose'] ?? ''); ?></textarea>
        </div>
        
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
            <p class="text-sm text-blue-800">
                <i class="fa-solid fa-info-circle mr-2"></i>
                Your application will be reviewed by the loan officer. You will be notified once it's approved.
            </p>
        </div>
        
        <div class="flex gap-3 mt-6 pt-4 border-t">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-paper-plane"></i> Submit Application
            </button>
            <a href="<?php echo BASE_URL; ?>/loans/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </a>
        </div>
    </form>
</div>

<script>
document.querySelector('select[name="loan_product_id"]').addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    const max = option.dataset.max || 0;
    const period = option.dataset.period || 12;
    document.getElementById('amountHint').textContent = 'Max: UGX ' + Number(max).toLocaleString() + ' | Period: ' + period + ' months';
    document.querySelector('input[name="repayment_period_months"]').value = period;
});
</script>

<?php
$content = ob_get_clean();
renderPage('Apply for Loan', 'Submit a new loan application', $content);
?>