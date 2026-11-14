<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('suppliers.create');

$db = Database::getInstance();
$error = '';

function generateSupplierNumber() {
    $year = date('Y');
    $db = Database::getInstance();
    $result = $db->query("SELECT COUNT(*) as count FROM suppliers WHERE supplier_number LIKE 'SUP-$year%'");
    $row = $result->fetch_assoc();
    $number = ($row['count'] ?? 0) + 1;
    return 'SUP-' . $year . '-' . str_pad($number, 5, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $supplier_number = sanitize($_POST['supplier_number'] ?? generateSupplierNumber());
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
    
    // Check duplicate phone
    if ($phone) {
        $check = $db->prepare("SELECT id FROM suppliers WHERE phone = ?");
        $check->bind_param("s", $phone);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Phone number already exists';
        }
    }
    
    if (empty($errors)) {
        $user_id = $auth->getUserId();
        // Tolerate DBs where suppliers.created_by does not exist yet
        $has_created_by = false;
        $colCheckAdd = $db->query("SHOW COLUMNS FROM suppliers LIKE 'created_by'");
        if ($colCheckAdd && $colCheckAdd->num_rows > 0) {
            $has_created_by = true;
        }

        if ($has_created_by) {
            $sql = "INSERT INTO suppliers (
                supplier_number, name, contact_person, phone, email, address,
                tax_number, registration_number, status, performance_notes, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
            $stmt = $db->prepare($sql);
            $stmt->bind_param(
                "ssssssssssi",
                $supplier_number, $name, $contact_person, $phone, $email, $address,
                $tax_number, $registration_number, $status, $performance_notes,
                $user_id
            );
        } else {
            $sql = "INSERT INTO suppliers (
                supplier_number, name, contact_person, phone, email, address,
                tax_number, registration_number, status, performance_notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
            $stmt = $db->prepare($sql);
            $stmt->bind_param(
                "ssssssssss",
                $supplier_number, $name, $contact_person, $phone, $email, $address,
                $tax_number, $registration_number, $status, $performance_notes
            );
        }
        
        if ($stmt->execute()) {
            $supplier_id = $db->lastInsertId();
            
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_supplier', 'suppliers', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $supplier_id, json_encode(['name' => $name]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Supplier <strong>$name</strong> created successfully!";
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

// Generate supplier number if not set
if (!isset($_POST['supplier_number'])) {
    $supplier_number = generateSupplierNumber();
}

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/suppliers/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Add Supplier</h1>
            <p class="text-gray-500 text-sm">Register a new supplier in the system</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Supplier Information</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Supplier Number</label>
            <input type="text" name="supplier_number" class="form-control" 
                   value="<?php echo htmlspecialchars($supplier_number); ?>" readonly>
        </div>
        <div class="form-group">
            <label class="form-label">Supplier Name *</label>
            <input type="text" name="name" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Contact Person</label>
            <input type="text" name="contact_person" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['contact_person'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Phone *</label>
            <input type="tel" name="phone" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Tax Number</label>
            <input type="text" name="tax_number" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['tax_number'] ?? ''); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Address</label>
        <textarea name="address" rows="2" class="form-control"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Registration Number</label>
            <input type="text" name="registration_number" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['registration_number'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="active" <?php echo ($_POST['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo ($_POST['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Performance Notes</label>
        <textarea name="performance_notes" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['performance_notes'] ?? ''); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Save Supplier
        </button>
        <a href="<?php echo BASE_URL; ?>/suppliers/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Add Supplier', 'Register a new supplier in the system', $content);
?>