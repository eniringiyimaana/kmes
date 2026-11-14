<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('jobs.edit');

$db = Database::getInstance();
$job_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$job_id) {
    header('Location: ' . BASE_URL . '/jobs/index.php');
    exit;
}

// Get job data
$sql = "SELECT j.*, 
               j.customer_id,
               " . contactNameSql('c') . " as customer_name,
               st.id as service_type_id, st.service_name
        FROM jobs j
        LEFT JOIN contacts c ON j.customer_id = c.id
        LEFT JOIN service_types st ON j.service_type_id = st.id
        WHERE j.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $job_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();

if (!$job) {
    header('Location: ' . BASE_URL . '/jobs/index.php');
    exit;
}

// Get dropdown data
$customers = getContactOptions(['customer']);
if (!$customers || $customers->num_rows === 0) {
    $customers = getContactOptions();
}
$service_types = $db->query("SELECT id, service_name, category, default_price FROM service_types WHERE is_active = 1 ORDER BY category, service_name");
$teams = $db->query("SELECT id, team_name, team_type FROM teams WHERE status = 'active' ORDER BY team_name");
$members = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name FROM members WHERE status = 'active' ORDER BY first_name");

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
        $sql = "UPDATE jobs SET 
                customer_id = ?, service_type_id = ?, description = ?, location = ?,
                estimated_workers = ?, team_id = ?, team_leader_id = ?, 
                start_date = ?, end_date = ?, quotation_amount = ?, status = ?
                WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "iissiiissdsi",
            $customer_id, $service_type_id, $description, $location,
            $estimated_workers, $team_id, $team_leader_id,
            $start_date, $end_date, $quotation_amount, $status,
            $job_id
        );
        
        if ($stmt->execute()) {
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'updated_job', 'jobs', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            // bind_param takes variables by reference - never inline calls.
            $audit_user_id = $auth->getUserId();
            $audit_values = json_encode(['status' => $status]);
            $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $audit_stmt->bind_param("iiss", $audit_user_id, $job_id, $audit_values, $audit_ip);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Job updated successfully!";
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

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Job</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($job['job_number']); ?></p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <?php echo CSRF::getTokenField(); ?>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Customer *</label>
            <select name="customer_id" class="form-control" required>
                <option value="">Select Customer</option>
                <?php while ($c = $customers->fetch_assoc()): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo (int)$job['customer_id'] === (int)$c['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars(contactDisplayName($c) . ($c['phone'] ? ' (' . $c['phone'] . ')' : '')); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Service Type *</label>
            <select name="service_type_id" class="form-control" required>
                <option value="">Select Service</option>
                <?php while ($st = $service_types->fetch_assoc()): ?>
                <option value="<?php echo $st['id']; ?>" <?php echo (int)$job['service_type_id'] === $st['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($st['service_name'] . ' (' . $st['category'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description *</label>
        <textarea name="description" rows="3" class="form-control" required><?php echo htmlspecialchars($job['description']); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="form-label">Location *</label>
        <input type="text" name="location" class="form-control" 
               value="<?php echo htmlspecialchars($job['location']); ?>" required>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Start Date *</label>
            <input type="date" name="start_date" class="form-control" 
                   value="<?php echo htmlspecialchars($job['start_date']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">End Date</label>
            <input type="date" name="end_date" class="form-control" 
                   value="<?php echo htmlspecialchars($job['end_date'] ?? ''); ?>">
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Estimated Workers</label>
            <input type="number" name="estimated_workers" class="form-control" min="1"
                   value="<?php echo htmlspecialchars($job['estimated_workers'] ?? 1); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Quotation Amount (UGX)</label>
            <input type="number" name="quotation_amount" class="form-control" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($job['quotation_amount'] ?? 0); ?>">
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Assign Team</label>
            <select name="team_id" class="form-control">
                <option value="0">Unassigned</option>
                <?php while ($t = $teams->fetch_assoc()): ?>
                <option value="<?php echo $t['id']; ?>" <?php echo (int)$job['team_id'] === $t['id'] ? 'selected' : ''; ?>>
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
                <option value="<?php echo $m['id']; ?>" <?php echo (int)$job['team_leader_id'] === $m['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($m['name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
            <option value="requested" <?php echo $job['status'] === 'requested' ? 'selected' : ''; ?>>Requested</option>
            <option value="quoted" <?php echo $job['status'] === 'quoted' ? 'selected' : ''; ?>>Quoted</option>
            <option value="approved" <?php echo $job['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
            <option value="assigned" <?php echo $job['status'] === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
            <option value="in_progress" <?php echo $job['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
            <option value="completed" <?php echo $job['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="cancelled" <?php echo $job['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
        </select>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Job
        </button>
        <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php
$content = ob_get_clean();
renderPage('Edit Job', 'Update job details', $content);
?>