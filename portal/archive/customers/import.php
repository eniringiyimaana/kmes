<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('customers.create');

$db = Database::getInstance();
$error = '';
$success = '';
$imported_count = 0;
$skipped_count = 0;
$errors = [];

// ============================================================
// DOWNLOAD TEMPLATE
// ============================================================
if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="customers_template.csv"');
    
    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF");
    
    fputcsv($output, ['name', 'phone', 'email', 'location', 'village', 'parish', 'sub_county', 'district', 'customer_type', 'notes']);
    fputcsv($output, ['John Doe', '0777123456', 'john@example.com', 'Kampala', 'Kitebika', 'Luwuuna', 'Kisaala', 'Kyankwanzi', 'farmer', '']);
    fputcsv($output, ['Jane Smith', '0777654321', 'jane@example.com', 'Wakiso', 'Namugongo', 'Kira', 'Kira', 'Wakiso', 'business', '']);
    
    fclose($output);
    exit;
}

// ============================================================
// PROCESS IMPORT
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please upload a valid CSV file.';
    } else {
        $file = $_FILES['csv_file'];
        $status = sanitize($_POST['status'] ?? 'active');
        
        // Validate file type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $allowed_types = ['text/csv', 'text/plain', 'application/vnd.ms-excel'];
        if (!in_array($mime_type, $allowed_types)) {
            $error = 'Invalid file type. Please upload a CSV file.';
        } elseif ($file['size'] > 10485760) { // 10MB
            $error = 'File is too large. Maximum size is 10MB.';
        } else {
            // Parse CSV
            $handle = fopen($file['tmp_name'], 'r');
            if ($handle === false) {
                $error = 'Could not read the file.';
            } else {
                // Skip BOM if present
                $bom = fread($handle, 3);
                if ($bom !== "\xEF\xBB\xBF") {
                    rewind($handle);
                }
                
                // Read headers
                $headers = fgetcsv($handle);
                if ($headers === false) {
                    $error = 'Could not read CSV headers.';
                } else {
                    // Clean headers
                    $headers = array_map('trim', $headers);
                    $headers = array_map('strtolower', $headers);
                    
                    // Required columns
                    $required = ['name', 'phone'];
                    $missing = array_diff($required, $headers);
                    if (!empty($missing)) {
                        $error = 'Missing required columns: ' . implode(', ', $missing);
                    } else {
                        // Map column positions
                        $column_map = [];
                        foreach ($headers as $index => $col) {
                            $column_map[$col] = $index;
                        }
                        
                        // Customer types
                        $valid_types = ['farmer', 'household', 'business', 'contractor', 'community', 'other'];
                        
                        $db->beginTransaction();
                        
                        try {
                            $row_number = 1;
                            while (($data = fgetcsv($handle)) !== false) {
                                $row_number++;
                                
                                // Skip empty rows
                                if (empty(array_filter($data))) continue;
                                
                                // Extract data
                                $name = trim($data[$column_map['name']] ?? '');
                                $phone = trim($data[$column_map['phone'] ?? ''] ?? '');
                                $email = trim($data[$column_map['email'] ?? ''] ?? '');
                                $location = trim($data[$column_map['location'] ?? ''] ?? '');
                                $village = trim($data[$column_map['village'] ?? ''] ?? '');
                                $parish = trim($data[$column_map['parish'] ?? ''] ?? '');
                                $sub_county = trim($data[$column_map['sub_county'] ?? ''] ?? '');
                                $district = trim($data[$column_map['district'] ?? ''] ?? '');
                                $customer_type = trim($data[$column_map['customer_type'] ?? ''] ?? 'other');
                                $notes = trim($data[$column_map['notes'] ?? ''] ?? '');
                                
                                // Validate
                                $row_errors = [];
                                if (empty($name)) $row_errors[] = 'Name is required';
                                if (empty($phone)) $row_errors[] = 'Phone is required';
                                if (!in_array($customer_type, $valid_types)) {
                                    $customer_type = 'other';
                                }
                                
                                if (!empty($row_errors)) {
                                    $skipped_count++;
                                    $errors[] = "Row $row_number: " . implode(', ', $row_errors);
                                    continue;
                                }
                                
                                // Check for duplicate phone
                                $check = $db->prepare("SELECT id FROM customers WHERE phone = ?");
                                $check->bind_param("s", $phone);
                                $check->execute();
                                if ($check->get_result()->num_rows > 0) {
                                    $skipped_count++;
                                    $errors[] = "Row $row_number: Phone '$phone' already exists";
                                    continue;
                                }
                                
                                // Generate customer number
                                $year = date('Y');
                                $count_result = $db->query("SELECT COUNT(*) as count FROM customers WHERE customer_number LIKE 'CUS-$year%'");
                                $count = $count_result->fetch_assoc()['count'] + 1;
                                $customer_number = 'CUS-' . $year . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
                                
                                // Insert customer
                                $sql = "INSERT INTO customers (
                                    customer_number, name, phone, email, location,
                                    village, parish, sub_county, district,
                                    customer_type, notes, status, created_by
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                                
                                $stmt = $db->prepare($sql);
                                $stmt->bind_param(
                                    "ssssssssssssi",
                                    $customer_number,
                                    $name,
                                    $phone,
                                    $email,
                                    $location,
                                    $village,
                                    $parish,
                                    $sub_county,
                                    $district,
                                    $customer_type,
                                    $notes,
                                    $status,
                                    $auth->getUserId()
                                );
                                $stmt->execute();
                                $imported_count++;
                            }
                            
                            $db->commit();
                            
                            $_SESSION['flash_message'] = "Successfully imported <strong>$imported_count</strong> customers." . ($skipped_count > 0 ? " Skipped <strong>$skipped_count</strong> records." : "");
                            $_SESSION['flash_type'] = $imported_count > 0 ? 'success' : 'warning';
                            
                            if (!empty($errors)) {
                                $_SESSION['import_errors'] = $errors;
                            }
                            
                            header('Location: ' . BASE_URL . '/customers/index.php');
                            exit;
                            
                        } catch (Exception $e) {
                            $db->rollback();
                            $error = 'Database error: ' . $e->getMessage();
                        }
                    }
                }
                fclose($handle);
            }
        }
    }
}

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/customers/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-file-import"></i> Import Customers</h1>
            <p class="text-gray-500 text-sm">Import customers from a CSV file</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
        <p class="text-sm text-blue-800">
            <i class="fa-solid fa-info-circle mr-2"></i>
            <strong>Instructions:</strong>
        </p>
        <ul class="text-sm text-blue-700 mt-2 list-disc list-inside space-y-1">
            <li>Download the <a href="<?php echo BASE_URL; ?>/customers/import.php?template=1" class="text-blue-600 hover:underline font-medium">CSV template</a> to see the required format</li>
            <li>Required columns: <strong>name</strong>, <strong>phone</strong></li>
            <li>Optional columns: email, location, village, parish, sub_county, district, customer_type, notes</li>
            <li>Customer types: farmer, household, business, contractor, community, other</li>
            <li>Maximum file size: 10MB</li>
        </ul>
    </div>
    
    <form enctype="multipart/form-data" method="POST">
        <?php echo CSRF::getTokenField(); ?>
        
        <div class="form-group">
            <label class="form-label">CSV File *</label>
            <input type="file" name="csv_file" accept=".csv" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label class="form-label">Default Status</label>
            <select name="status" class="form-control">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
        
        <div class="flex gap-3 mt-6 pt-4 border-t">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-upload"></i> Import Customers
            </button>
            <a href="<?php echo BASE_URL; ?>/customers/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </a>
        </div>
    </form>
</div>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
</style>

<?php
$content = ob_get_clean();
renderPage('Import Customers', 'Import customers from a CSV file', $content);
?>