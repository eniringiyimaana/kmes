<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

$auth = new Auth();
$auth->requirePermission('jobs.create');

$db = Database::getInstance();
$error = '';
$success = '';

// Customers come from the unified contacts registry (contact_type = 'customer').
// Falls back to every active contact so a job can still be raised while the
// customer list is still being populated in Contacts.
$customers = getContactOptions(['customer']);
if (!$customers || $customers->num_rows === 0) {
    $customers = getContactOptions();
}

// Get service types (schema: service_name, description, base_price, is_active)
$service_types_sql = "SELECT id, service_name, description, base_price FROM service_types WHERE is_active = 1 ORDER BY service_name";
$service_types = $db->query($service_types_sql);

// Get teams
$teams_sql = "SELECT id, team_name, team_type FROM teams WHERE status = 'active' ORDER BY team_name";
$teams = $db->query($teams_sql);

// Get members for team leader
$members_sql = "SELECT id, CONCAT(first_name, ' ', last_name) as name FROM members WHERE status = 'active' ORDER BY first_name";
$members = $db->query($members_sql);

/**
 * Next job number, e.g. JOB-2026-00002.
 *
 * Derived from the highest sequence already issued - not from a COUNT() -
 * because job_number is a UNIQUE key. The old COUNT() also filtered on
 * `job_number LIKE '2026%'`, which never matched the generated 'JOB-2026-...'
 * values, so it proposed JOB-2026-00001 every single time and the second job
 * could never be saved.
 */
