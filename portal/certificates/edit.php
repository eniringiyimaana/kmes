<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('certificates.edit');

$db = Database::getInstance();
$certificate_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$certificate_id) {
    header('Location: ' . BASE_URL . '/certificates/index.php');
    exit;
}

// Get certificate data
$sql = "SELECT * FROM certificates WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $certificate_id);
$stmt->execute();
$certificate = $stmt->get_result()->fetch_assoc();

if (!$certificate) {
    header('Location: ' . BASE_URL . '/certificates/index.php');
    exit;
}

$certificate_types = ['training', 'apprenticeship', 'skill', 'other'];
$statuses = ['draft', 'issued', 'revoked'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $certificate_type = sanitize($_POST['certificate_type'] ?? 'training');
    $issue_date = sanitize($_POST['issue_date'] ?? '');
    $expiry_date = sanitize($_POST['expiry_date'] ?? '');
    $status = sanitize($_POST['status'] ?? 'issued');
    $notes = sanitize($_POST['notes'] ?? '');
    
    $errors = [];
    if (empty($issue_date)) $errors[] = 'Issue date is required';
    
    if (empty($errors)) {
        $sql = "UPDATE certificates SET 
                certificate_type = ?, issue_date = ?, expiry_date = ?, 
                status = ?, notes = ?
                WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "sssssi",
            $certificate_type, $issue_date, $expiry_date,
            $status, $notes,
            $certificate_id
        );
        
        if ($stmt->execute()) {
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'updated_certificate', 'certificates', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $certificate_id, json_encode(['status' => $status]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Certificate updated successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/certificates/view.php?id=' . $certificate_id);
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
        <a href="<?php echo BASE_URL; ?>/certificates/view.php?id=<?php echo $certificate_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Certificate</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($certificate['certificate_number']); ?></p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Certificate Type</label>
            <select name="certificate_type" class="form-control">
                <?php foreach ($certificate_types as $type): ?>
                <option value="<?php echo $type; ?>" <?php echo $certificate['certificate_type'] === $type ? 'selected' : ''; ?>>
                    <?php echo ucfirst($type); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <?php foreach ($statuses as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo $certificate['status'] === $s ? 'selected' : ''; ?>>
                    <?php echo ucfirst($s); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Issue Date *</label>
            <input type="date" name="issue_date" class="form-control" 
                   value="<?php echo htmlspecialchars($certificate['issue_date']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Expiry Date</label>
            <input type="date" name="expiry_date" class="form-control" 
                   value="<?php echo htmlspecialchars($certificate['expiry_date'] ?? ''); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="3" class="form-control"><?php echo htmlspecialchars($certificate['notes']); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Certificate
        </button>
        <a href="<?php echo BASE_URL; ?>/certificates/view.php?id=<?php echo $certificate_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
</style>

<?php
$content = ob_get_clean();
renderPage('Edit Certificate', 'Update certificate details', $content);
?>