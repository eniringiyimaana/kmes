<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('customers.view');

$db = Database::getInstance();
$customer_id = (int)($_GET['id'] ?? 0);

if (!$customer_id) {
    header('Location: ' . BASE_URL . '/customers/index.php');
    exit;
}

// Get customer details
$sql = "SELECT c.*, 
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name
        FROM customers c
        LEFT JOIN users u ON c.created_by = u.id
        WHERE c.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

if (!$customer) {
    header('Location: ' . BASE_URL . '/customers/index.php');
    exit;
}

// Get customer job history
$jobs_sql = "SELECT j.*, st.service_name
             FROM jobs j
             LEFT JOIN service_types st ON j.service_type_id = st.id
             WHERE j.customer_id = ?
             ORDER BY j.created_at DESC
             LIMIT 10";
$jobs_stmt = $db->prepare($jobs_sql);
$jobs_stmt->bind_param("i", $customer_id);
$jobs_stmt->execute();
$jobs = $jobs_stmt->get_result();

// Stats
$total_jobs = getCount('jobs', "customer_id = $customer_id");
$completed_jobs = getCount('jobs', "customer_id = $customer_id AND status = 'completed'");
$total_revenue = getSum('jobs', 'revenue_amount', "customer_id = $customer_id");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_edit = $auth->hasPermission('customers.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('customers.delete') || $auth->hasPermission('members.delete');

$tab = $_GET['tab'] ?? 'details';

ob_start(); ?>

<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/customers/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Customers
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Customer Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($customer['customer_number']); ?></span>
                <?php echo getStatusBadge($customer['status']); ?>
                <?php if ($customer['customer_type']): ?>
                <span class="text-sm bg-blue-100 text-blue-600 px-2 py-1 rounded">
                    <?php echo ucfirst(str_replace('_', ' ', $customer['customer_type'])); ?>
                </span>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($customer['name']); ?></h1>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <span><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($customer['phone']); ?></span>
                <?php if ($customer['alternate_phone']): ?>
                <span><i class="fa-solid fa-phone"></i> Alt: <?php echo htmlspecialchars($customer['alternate_phone']); ?></span>
                <?php endif; ?>
                <?php if ($customer['email']): ?>
                <span><i class="fa-regular fa-envelope"></i> <?php echo htmlspecialchars($customer['email']); ?></span>
                <?php endif; ?>
            </div>
            <div class="flex flex-wrap gap-4 mt-1 text-sm text-gray-500">
                <?php if ($customer['location']): ?>
                <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($customer['location']); ?></span>
                <?php endif; ?>
                <?php if ($customer['village']): ?>
                <span>Village: <?php echo htmlspecialchars($customer['village']); ?></span>
                <?php endif; ?>
                <?php if ($customer['district']): ?>
                <span>District: <?php echo htmlspecialchars($customer['district']); ?></span>
                <?php endif; ?>
                <span><i class="fa-regular fa-calendar"></i> Created: <?php echo formatDate($customer['created_at'], 'M j, Y g:i A'); ?></span>
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/customers/edit.php?id=<?php echo $customer_id; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <a href="<?php echo BASE_URL; ?>/jobs/add.php?customer_id=<?php echo $customer_id; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-briefcase"></i> New Job
            </a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <button onclick="confirmDelete(<?php echo $customer_id; ?>)" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-trash-can"></i> Delete
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Jobs</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_jobs); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Completed Jobs</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($completed_jobs); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Revenue</p>
        <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($total_revenue); ?></p>
    </div>
</div>

