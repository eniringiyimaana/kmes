<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('procurement.approve');

$db = Database::getInstance();
$request_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$request_id) {
    header('Location: ' . BASE_URL . '/procurement/index.php');
    exit;
}

// Get request data
$request = $db->query("SELECT * FROM procurement_requests WHERE id = $request_id")->fetch_assoc();

if (!$request || !in_array($request['status'], ['submitted', 'reviewed'])) {
    $_SESSION['flash_message'] = "This request cannot be approved.";
    $_SESSION['flash_type'] = 'warning';
    header('Location: ' . BASE_URL . '/procurement/view.php?id=' . $request_id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    $actual_cost = (float)($_POST['actual_cost'] ?? $request['estimated_cost']);
    
    if ($action === 'approve') {
        $sql = "UPDATE procurement_requests SET 
                status = 'approved', approved_by = ?, approved_at = NOW(), 
                actual_cost = ?, notes = CONCAT(notes, '\nApproval Notes: ', ?)
                WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("idsi", $auth->getUserId(), $actual_cost, $notes, $request_id);
        
    } elseif ($action === 'reject') {
        $reason = sanitize($_POST['rejection_reason'] ?? '');
        if (empty($reason)) {
            $error = 'Please provide a reason for rejection.';
        } else {
            $sql = "UPDATE procurement_requests SET 
                    status = 'rejected', notes = CONCAT(notes, '\nRejected: ', ?)
                    WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("si", $reason, $request_id);
        }
    }
    
    if (empty($error) && isset($stmt) && $stmt->execute()) {
        // Log audit
        $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                      VALUES (?, 'procurement_$action', 'procurement', ?, ?, ?)";
        $audit_stmt = $db->prepare($audit_sql);
        $audit_stmt->bind_param("iiss", $auth->getUserId(), $request_id, json_encode(['status' => $action]), $_SERVER['REMOTE_ADDR']);
        $audit_stmt->execute();
        
        $_SESSION['flash_message'] = "Procurement request " . ($action === 'approve' ? 'approved' : 'rejected') . " successfully!";
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . BASE_URL . '/procurement/view.php?id=' . $request_id);
        exit;
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/procurement/view.php?id=<?php echo $request_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Request
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-check-circle"></i> Review Procurement Request</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($request['request_ref']); ?> - <?php echo htmlspecialchars($request['title']); ?></p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Approve Form -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-green-600 mb-4"><i class="fa-solid fa-check-circle"></i> Approve Request</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="approve">
            
            <div class="form-group">
                <label class="form-label">Actual Cost (UGX)</label>
                <input type="number" name="actual_cost" class="form-control" step="0.01" min="0"
                       value="<?php echo htmlspecialchars($request['estimated_cost']); ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label">Approval Notes</label>
                <textarea name="notes" rows="3" class="form-control"></textarea>
            </div>
            
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-check"></i> Approve Request
            </button>
        </form>
    </div>
    
    <!-- Reject Form -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-red-600 mb-4"><i class="fa-solid fa-xmark-circle"></i> Reject Request</h3>
        <form method="POST" onsubmit="return confirm('Reject this procurement request?')">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="reject">
            
            <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="form-group">
                <label class="form-label">Reason for Rejection *</label>
                <textarea name="rejection_reason" rows="3" class="form-control" required></textarea>
            </div>
            
            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-xmark"></i> Reject Request
            </button>
        </form>
    </div>
</div>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
</style>

<?php
$content = ob_get_clean();
renderPage('Review Procurement Request', 'Approve or reject procurement request', $content);
?>