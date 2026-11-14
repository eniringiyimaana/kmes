<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('apprenticeships.edit');

$db = Database::getInstance();
$apprenticeship_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$apprenticeship_id) {
    header('Location: ' . BASE_URL . '/apprenticeships/index.php');
    exit;
}

// Get apprenticeship data
$sql = "SELECT a.*, 
               CONCAT(m.first_name, ' ', m.last_name) as apprentice_name
        FROM apprenticeships a
        LEFT JOIN members m ON a.apprentice_id = m.id
        WHERE a.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $apprenticeship_id);
$stmt->execute();
$apprenticeship = $stmt->get_result()->fetch_assoc();

if (!$apprenticeship) {
    header('Location: ' . BASE_URL . '/apprenticeships/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $assessment_result = sanitize($_POST['assessment_result'] ?? '');
    $verified_by = $auth->getUserId();
    $verified_at = date('Y-m-d H:i:s');
    
    if (empty($assessment_result)) {
        $error = 'Assessment result is required';
    } else {
        $sql = "UPDATE apprenticeships SET 
                assessment_result = CONCAT(assessment_result, '\n\n--- Assessment on ', NOW(), ' ---\n', ?),
                verified_by = ?, verified_at = ?
                WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("sisi", $assessment_result, $verified_by, $verified_at, $apprenticeship_id);
        $stmt->execute();
        
        // Log audit
        $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                      VALUES (?, 'recorded_assessment', 'apprenticeships', ?, ?, ?)";
        $audit_stmt = $db->prepare($audit_sql);
        $audit_stmt->bind_param("iiss", $auth->getUserId(), $apprenticeship_id, json_encode(['assessment' => $assessment_result]), $_SERVER['REMOTE_ADDR']);
        $audit_stmt->execute();
        
        $_SESSION['flash_message'] = "Assessment recorded successfully!";
        $_SESSION['flash_type'] = 'success';
        
        header('Location: ' . BASE_URL . '/apprenticeships/view.php?id=' . $apprenticeship_id . '&tab=assessment');
        exit;
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/apprenticeships/view.php?id=<?php echo $apprenticeship_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Apprenticeship
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-clipboard-check"></i> Record Assessment</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($apprenticeship['apprentice_name']); ?> - <?php echo htmlspecialchars($apprenticeship['skill_name'] ?? ''); ?></p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-group">
        <label class="form-label">Assessment Result *</label>
        <textarea name="assessment_result" rows="6" class="form-control" required
                  placeholder="Describe the assessment results, skills demonstrated, areas for improvement..."></textarea>
        <p class="text-xs text-gray-500 mt-1">This will be added to the assessment history</p>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Record Assessment
        </button>
        <a href="<?php echo BASE_URL; ?>/apprenticeships/view.php?id=<?php echo $apprenticeship_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
</style>

<?php
$content = ob_get_clean();
renderPage('Record Assessment', 'Record apprenticeship assessment', $content);
?>