<?php
require_once __DIR__ . '/../includes/page_start.php';
// $auth->requirePermission('finance.create');

$db = Database::getInstance();
$error = '';
$success = '';

$budget_types = ['organization', 'project', 'enterprise', 'department'];

// Deep-link support: projects/view.php links here with ?project_id=X
$prefill_project_id = (int)($_GET['project_id'] ?? 0);
$prefill_type = sanitize($_GET['budget_type'] ?? '');
if ($prefill_project_id) {
    $prefill_type = 'project';
}

// Source lists for linking budgets to projects / enterprises
$projects = $db->query("SELECT id, project_name FROM projects WHERE status != 'closed' ORDER BY project_name");
$enterprises = $db->query("SELECT id, enterprise_name FROM enterprises WHERE status != 'closed' ORDER BY enterprise_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $budget_ref = generateReference('BUD');
    $title = sanitize($_POST['title'] ?? '');
    $budget_type = sanitize($_POST['budget_type'] ?? 'organization');
    $source_id = (int)($_POST['source_id'] ?? 0) ?: null;
    $fiscal_year = sanitize($_POST['fiscal_year'] ?? date('Y'));
    $total_amount = (float)($_POST['total_amount'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'draft');
    $notes = sanitize($_POST['notes'] ?? '');
    
    $errors = [];
    if (empty($title)) $errors[] = 'Title is required';
    if ($total_amount <= 0) $errors[] = 'Total amount must be greater than zero';
    if (empty($fiscal_year)) $errors[] = 'Fiscal year is required';
    if (in_array($budget_type, ['project', 'enterprise'], true) && !$source_id) {
        $errors[] = $budget_type === 'project'
            ? 'Please select the project this budget belongs to'
            : 'Please select the enterprise this budget belongs to';
    }
    
    if (empty($errors)) {
        $sql = "INSERT INTO budgets (budget_ref, title, budget_type, source_id, fiscal_year, total_amount, actual_spent, status, notes, created_by)
                VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("sssisdssi", $budget_ref, $title, $budget_type, $source_id, $fiscal_year, $total_amount, $status, $notes, $auth->getUserId());
        
        if ($stmt->execute()) {
            $budget_id = $db->lastInsertId();
            
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_budget', 'finance', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $budget_id, json_encode(['ref' => $budget_ref, 'amount' => $total_amount, 'budget_type' => $budget_type, 'source_id' => $source_id]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Budget <strong>$budget_ref</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            header('Location: ' . BASE_URL . '/finance/budget_view.php?id=' . $budget_id);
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
        <a href="<?php echo BASE_URL; ?>/finance/budgets.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Create Budget</h1>
            <p class="text-gray-500 text-sm">Plan and allocate organizational funds</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-group">
        <label class="form-label">Budget Title *</label>
        <input type="text" name="title" class="form-control"
               value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Budget Type</label>
            <select name="budget_type" class="form-control">
                <?php foreach ($budget_types as $type): ?>
                <option value="<?php echo $type; ?>" <?php echo ($_POST['budget_type'] ?? $prefill_type) === $type ? 'selected' : ''; ?>>
                    <?php echo ucfirst($type); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Fiscal Year *</label>
            <select name="fiscal_year" class="form-control" required>
                <?php for ($y = date('Y') - 2; $y <= date('Y') + 2; $y++): ?>
                <option value="<?php echo $y; ?>" <?php echo ($_POST['fiscal_year'] ?? date('Y')) == $y ? 'selected' : ''; ?>>
                    <?php echo $y; ?>
                </option>
                <?php endfor; ?>
            </select>
        </div>
    </div>

    <?php $effective_type = $_POST['budget_type'] ?? $prefill_type; ?>
    <?php if (in_array($effective_type, ['project', 'enterprise'], true)): ?>
    <div class="form-group">
        <label class="form-label"><?php echo $effective_type === 'project' ? 'Project' : 'Enterprise'; ?> *</label>
        <select name="source_id" class="form-control" required>
            <option value="">-- Select <?php echo $effective_type === 'project' ? 'Project' : 'Enterprise'; ?> --</option>
            <?php if ($effective_type === 'project'): ?>
            <?php while ($p = $projects->fetch_assoc()): ?>
            <option value="<?php echo $p['id']; ?>" <?php echo (int)($_POST['source_id'] ?? $prefill_project_id) === (int)$p['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($p['project_name']); ?>
            </option>
            <?php endwhile; ?>
            <?php else: ?>
            <?php while ($e = $enterprises->fetch_assoc()): ?>
            <option value="<?php echo $e['id']; ?>" <?php echo (int)($_POST['source_id'] ?? 0) === (int)$e['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($e['enterprise_name']); ?>
            </option>
            <?php endwhile; ?>
            <?php endif; ?>
        </select>
        <p class="text-xs text-gray-500 mt-1">Links this budget to the selected <?php echo ucfirst($effective_type); ?>, so it appears on the project/enterprise page and in filtered lists.</p>
    </div>
    <?php endif; ?>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Total Amount (UGX) *</label>
            <input type="number" name="total_amount" class="form-control" step="0.01" min="0.01"
                   value="<?php echo htmlspecialchars($_POST['total_amount'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="draft" <?php echo ($_POST['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                <option value="approved" <?php echo ($_POST['status'] ?? '') === 'approved' ? 'selected' : ''; ?>>Approved</option>
                <option value="active" <?php echo ($_POST['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="closed" <?php echo ($_POST['status'] ?? '') === 'closed' ? 'selected' : ''; ?>>Closed</option>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Create Budget
        </button>
        <a href="<?php echo BASE_URL; ?>/finance/budgets.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php
$content = ob_get_clean();
renderPage('Create Budget', 'Plan and allocate organizational funds', $content);
?>