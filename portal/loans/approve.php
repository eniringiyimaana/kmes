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
               lp.product_name, lp.interest_rate, lp.repayment_period_months
        FROM loan_applications la
        LEFT JOIN members m ON la.member_id = m.id
        LEFT JOIN loan_products lp ON la.loan_product_id = lp.id
        WHERE la.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $app_id);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();

if (!$app) {
    header('Location: ' . BASE_URL . '/loans/applications.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $action = sanitize($_POST['action'] ?? '');
    $review_notes = sanitize($_POST['review_notes'] ?? '');
    
    if ($action === 'approve') {
        // Approve the application
        $sql = "UPDATE loan_applications 
                SET status = 'approved', approved_by = ?, approved_at = NOW() 
                WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("ii", $auth->getUserId(), $app_id);
        
        if ($stmt->execute()) {
            $success = "Application approved! You can now disburse the loan.";
            
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'approved_loan_application', 'loans', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $app_id, json_encode(['status' => 'approved']), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: ' . BASE_URL . '/loans/applications.php');
            exit;
        } else {
            $error = 'Error approving application: ' . $db->getConnection()->error;
        }
        
    } elseif ($action === 'reject') {
        $rejection_reason = sanitize($_POST['rejection_reason'] ?? '');
        if (empty($rejection_reason)) {
            $error = 'Please provide a reason for rejection.';
        } else {
            $sql = "UPDATE loan_applications 
                    SET status = 'rejected', rejected_reason = ?, reviewed_by = ?, reviewed_at = NOW() 
                    WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("sii", $rejection_reason, $auth->getUserId(), $app_id);
            
            if ($stmt->execute()) {
                $success = "Application rejected.";
                
                $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                              VALUES (?, 'rejected_loan_application', 'loans', ?, ?, ?)";
                $audit_stmt = $db->prepare($audit_sql);
                $audit_stmt->bind_param("iiss", $auth->getUserId(), $app_id, json_encode(['status' => 'rejected']), $_SERVER['REMOTE_ADDR']);
                $audit_stmt->execute();
                
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . BASE_URL . '/loans/applications.php');
                exit;
            } else {
                $error = 'Error rejecting application: ' . $db->getConnection()->error;
            }
        }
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
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-sm bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($app['application_ref']); ?></span>
                <?php echo getStatusBadge($app['status']); ?>
            </div>
            <h1 class="text-2xl font-bold text-gray-800 mt-2"><?php echo htmlspecialchars($app['member_name']); ?></h1>
            <div class="flex flex-wrap gap-4 text-sm text-gray-600 mt-1">
                <span><i class="fa-solid fa-id-card"></i> #<?php echo htmlspecialchars($app['member_number']); ?></span>
                <span><i class="fa-solid fa-credit-card"></i> UGX <?php echo number_format($app['amount_requested']); ?></span>
                <span><i class="fa-solid fa-percent"></i> <?php echo $app['interest_rate']; ?>% interest</span>
                <span><i class="fa-solid fa-clock"></i> <?php echo $app['repayment_period_months']; ?> months</span>
            </div>
            <?php if ($app['purpose']): ?>
            <div class="mt-2 p-3 bg-gray-50 rounded-lg">
                <p class="text-sm font-medium text-gray-700">Purpose:</p>
                <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($app['purpose'])); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($app['status'] === 'applied' || $app['status'] === 'under_review'): ?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Approve Form -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-check-circle text-green-600"></i> Approve Application</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="approve">
            
            <div class="form-group">
                <label class="form-label">Review Notes</label>
                <textarea name="review_notes" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['review_notes'] ?? ''); ?></textarea>
            </div>
            
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium mt-2">
                <i class="fa-solid fa-check"></i> Approve Application
            </button>
        </form>
    </div>
    
    <!-- Reject Form -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-xmark-circle text-red-600"></i> Reject Application</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="reject">
            
            <div class="form-group">
                <label class="form-label">Reason for Rejection *</label>
                <textarea name="rejection_reason" rows="3" class="form-control" required><?php echo htmlspecialchars($_POST['rejection_reason'] ?? ''); ?></textarea>
            </div>
            
            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-medium mt-2">
                <i class="fa-solid fa-xmark"></i> Reject Application
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Review Loan Application', 'Approve or reject a loan application', $content);
?>