<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

$auth = new Auth();
$auth->requireLogin();

// Get the current user for sidebar/header
$user = $auth->getCurrentUser();

$db = Database::getInstance();
$error = '';
$success = '';

function generateCustomerNumber() {
    $year = date('Y');
    $db = Database::getInstance();
    $sql = "SELECT COUNT(*) as count FROM customers WHERE customer_number LIKE '$year%'";
    $result = $db->query($sql);
    $row = $result->fetch_assoc();
    $number = ($row['count'] ?? 0) + 1;
    return 'CUS-' . $year . '-' . str_pad($number, 5, '0', STR_PAD_LEFT);
}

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
    
    if (empty($errors)) {
        $customer_number = generateCustomerNumber();
        
        $sql = "INSERT INTO customers (
            customer_number, name, phone, alternate_phone, email, location,
            village, parish, sub_county, district, customer_type, notes, status, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "sssssssssssssi",
            $customer_number, $name, $phone, $alternate_phone, $email, $location,
            $village, $parish, $sub_county, $district, $customer_type, $notes, $status,
            $auth->getUserId()
        );
        
        if ($stmt->execute()) {
            $customer_id = $db->lastInsertId();
            
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_customer', 'customers', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $customer_id, json_encode(['name' => $name]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Customer <strong>$name</strong> created successfully!";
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Customer - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .sidebar { background: #0d2b3e; min-height: 100vh; width: 260px; position: fixed; top: 0; left: 0; overflow-y: auto; z-index: 50; }
        .main-content { margin-left: 260px; padding: 20px; min-height: 100vh; background: #f1f5f9; }
        .sidebar-link { display: flex; align-items: center; padding: 10px 20px; color: #94a3b8; text-decoration: none; border-radius: 8px; margin: 2px 8px; }
        .sidebar-link:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .sidebar-link.active { background: rgba(59, 130, 246, 0.2); color: #60a5fa; }
        .sidebar-link i { width: 24px; margin-right: 12px; text-align: center; }
        .sidebar-section { padding: 8px 16px; color: #64748b; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 12px; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .sidebar.open { transform: translateX(0); } .main-content { margin-left: 0; } .mobile-toggle { display: block !important; } }
        .mobile-toggle { display: none; }
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
        .form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; }
        .form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="container mx-auto px-4 max-w-2xl">
        <div class="flex items-center gap-4 mb-6">
            <a href="<?php echo BASE_URL; ?>/customers/index.php" class="text-gray-600 hover:text-gray-800">
                <i class="fa-solid fa-arrow-left text-xl"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-user-plus"></i> Add Customer</h1>
                <p class="text-gray-500 text-sm">Register a new customer</p>
            </div>
        </div>
        
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
            <?php echo CSRF::getTokenField(); ?>
            
            <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Customer Information</h2>
            
            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input type="text" name="name" class="form-control" 
                       value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Phone *</label>
                    <input type="tel" name="phone" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Alternate Phone</label>
                    <input type="tel" name="alternate_phone" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['alternate_phone'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" 
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            
            <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Location</h2>
            
            <div class="form-group">
                <label class="form-label">Location</label>
                <input type="text" name="location" class="form-control" 
                       value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Village</label>
                    <input type="text" name="village" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['village'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Parish</label>
                    <input type="text" name="parish" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['parish'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Sub-county</label>
                    <input type="text" name="sub_county" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['sub_county'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">District</label>
                    <input type="text" name="district" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['district'] ?? ''); ?>">
                </div>
            </div>
            
            <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Additional Information</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Customer Type</label>
                    <select name="customer_type" class="form-control">
                        <option value="farmer" <?php echo ($_POST['customer_type'] ?? '') === 'farmer' ? 'selected' : ''; ?>>Farmer</option>
                        <option value="household" <?php echo ($_POST['customer_type'] ?? '') === 'household' ? 'selected' : ''; ?>>Household</option>
                        <option value="business" <?php echo ($_POST['customer_type'] ?? '') === 'business' ? 'selected' : ''; ?>>Business</option>
                        <option value="contractor" <?php echo ($_POST['customer_type'] ?? '') === 'contractor' ? 'selected' : ''; ?>>Contractor</option>
                        <option value="community" <?php echo ($_POST['customer_type'] ?? '') === 'community' ? 'selected' : ''; ?>>Community Organization</option>
                        <option value="other" <?php echo ($_POST['customer_type'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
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
                <label class="form-label">Notes</label>
                <textarea name="notes" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
            </div>
            
            <div class="flex gap-3 mt-6 pt-4 border-t">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                    <i class="fa-solid fa-save"></i> Save Customer
                </button>
                <a href="<?php echo BASE_URL; ?>/customers/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                    Cancel
                </a>
            </div>
        </form>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</div>

<script>
document.getElementById('mobileToggle')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('open');
});
</script>

</body>
</html>