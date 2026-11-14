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
$job = $db->query("SELECT * FROM jobs WHERE id = $job_id")->fetch_assoc();
if (!$job || !in_array($job['status'], ['approved', 'assigned', 'in_progress'])) {
    $_SESSION['flash_message'] = "This job cannot be assigned.";
    $_SESSION['flash_type'] = 'warning';
    header('Location: ' . BASE_URL . '/jobs/view.php?id=' . $job_id);
    exit;
}

// Get available members (not already assigned)
$available_members = $db->query("
    SELECT m.id, m.member_number, CONCAT(m.first_name, ' ', m.last_name) as name
    FROM members m
    WHERE m.status = 'active'
    AND m.id NOT IN (SELECT member_id FROM job_members WHERE job_id = $job_id)
    ORDER BY m.first_name
");

// Get already assigned members
$assigned_members = $db->query("
    SELECT jm.*, CONCAT(m.first_name, ' ', m.last_name) as name, m.member_number
    FROM job_members jm
    LEFT JOIN members m ON jm.member_id = m.id
    WHERE jm.job_id = $job_id
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    $member_id = (int)($_POST['member_id'] ?? 0);
    $role = sanitize($_POST['role'] ?? 'worker');
    $payment_amount = (float)($_POST['payment_amount'] ?? 0);
    $assignment_id = (int)($_POST['assignment_id'] ?? 0);
    
    if ($action === 'add' && $member_id) {
        $stmt = $db->prepare("INSERT INTO job_members (job_id, member_id, role, payment_amount) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iisd", $job_id, $member_id, $role, $payment_amount);
        $stmt->execute();
        
        // Update job status
        $db->query("UPDATE jobs SET status = 'assigned' WHERE id = $job_id");
        
        $success = "Member assigned successfully!";
    } elseif ($action === 'remove' && $assignment_id) {
        $stmt = $db->prepare("DELETE FROM job_members WHERE id = ? AND job_id = ?");
        $stmt->bind_param("ii", $assignment_id, $job_id);
        $stmt->execute();
        
        $success = "Member removed from job.";
    } elseif ($action === 'update_payment' && $assignment_id) {
        $stmt = $db->prepare("UPDATE job_members SET payment_amount = ?, payment_status = ? WHERE id = ? AND job_id = ?");
        $stmt->bind_param("dsii", $payment_amount, $_POST['payment_status'] ?? 'pending', $assignment_id, $job_id);
        $stmt->execute();
        
        $success = "Payment updated successfully!";
    }
    
    if (isset($success)) {
        $_SESSION['flash_message'] = $success;
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . BASE_URL . '/jobs/assign.php?id=' . $job_id);
        exit;
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Job
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-user-plus"></i> Assign Team</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($job['job_number']); ?></p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Add Member -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-user-plus"></i> Add Member</h2>
        
        <?php if ($available_members->num_rows === 0): ?>
        <p class="text-gray-500">No available members to add.</p>
        <?php else: ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label class="form-label">Select Member</label>
                <select name="member_id" class="form-control" required>
                    <option value="">Select Member</option>
                    <?php while ($m = $available_members->fetch_assoc()): ?>
                    <option value="<?php echo $m['id']; ?>">
                        <?php echo htmlspecialchars($m['name'] . ' (#' . $m['member_number'] . ')'); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control">
                        <option value="worker">Worker</option>
                        <option value="supervisor">Supervisor</option>
                        <option value="team_leader">Team Leader</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Payment (UGX)</label>
                    <input type="number" name="payment_amount" class="form-control" step="0.01" min="0" value="0">
                </div>
            </div>
            
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-user-plus"></i> Add Member
            </button>
        </form>
        <?php endif; ?>
    </div>
    
    <!-- Current Members -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-users"></i> Assigned Members (<?php echo $assigned_members->num_rows; ?>)</h2>
        
        <?php if ($assigned_members->num_rows === 0): ?>
        <p class="text-gray-500">No members assigned yet.</p>
        <?php else: ?>
        <?php while ($member = $assigned_members->fetch_assoc()): ?>
        <div class="border-b border-gray-100 py-3">
            <div class="flex items-start justify-between">
                <div>
                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($member['name']); ?></p>
                    <p class="text-sm text-gray-500">#<?php echo htmlspecialchars($member['member_number']); ?> • <?php echo htmlspecialchars($member['role']); ?></p>
                    <p class="text-sm text-gray-600">Payment: UGX <?php echo number_format($member['payment_amount']); ?></p>
                </div>
                <div class="flex gap-2">
                    <button onclick="editPayment(<?php echo $member['id']; ?>, <?php echo $member['payment_amount']; ?>, '<?php echo $member['payment_status']; ?>')" 
                            class="text-blue-600 hover:text-blue-800 text-sm">
                        <i class="fa-solid fa-pencil"></i>
                    </button>
                    <form method="POST" onsubmit="return confirm('Remove this member?')">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="assignment_id" value="<?php echo $member['id']; ?>">
                        <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function editPayment(id, amount, status) {
    const newAmount = prompt('Enter payment amount:', amount);
    if (newAmount !== null) {
        const newStatus = prompt('Enter payment status (pending, paid, partially_paid):', status);
        if (newStatus !== null) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="update_payment">
                <input type="hidden" name="assignment_id" value="${id}">
                <input type="hidden" name="payment_amount" value="${newAmount}">
                <input type="hidden" name="payment_status" value="${newStatus}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
}
</script>

<?php
$content = ob_get_clean();
renderPage('Assign Team', 'Assign team members to job', $content);
?>