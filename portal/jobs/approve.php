<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('jobs.approve');

$db = Database::getInstance();
$job_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$job_id) {
    header('Location: ' . BASE_URL . '/jobs/index.php');
    exit;
}

// Get job data
$sql = "SELECT j.*, " . contactNameSql('c') . " as customer_name FROM jobs j
        LEFT JOIN contacts c ON j.customer_id = c.id
        WHERE j.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $job_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();

if (!$job || !in_array($job['status'], ['requested', 'quoted'])) {
    $_SESSION['flash_message'] = "This job cannot be approved.";
    $_SESSION['flash_type'] = 'warning';
    header('Location: ' . BASE_URL . '/jobs/view.php?id=' . $job_id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $notes = sanitize($_POST['notes'] ?? '');
    $quotation_amount = (float)($_POST['quotation_amount'] ?? $job['quotation_amount']);
    
    $sql = "UPDATE jobs SET status = 'approved', approved_by = ?, approved_at = NOW(), quotation_amount = ? WHERE id = ?";
    $stmt = $db->prepare($sql);
    // bind_param takes variables by reference - never inline calls.
    $approved_by = $auth->getUserId();
    $stmt->bind_param("idi", $approved_by, $quotation_amount, $job_id);
    
    if ($stmt->execute()) {
        // Log audit
        $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                      VALUES (?, 'approved_job', 'jobs', ?, ?, ?)";
        $audit_stmt = $db->prepare($audit_sql);
        $audit_user_id = $auth->getUserId();
        $audit_values = json_encode(['status' => 'approved']);
        $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $audit_stmt->bind_param("iiss", $audit_user_id, $job_id, $audit_values, $audit_ip);
        $audit_stmt->execute();
        
        $_SESSION['flash_message'] = "Job approved successfully!";
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . BASE_URL . '/jobs/view.php?id=' . $job_id);
        exit;
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Job
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-check-circle"></i> Approve Job</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($job['job_number']); ?> - <?php echo htmlspecialchars($job['customer_name']); ?></p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Service</p>
        <p class="font-semibold"><?php echo htmlspecialchars($job['service_name'] ?? 'N/A'); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Location</p>
        <p class="font-semibold"><?php echo htmlspecialchars($job['location']); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Estimated Workers</p>
        <p class="font-semibold"><?php echo $job['estimated_workers']; ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Quotation</p>
        <p class="font-semibold">UGX <?php echo number_format($job['quotation_amount'] ?? 0); ?></p>
    </div>
</div>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <?php echo CSRF::getTokenField(); ?>
    
    <div class="form-group">
        <label class="form-label">Quotation Amount (UGX)</label>
        <input type="number" name="quotation_amount" class="form-control" step="0.01" min="0"
               value="<?php echo htmlspecialchars($job['quotation_amount'] ?? 0); ?>">
    </div>
    
    <div class="form-group">
        <label class="form-label">Approval Notes</label>
        <textarea name="notes" rows="3" class="form-control"></textarea>
    </div>
    
    <div class="flex gap-3 mt-4 pt-4 border-t">
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-check"></i> Approve Job
        </button>
        <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php
$content = ob_get_clean();
renderPage('Approve Job', 'Approve job request', $content);
?>