<!-- Tabs -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="border-b border-gray-200 flex overflow-x-auto">
        <a href="?id=<?php echo $customer_id; ?>&tab=details" class="tab-btn <?php echo $tab === 'details' ? 'active' : ''; ?>">
            <i class="fa-solid fa-info-circle"></i> Details
        </a>
        <a href="?id=<?php echo $customer_id; ?>&tab=jobs" class="tab-btn <?php echo $tab === 'jobs' ? 'active' : ''; ?>">
            <i class="fa-solid fa-briefcase"></i> Jobs (<?php echo $total_jobs; ?>)
        </a>
    </div>
    
    <div class="p-6">
        <!-- Details Tab -->
        <?php if ($tab === 'details'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Personal Information</h3>
                <div class="info-row"><span class="info-label">Customer Number</span><span class="info-value font-mono"><?php echo htmlspecialchars($customer['customer_number']); ?></span></div>
                <div class="info-row"><span class="info-label">Name</span><span class="info-value"><?php echo htmlspecialchars($customer['name']); ?></span></div>
                <div class="info-row"><span class="info-label">Phone</span><span class="info-value"><?php echo htmlspecialchars($customer['phone']); ?></span></div>
                <?php if ($customer['alternate_phone']): ?>
                <div class="info-row"><span class="info-label">Alternate Phone</span><span class="info-value"><?php echo htmlspecialchars($customer['alternate_phone']); ?></span></div>
                <?php endif; ?>
                <?php if ($customer['email']): ?>
                <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?php echo htmlspecialchars($customer['email']); ?></span></div>
                <?php endif; ?>
                <div class="info-row"><span class="info-label">Customer Type</span><span class="info-value"><?php echo ucfirst(str_replace('_', ' ', $customer['customer_type'] ?? 'Other')); ?></span></div>
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($customer['status']); ?></span></div>
                <?php if ($customer['created_by_name']): ?>
                <div class="info-row"><span class="info-label">Created By</span><span class="info-value"><?php echo htmlspecialchars($customer['created_by_name']); ?></span></div>
                <?php endif; ?>
            </div>
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Location</h3>
                <?php if ($customer['location']): ?>
                <div class="info-row"><span class="info-label">Location</span><span class="info-value"><?php echo htmlspecialchars($customer['location']); ?></span></div>
                <?php endif; ?>
                <?php if ($customer['village']): ?>
                <div class="info-row"><span class="info-label">Village</span><span class="info-value"><?php echo htmlspecialchars($customer['village']); ?></span></div>
                <?php endif; ?>
                <?php if ($customer['parish']): ?>
                <div class="info-row"><span class="info-label">Parish</span><span class="info-value"><?php echo htmlspecialchars($customer['parish']); ?></span></div>
                <?php endif; ?>
                <?php if ($customer['sub_county']): ?>
                <div class="info-row"><span class="info-label">Sub-county</span><span class="info-value"><?php echo htmlspecialchars($customer['sub_county']); ?></span></div>
                <?php endif; ?>
                <?php if ($customer['district']): ?>
                <div class="info-row"><span class="info-label">District</span><span class="info-value"><?php echo htmlspecialchars($customer['district']); ?></span></div>
                <?php endif; ?>
                
                <?php if ($customer['notes']): ?>
                <div class="mt-4">
                    <h3 class="font-semibold text-gray-700 mb-2">Notes</h3>
                    <div class="bg-gray-50 rounded-lg p-3">
                        <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($customer['notes'])); ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Jobs Tab -->
        <?php if ($tab === 'jobs'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Job History</h3>
                <?php if ($can_edit): ?>
                <a href="<?php echo BASE_URL; ?>/jobs/add.php?customer_id=<?php echo $customer_id; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-plus-circle"></i> New Job
                </a>
                <?php endif; ?>
            </div>
            
            <?php if ($jobs->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-4">No jobs recorded for this customer.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Job Number</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Service</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Date</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Revenue</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($job = $jobs->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2 font-mono text-sm">
                                <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job['id']; ?>" class="text-blue-600 hover:underline">
                                    <?php echo htmlspecialchars($job['job_number']); ?>
                                </a>
                            </td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($job['service_name'] ?? '-'); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($job['start_date']); ?></td>
                            <td class="px-4 py-2 text-sm text-right">UGX <?php echo number_format($job['revenue_amount'] ?? 0); ?></td>
                            <td class="px-4 py-2"><?php echo getStatusBadge($job['status']); ?></td>
                            <td class="px-4 py-2">
                                <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                    <i class="fa-regular fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this customer? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/customers/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="customer_id" id="deleteCustomerId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id) {
    document.getElementById('deleteCustomerId').value = id;
    document.getElementById('deleteModal').classList.add('active');
}

function closeDelete() {
    document.getElementById('deleteModal').classList.remove('active');
}

document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});
</script>

<style>
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
.tab-btn { padding: 10px 20px; border-bottom: 3px solid transparent; color: #6b7280; font-weight: 500; transition: all 0.2s; }
.tab-btn:hover { color: #374151; background: #f9fafb; }
.tab-btn.active { border-bottom-color: #3b82f6; color: #1e40af; background: #eff6ff; border-radius: 8px 8px 0 0; }
.stat-card { background: white; border-radius: 12px; padding: 16px; border: 1px solid #e2e8f0; transition: all 0.2s; }
.stat-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
.modal { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none; align-items: center; justify-content: center; }
.modal.active { display: flex; }
.modal-content { background: white; border-radius: 12px; padding: 24px; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Customer Details', 'View customer details and history', $content);
?>