function generateJobNumber() {
    $year = date('Y');
    $stem = 'JOB-' . $year . '-';
    $db = Database::getInstance();

    $stmt = $db->prepare("SELECT job_number FROM jobs WHERE job_number LIKE ?");
    $like = $stem . '%';
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $rows = $stmt->get_result();

    $max = 0;
    while ($row = $rows->fetch_assoc()) {
        $suffix = substr($row['job_number'], strlen($stem));
        if ($suffix !== '' && ctype_digit($suffix)) {
            $max = max($max, (int)$suffix);
        }
    }

    // Walk forward until a free number is found.
    $number = '';
    do {
        $max++;
        $number = $stem . str_pad($max, 5, '0', STR_PAD_LEFT);
        $check = $db->prepare("SELECT id FROM jobs WHERE job_number = ?");
        $check->bind_param("s", $number);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
    } while ($exists && $max < 99999);

    return $number;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $service_type_id = (int)($_POST['service_type_id'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $estimated_workers = (int)($_POST['estimated_workers'] ?? 1);
    $team_id = (int)($_POST['team_id'] ?? 0);
    $team_leader_id = (int)($_POST['team_leader_id'] ?? 0);
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $quotation_amount = (float)($_POST['quotation_amount'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'requested');

    // Optional FK/date columns must be NULL, not 0/'' - the FKs point at
    // teams/members, and MySQL STRICT mode rejects '' for DATE columns.
    $team_id        = $team_id ?: null;
    $team_leader_id = $team_leader_id ?: null;
    $end_date       = ($end_date !== '') ? $end_date : null;

    $errors = [];
    if (!$customer_id) $errors[] = 'Please select a customer';
    if (!$service_type_id) $errors[] = 'Please select a service type';
    if (empty($description)) $errors[] = 'Please provide a job description';
    if (empty($location)) $errors[] = 'Please provide a job location';
    if (empty($start_date)) $errors[] = 'Please select a start date';
    
    if (empty($errors)) {
        $job_number = generateJobNumber();
        
        $sql = "INSERT INTO jobs (
            job_number, customer_id, service_type_id, description, location,
            estimated_workers, team_id, team_leader_id, start_date, end_date,
            quotation_amount, status, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        // bind_param takes variables by reference - never inline calls.
        $created_by = $auth->getUserId();
        $stmt->bind_param(
            "siissiiissdsi",
            $job_number, $customer_id, $service_type_id, $description, $location,
            $estimated_workers, $team_id, $team_leader_id, $start_date, $end_date,
            $quotation_amount, $status, $created_by
        );
        
        if ($stmt->execute()) {
            $job_id = $db->lastInsertId();
            
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_job', 'jobs', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            // bind_param takes variables by reference - never inline calls.
            $audit_user_id = $auth->getUserId();
            $audit_values = json_encode(['job_number' => $job_number]);
            $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $audit_stmt->bind_param("iiss", $audit_user_id, $job_id, $audit_values, $audit_ip);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Job <strong>$job_number</strong> created successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/jobs/view.php?id=' . $job_id);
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
    <title>Create Job - <?php echo APP_NAME; ?></title>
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
        .form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
        .form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
        .service-info { background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 12px; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="container mx-auto px-4 max-w-3xl">
        <!-- Page Header -->
        <div class="flex items-center gap-4 mb-6">
            <a href="<?php echo BASE_URL; ?>/jobs/index.php" class="text-gray-600 hover:text-gray-800">
                <i class="fa-solid fa-arrow-left text-xl"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-plus-circle"></i> Create New Job</h1>
                <p class="text-gray-500 text-sm">Create a new job request for KYEDI work</p>
            </div>
        </div>
        
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4">
            <?php echo $_SESSION['flash_message']; unset($_SESSION['flash_message']); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
            <?php echo CSRF::getTokenField(); ?>
            
            <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Job Details</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Customer *</label>
                    <select name="customer_id" class="form-control" required>
                        <option value="">Select Customer</option>
                        <?php while ($c = $customers->fetch_assoc()): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo ((int)($_POST['customer_id'] ?? 0)) === (int)$c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(contactDisplayName($c) . ($c['phone'] ? ' (' . $c['phone'] . ')' : '')); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Service Type *</label>
                    <select name="service_type_id" class="form-control" required onchange="updateServiceInfo(this.value)">
                        <option value="">Select Service</option>
                        <?php while ($st = $service_types->fetch_assoc()): ?>
                        <option value="<?php echo $st['id']; ?>" 
                                data-price="<?php echo $st['base_price']; ?>"
                                <?php echo ((int)($_POST['service_type_id'] ?? 0)) === $st['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($st['service_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            
            <div id="serviceInfo" class="service-info hidden mb-4">
                <div class="flex justify-between">
                    <span>Default Price: <strong id="servicePrice">UGX 0</strong></span>
                    <span>Unit: <strong id="serviceUnit">day</strong></span>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Description *</label>
                <textarea name="description" rows="3" class="form-control" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label class="form-label">Location *</label>
                <input type="text" name="location" class="form-control" 
                       value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" required>
            </div>
            
            <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Work Details</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Start Date *</label>
                    <input type="date" name="start_date" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['start_date'] ?? date('Y-m-d')); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Estimated Workers</label>
                    <input type="number" name="estimated_workers" class="form-control" min="1"
                           value="<?php echo htmlspecialchars($_POST['estimated_workers'] ?? 1); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Quotation Amount (UGX)</label>
                    <input type="number" name="quotation_amount" class="form-control" step="0.01" min="0"
                           value="<?php echo htmlspecialchars($_POST['quotation_amount'] ?? 0); ?>">
                </div>
            </div>
            
            <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Team Assignment (Optional)</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Assign Team</label>
                    <select name="team_id" class="form-control">
                        <option value="0">Unassigned</option>
                        <?php while ($t = $teams->fetch_assoc()): ?>
                        <option value="<?php echo $t['id']; ?>" <?php echo ((int)($_POST['team_id'] ?? 0)) === $t['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($t['team_name'] . ' (' . $t['team_type'] . ')'); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Team Leader</label>
                    <select name="team_leader_id" class="form-control">
                        <option value="0">Select Team Leader</option>
                        <?php while ($m = $members->fetch_assoc()): ?>
                        <option value="<?php echo $m['id']; ?>" <?php echo ((int)($_POST['team_leader_id'] ?? 0)) === $m['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($m['name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            
            <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Status</h2>
            
            <div class="form-group">
                <select name="status" class="form-control">
                    <option value="requested" <?php echo ($_POST['status'] ?? '') === 'requested' ? 'selected' : ''; ?>>Requested</option>
                    <option value="quoted" <?php echo ($_POST['status'] ?? '') === 'quoted' ? 'selected' : ''; ?>>Quoted</option>
                    <option value="approved" <?php echo ($_POST['status'] ?? '') === 'approved' ? 'selected' : ''; ?>>Approved</option>
                </select>
            </div>
            
            <div class="flex gap-3 mt-6 pt-4 border-t">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium transition">
                    <i class="fa-solid fa-save"></i> Create Job
                </button>
                <a href="<?php echo BASE_URL; ?>/jobs/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</div>

<script>
function updateServiceInfo(serviceId) {
    const select = document.querySelector('select[name="service_type_id"]');
    const option = select.querySelector(`option[value="${serviceId}"]`);
    const infoDiv = document.getElementById('serviceInfo');
    
    if (option && serviceId) {
        const price = option.dataset.price || 0;
        const unit = option.dataset.unit || 'day';
        document.getElementById('servicePrice').textContent = 'UGX ' + Number(price).toLocaleString();
        document.getElementById('serviceUnit').textContent = unit;
        infoDiv.classList.remove('hidden');
    } else {
        infoDiv.classList.add('hidden');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const selectedService = document.querySelector('select[name="service_type_id"]').value;
    if (selectedService) {
        updateServiceInfo(selectedService);
    }
});

document.getElementById('mobileToggle')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('open');
});
</script>

</body>
</html>