<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('customers.edit');

$db = Database::getInstance();
$customer_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$customer_id) {
    header('Location: ' . BASE_URL . '/customers/index.php');
    exit;
}

// Get customer data
$sql = "SELECT * FROM customers WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

if (!$customer) {
    header('Location: ' . BASE_URL . '/customers/index.php');
    exit;
}

// Customer types
$customer_types = ['farmer', 'household', 'business', 'contractor', 'community', 'other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $alternate_phone = sanitize($_POST['alternate_phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $village = sanitize($_POST['village'] ?? '');
    $parish = sanitize($_POST['parish'] ?? '');
    $sub_county = sanitize($_POST['sub_county'] ?? '');
    $district = sanitize($_POST['district'] ?? '');
    $customer_type = sanitize($_POST['customer_type'] ?? 'other');
    $notes = sanitize($_POST['notes'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');
    
    $errors = [];
    if (empty($name)) $errors[] = 'Customer name is required';
    if (empty($phone)) $errors[] = 'Phone number is required';
    
    // Check duplicate phone (excluding current)
    if ($phone && $phone !== $customer['phone']) {
        $check = $db->prepare("SELECT id FROM customers WHERE phone = ? AND id != ?");
        $check->bind_param("si", $phone, $customer_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Phone number already exists in the system';
        }
    }
    
    // Check duplicate email (excluding current)
    if ($email && $email !== $customer['email']) {
        $check = $db->prepare("SELECT id FROM customers WHERE email = ? AND id != ?");
        $check->bind_param("si", $email, $customer_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Email already exists in the system';
        }
    }
    
    if (empty($errors)) {
        $sql = "UPDATE customers SET 
                name = ?, phone = ?, alternate_phone = ?, email = ?, 
                location = ?, village = ?, parish = ?, sub_county = ?, district = ?,
                customer_type = ?, notes = ?, status = ?
                WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "ssssssssssssi",
            $name, $phone, $alternate_phone, $email,
            $location, $village, $parish, $sub_county, $district,
            $customer_type, $notes, $status,
            $customer_id
        );
        
        if ($stmt->execute()) {
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'updated_customer', 'customers', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $customer_id, json_encode(['name' => $name]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Customer <strong>$name</strong> updated successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/customers/view.php?id=' . $customer_id);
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
        <a href="<?php echo BASE_URL; ?>/customers/view.php?id=<?php echo $customer_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Customer</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($customer['customer_number']); ?></p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Customer Information</h2>
    
    <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" name="name" class="form-control" 
               value="<?php echo htmlspecialchars($customer['name']); ?>" required>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Phone *</label>
            <input type="tel" name="phone" class="form-control" 
                   value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Alternate Phone</label>
            <input type="tel" name="alternate_phone" class="form-control" 
                   value="<?php echo htmlspecialchars($customer['alternate_phone']); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" 
               value="<?php echo htmlspecialchars($customer['email']); ?>">
    </div>
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Location</h2>
    
    <div class="form-group">
        <label class="form-label">Location</label>
        <input type="text" name="location" class="form-control" 
               value="<?php echo htmlspecialchars($customer['location']); ?>">
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Village</label>
            <input type="text" name="village" class="form-control" 
                   value="<?php echo htmlspecialchars($customer['village']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Parish</label>
            <input type="text" name="parish" class="form-control" 
                   value="<?php echo htmlspecialchars($customer['parish']); ?>">
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Sub-county</label>
            <input type="text" name="sub_county" class="form-control" 
                   value="<?php echo htmlspecialchars($customer['sub_county']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">District</label>
            <input type="text" name="district" class="form-control" 
                   value="<?php echo htmlspecialchars($customer['district']); ?>">
        </div>
    </div>
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Additional Information</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Customer Type</label>
            <select name="customer_type" class="form-control">
                <?php foreach ($customer_types as $type): ?>
                <option value="<?php echo $type; ?>" <?php echo $customer['customer_type'] === $type ? 'selected' : ''; ?>>
                    <?php echo ucfirst(str_replace('_', ' ', $type)); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="active" <?php echo $customer['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $customer['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="3" class="form-control"><?php echo htmlspecialchars($customer['notes']); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Customer
        </button>
        <a href="<?php echo BASE_URL; ?>/customers/view.php?id=<?php echo $customer_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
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
renderPage('Edit Customer', 'Update customer details', $content);
?>