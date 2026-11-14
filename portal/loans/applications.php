<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('loans.view');

$db = Database::getInstance();

$status = sanitize($_GET['status'] ?? 'applied');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($status) {
    $where_conditions[] = "la.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM loan_applications la $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Get applications
$sql = "SELECT la.*, 
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number,
               lp.product_name
        FROM loan_applications la
        LEFT JOIN members m ON la.member_id = m.id
        LEFT JOIN loan_products lp ON la.loan_product_id = lp.id
        $where
        ORDER BY la.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$applications = $stmt->get_result();

// Count stats
$applied_count = getCount('loan_applications', "status = 'applied'");
$under_review_count = getCount('loan_applications', "status = 'under_review'");
$approved_count = getCount('loan_applications', "status = 'approved'");
$rejected_count = getCount('loan_applications', "status = 'rejected'");

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-clipboard-list"></i> Loan Applications</h1>
            <p class="text-gray-500 text-sm">Review and process loan applications</p>
        </div>
        <a href="<?php echo BASE_URL; ?>/loans/apply.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
            <i class="fa-solid fa-plus-circle"></i> New Application
        </a>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Applied</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo $applied_count; ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Under Review</p>
        <p class="text-2xl font-bold text-yellow-600"><?php echo $under_review_count; ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Approved</p>
        <p class="text-2xl font-bold text-green-600"><?php echo $approved_count; ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Rejected</p>
        <p class="text-2xl font-bold text-red-600"><?php echo $rejected_count; ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div>
            <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <option value="">All Status</option>
                <option value="applied" <?php echo $status === 'applied' ? 'selected' : ''; ?>>Applied</option>
                <option value="under_review" <?php echo $status === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                <option value="disbursed" <?php echo $status === 'disbursed' ? 'selected' : ''; ?>>Disbursed</option>
            </select>
        </div>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/loans/applications.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Applications List -->
<?php if ($applications->num_rows === 0): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-clipboard-list text-4xl block mb-2 text-gray-300"></i>
    No loan applications found.
</div>
<?php endif; ?>

<?php while ($app = $applications->fetch_assoc()): ?>
<div class="bg-white rounded-lg border border-gray-200 p-4 mb-4 hover:shadow-md transition">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex-1">
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="font-mono text-sm bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($app['application_ref']); ?></span>
                <?php echo getStatusBadge($app['status']); ?>
                <span class="text-sm text-gray-500"><?php echo htmlspecialchars($app['product_name']); ?></span>
            </div>
            <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($app['member_name']); ?></h3>
            <div class="flex flex-wrap gap-4 text-sm text-gray-600 mt-1">
                <span><i class="fa-solid fa-id-card"></i> #<?php echo htmlspecialchars($app['member_number']); ?></span>
                <span><i class="fa-solid fa-credit-card"></i> UGX <?php echo number_format($app['amount_requested']); ?></span>
                <span><i class="fa-regular fa-calendar"></i> <?php echo formatDate($app['created_at'], 'M j, Y'); ?></span>
                <span><i class="fa-solid fa-clock"></i> <?php echo $app['repayment_period_months']; ?> months</span>
            </div>
            <?php if ($app['purpose']): ?>
            <p class="text-sm text-gray-600 mt-2"><?php echo htmlspecialchars(truncateText($app['purpose'], 100)); ?></p>
            <?php endif; ?>
            <?php if ($app['rejected_reason']): ?>
            <div class="mt-2 text-sm text-red-600 bg-red-50 p-2 rounded">
                <strong>Rejection Reason:</strong> <?php echo htmlspecialchars($app['rejected_reason']); ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Actions -->
        <div class="flex gap-2 flex-shrink-0">
            <a href="<?php echo BASE_URL; ?>/loans/view_application.php?id=<?php echo $app['id']; ?>" class="text-blue-600 hover:text-blue-800 px-3 py-1 border border-blue-200 rounded-lg text-sm">
                <i class="fa-regular fa-eye"></i> View
            </a>
            <?php if ($app['status'] === 'applied' || $app['status'] === 'under_review'): ?>
            <a href="<?php echo BASE_URL; ?>/loans/approve.php?id=<?php echo $app['id']; ?>" class="bg-purple-600 hover:bg-purple-700 text-white px-3 py-1 rounded-lg text-sm">
                <i class="fa-solid fa-check-circle"></i> Review
            </a>
            <?php endif; ?>
            <?php if ($app['status'] === 'approved'): ?>
            <a href="<?php echo BASE_URL; ?>/loans/disbursement.php?id=<?php echo $app['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded-lg text-sm">
                <i class="fa-solid fa-hand-holding-dollar"></i> Disburse
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endwhile; ?>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="flex items-center justify-between mt-4">
    <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
    <div class="flex gap-1">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status); ?>" 
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
    </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Loan Applications', 'Review and process loan applications', $content);
?>