<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('loans.create');

$db = Database::getInstance();
$error = '';
$success = '';

// Check if table exists
$table_check = $db->query("SHOW TABLES LIKE 'loan_products'");
$table_exists = $table_check && $table_check->num_rows > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $product_name = sanitize($_POST['product_name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $interest_rate = (float)($_POST['interest_rate'] ?? 0);
    $min_amount = (float)($_POST['min_amount'] ?? 0);
    $max_amount = (float)($_POST['max_amount'] ?? 0);
    $repayment_period_months = (int)($_POST['repayment_period_months'] ?? 1);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    if (empty($product_name)) $errors[] = 'Product name is required';
    if ($interest_rate < 0) $errors[] = 'Interest rate cannot be negative';
    if ($min_amount <= 0) $errors[] = 'Minimum amount must be greater than zero';
    if ($max_amount <= 0) $errors[] = 'Maximum amount must be greater than zero';
    if ($min_amount > $max_amount) $errors[] = 'Minimum amount cannot exceed maximum amount';
    if ($repayment_period_months <= 0) $errors[] = 'Repayment period must be greater than zero';
    
    // Check if product name exists
    if ($product_name) {
        $check_sql = "SELECT id FROM loan_products WHERE product_name = ?";
        $check_stmt = $db->prepare($check_sql);
        $check_stmt->bind_param("s", $product_name);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $errors[] = 'Product name already exists';
        }
    }
    
    if (empty($errors)) {
        $sql = "INSERT INTO loan_products (
            product_name, description, interest_rate, min_amount, max_amount, 
            repayment_period_months, is_active, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "ssdddisi",
            $product_name,
            $description,
            $interest_rate,
            $min_amount,
            $max_amount,
            $repayment_period_months,
            $is_active,
            $auth->getUserId()
        );
        
        if ($stmt->execute()) {
            $product_id = $db->lastInsertId();
            
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_loan_product', 'loans', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $product_id, json_encode(['name' => $product_name]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Loan product <strong>$product_name</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            header('Location: ' . BASE_URL . '/loans/products.php');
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
        <a href="<?php echo BASE_URL; ?>/loans/products.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Create Loan Product</h1>
            <p class="text-gray-500 text-sm">Define a new loan product with terms and conditions</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!$table_exists): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-lg mb-4">
    <i class="fa-solid fa-triangle-exclamation mr-2"></i>
    Loan products table does not exist. Please run the database setup first.
</div>
<?php else: ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-group">
        <label class="form-label">Product Name *</label>
        <input type="text" name="product_name" class="form-control"
               value="<?php echo htmlspecialchars($_POST['product_name'] ?? ''); ?>" required>
        <p class="text-xs text-gray-500 mt-1">e.g., "Youth Empowerment Loan", "Enterprise Growth Loan"</p>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Interest Rate (%) *</label>
            <input type="number" name="interest_rate" class="form-control" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($_POST['interest_rate'] ?? 5); ?>" required>
            <p class="text-xs text-gray-500 mt-1">Annual interest rate</p>
        </div>
        <div class="form-group">
            <label class="form-label">Repayment Period (Months) *</label>
            <input type="number" name="repayment_period_months" class="form-control" min="1"
                   value="<?php echo htmlspecialchars($_POST['repayment_period_months'] ?? 12); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Minimum Amount (UGX) *</label>
            <input type="number" name="min_amount" class="form-control" step="0.01" min="0.01"
                   value="<?php echo htmlspecialchars($_POST['min_amount'] ?? 100000); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Maximum Amount (UGX) *</label>
            <input type="number" name="max_amount" class="form-control" step="0.01" min="0.01"
                   value="<?php echo htmlspecialchars($_POST['max_amount'] ?? 5000000); ?>" required>
        </div>
    </div>
    
    <div class="form-group">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" <?php echo isset($_POST['is_active']) || empty($_POST) ? 'checked' : ''; ?>>
            <span class="text-sm text-gray-700">Active</span>
        </label>
        <p class="text-xs text-gray-500 mt-1">Inactive products will not appear in loan applications</p>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Product
        </button>
        <a href="<?php echo BASE_URL; ?>/loans/products.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Create Loan Product', 'Define a new loan product with terms and conditions', $content);
?>