<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('procurement.edit');

$db = Database::getInstance();
$request_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$request_id) {
    header('Location: ' . BASE_URL . '/procurement/index.php');
    exit;
}

// Get request data
$sql = "SELECT * FROM procurement_requests WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $request_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();

if (!$request) {
    header('Location: ' . BASE_URL . '/procurement/index.php');
    exit;
}

// Get items
$items = $db->query("SELECT * FROM procurement_items WHERE request_id = $request_id");

// Get suppliers
$suppliers = $db->query("SELECT id, name FROM suppliers WHERE status = 'active' ORDER BY name");

$statuses = ['draft', 'submitted', 'reviewed', 'approved', 'rejected', 'ordered', 'delivered', 'paid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $estimated_cost = (float)($_POST['estimated_cost'] ?? 0);
    $supplier_id = (int)($_POST['supplier_id'] ?? 0) ?: null;
    $delivery_date = sanitize($_POST['delivery_date'] ?? '');
    $status = sanitize($_POST['status'] ?? 'draft');
    $notes = sanitize($_POST['notes'] ?? '');
    
    $errors = [];
    if (empty($title)) $errors[] = 'Title is required';
    if ($estimated_cost <= 0) $errors[] = 'Estimated cost must be greater than zero';
    
    if (empty($errors)) {
        $sql = "UPDATE procurement_requests SET 
                title = ?, description = ?, estimated_cost = ?, 
                supplier_id = ?, delivery_date = ?, status = ?, notes = ?
                WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "ssdisssi",
            $title, $description, $estimated_cost,
            $supplier_id, $delivery_date, $status, $notes,
            $request_id
        );
        
        if ($stmt->execute()) {
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'updated_procurement_request', 'procurement', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $request_id, json_encode(['title' => $title]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Procurement request updated successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/procurement/view.php?id=' . $request_id);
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
        <a href="<?php echo BASE_URL; ?>/procurement/view.php?id=<?php echo $request_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Procurement Request</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($request['request_ref']); ?></p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Request Information</h2>
    
    <div class="form-group">
        <label class="form-label">Title *</label>
        <input type="text" name="title" class="form-control" 
               value="<?php echo htmlspecialchars($request['title']); ?>" required>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($request['description']); ?></textarea>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Estimated Cost (UGX) *</label>
            <input type="number" name="estimated_cost" class="form-control" step="0.01" min="0.01"
                   value="<?php echo htmlspecialchars($request['estimated_cost']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <?php foreach ($statuses as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo $request['status'] === $s ? 'selected' : ''; ?>>
                    <?php echo ucfirst($s); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Supplier</label>
            <select name="supplier_id" class="form-control">
                <option value="0">Select Supplier</option>
                <?php while ($s = $suppliers->fetch_assoc()): ?>
                <option value="<?php echo $s['id']; ?>" <?php echo (int)$request['supplier_id'] === $s['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($s['name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Delivery Date</label>
            <input type="date" name="delivery_date" class="form-control" 
                   value="<?php echo htmlspecialchars($request['delivery_date']); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="2" class="form-control"><?php echo htmlspecialchars($request['notes']); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Request
        </button>
        <a href="<?php echo BASE_URL; ?>/procurement/view.php?id=<?php echo $request_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Edit Procurement Request', 'Edit procurement request details', $content);
?>