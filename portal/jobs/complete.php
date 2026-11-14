<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('jobs.edit');

$db = Database::getInstance();
$job_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$job_id) {
    header('Location: ' . BASE_URL . '/jobs/index.php');
    exit;
}

// Get job data
$job = $db->query("SELECT * FROM jobs WHERE id = $job_id")->fetch_assoc();
if (!$job || !in_array($job['status'], ['assigned', 'in_progress'])) {
    $_SESSION['flash_message'] = "This job cannot be completed.";
    $_SESSION['flash_type'] = 'warning';
    header('Location: ' . BASE_URL . '/jobs/view.php?id=' . $job_id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $completion_notes = sanitize($_POST['completion_notes'] ?? '');
    $customer_feedback = sanitize($_POST['customer_feedback'] ?? '');
    $rating = (int)($_POST['rating'] ?? 0);
    $revenue_amount = (float)($_POST['revenue_amount'] ?? 0);
    $expenses_amount = (float)($_POST['expenses_amount'] ?? 0);
    
    $sql = "UPDATE jobs SET 
            status = 'completed', 
            completed_at = NOW(),
            completion_notes = ?,
            customer_feedback = ?,
            rating = ?,
            revenue_amount = ?,
            expenses_amount = ?
            WHERE id = ?";
    
    $stmt = $db->prepare($sql);
    $stmt->bind_param("ssiddi", $completion_notes, $customer_feedback, $rating, $revenue_amount, $expenses_amount, $job_id);
    
    if ($stmt->execute()) {
        // Log audit
        $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                      VALUES (?, 'completed_job', 'jobs', ?, ?, ?)";
        $audit_stmt = $db->prepare($audit_sql);
        // bind_param takes variables by reference - never inline calls.
        $audit_user_id = $auth->getUserId();
        $audit_values = json_encode(['status' => 'completed']);
        $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $audit_stmt->bind_param("iiss", $audit_user_id, $job_id, $audit_values, $audit_ip);
        $audit_stmt->execute();
        
        $_SESSION['flash_message'] = "Job completed successfully!";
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
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-check-circle"></i> Complete Job</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($job['job_number']); ?></p>
</div>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <?php echo CSRF::getTokenField(); ?>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Revenue Amount (UGX)</label>
            <input type="number" name="revenue_amount" class="form-control" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($_POST['revenue_amount'] ?? 0); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Expenses Amount (UGX)</label>
            <input type="number" name="expenses_amount" class="form-control" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($_POST['expenses_amount'] ?? 0); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Completion Notes</label>
        <textarea name="completion_notes" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['completion_notes'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="form-label">Customer Feedback</label>
        <textarea name="customer_feedback" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['customer_feedback'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="form-label">Customer Rating</label>
        <select name="rating" class="form-control">
            <option value="0">No Rating</option>
            <option value="1">⭐</option>
            <option value="2">⭐⭐</option>
            <option value="3">⭐⭐⭐</option>
            <option value="4">⭐⭐⭐⭐</option>
            <option value="5">⭐⭐⭐⭐⭐</option>
        </select>
    </div>
    
    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
        <p class="text-sm text-yellow-800">
            <i class="fa-solid fa-triangle-exclamation mr-2"></i>
            Completing this job will mark it as finished and update the financial summary.
        </p>
    </div>
    
    <div class="flex gap-3 mt-4 pt-4 border-t">
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-check"></i> Complete Job
        </button>
        <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php
$content = ob_get_clean();
renderPage('Complete Job', 'Mark job as completed', $content);
?>