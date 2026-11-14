<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('suppliers.edit');

$db = Database::getInstance();
$supplier_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$supplier_id) {
    header('Location: ' . BASE_URL . '/suppliers/index.php');
    exit;
}

// Get supplier data
$sql = "SELECT * FROM suppliers WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$supplier = $stmt->get_result()->fetch_assoc();

if (!$supplier) {
    header('Location: ' . BASE_URL . '/suppliers/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $name = sanitize($_POST['name'] ?? '');
    $contact_person = sanitize($_POST['contact_person'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $tax_number = sanitize($_POST['tax_number'] ?? '');
    $registration_number = sanitize($_POST['registration_number'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');
    $performance_notes = sanitize($_POST['performance_notes'] ?? '');
    
    $errors = [];
    if (empty($name)) $errors[] = 'Supplier name is required';
    if (empty($phone)) $errors[] = 'Phone number is required';
    
    // Check duplicate phone (excluding current)
    if ($phone && $phone !== $supplier['phone']) {
        $check = $db->prepare("SELECT id FROM suppliers WHERE phone = ? AND id != ?");
        $check->bind_param("si", $phone, $supplier_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Phone number already exists';
        }
    }
    
    if (empty($errors)) {
        $sql = "UPDATE suppliers SET 
                name = ?, contact_person = ?, phone = ?, email = ?, address = ?,
                tax_number = ?, registration_number = ?, status = ?, performance_notes = ?
                WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "sssssssssi",
            $name, $contact_person, $phone, $email, $address,
            $tax_number, $registration_number, $status, $performance_notes,
            $supplier_id
        );
        
        if ($stmt->execute()) {
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'updated_supplier', 'suppliers', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $supplier_id, json_encode(['name' => $name]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Supplier <strong>$name</strong> updated successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/suppliers/view.php?id=' . $supplier_id);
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
        <a href="<?php echo BASE_URL; ?>/suppliers/view.php?id=<?php echo $supplier_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Supplier</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($supplier['supplier_number']); ?></p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-group">
        <label class="form-label">Supplier Name *</label>
        <input type="text" name="name" class="form-control" 
               value="<?php echo htmlspecialchars($supplier['name']); ?>" required>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Contact Person</label>
            <input type="text" name="contact_person" class="form-control" 
                   value="<?php echo htmlspecialchars($supplier['contact_person']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Phone *</label>
            <input type="tel" name="phone" class="form-control" 
                   value="<?php echo htmlspecialchars($supplier['phone']); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" 
                   value="<?php echo htmlspecialchars($supplier['email']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Tax Number</label>
            <input type="text" name="tax_number" class="form-control" 
                   value="<?php echo htmlspecialchars($supplier['tax_number']); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Address</label>
        <textarea name="address" rows="2" class="form-control"><?php echo htmlspecialchars($supplier['address']); ?></textarea>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Registration Number</label>
            <input type="text" name="registration_number" class="form-control" 
                   value="<?php echo htmlspecialchars($supplier['registration_number']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="active" <?php echo $supplier['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $supplier['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Performance Notes</label>
        <textarea name="performance_notes" rows="3" class="form-control"><?php echo htmlspecialchars($supplier['performance_notes']); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Supplier
        </button>
        <a href="<?php echo BASE_URL; ?>/suppliers/view.php?id=<?php echo $supplier_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Edit Supplier', 'Update supplier details', $content);
?>