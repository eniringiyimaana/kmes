<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('loans.view');

$db = Database::getInstance();
$app_id = (int)($_GET['id'] ?? 0);

if (!$app_id) {
    header('Location: ' . BASE_URL . '/loans/applications.php');
    exit;
}

// Get application details
$sql = "SELECT la.*, 
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number, m.phone, m.email, m.village, m.district,
               lp.product_name, lp.interest_rate, lp.repayment_period_months as product_period,
               CONCAT(u.first_name, ' ', u.last_name) as reviewed_by_name,
               CONCAT(a.first_name, ' ', a.last_name) as approved_by_name
        FROM loan_applications la
        LEFT JOIN members m ON la.member_id = m.id
        LEFT JOIN loan_products lp ON la.loan_product_id = lp.id
        LEFT JOIN users u ON la.reviewed_by = u.id
        LEFT JOIN users a ON la.approved_by = a.id
        WHERE la.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $app_id);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();

if (!$app) {
    header('Location: ' . BASE_URL . '/loans/applications.php');
    exit;
}

$can_approve = $auth->hasPermission('loans.approve') && ($app['status'] === 'applied' || $app['status'] === 'under_review');

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/loans/applications.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Applications
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($app['application_ref']); ?></span>
                <?php echo getStatusBadge($app['status']); ?>
                <span class="text-sm text-gray-500"><?php echo htmlspecialchars($app['product_name']); ?></span>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($app['member_name']); ?></h1>
            <p class="text-gray-500">#<?php echo htmlspecialchars($app['member_number']); ?></p>
        </div>
        <div class="flex gap-2">
            <?php if ($can_approve): ?>
            <a href="<?php echo BASE_URL; ?>/loans/approve.php?id=<?php echo $app['id']; ?>" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-check-circle"></i> Review & Approve
            </a>
            <?php endif; ?>
            <?php if ($app['status'] === 'approved'): ?>
            <a href="<?php echo BASE_URL; ?>/loans/disbursement.php?id=<?php echo $app['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-hand-holding-dollar"></i> Disburse
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Member Information -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-user"></i> Member Information</h3>
        <div class="info-row"><span class="info-label">Name</span><span class="info-value"><?php echo htmlspecialchars($app['member_name']); ?></span></div>
        <div class="info-row"><span class="info-label">Member #</span><span class="info-value"><?php echo htmlspecialchars($app['member_number']); ?></span></div>
        <div class="info-row"><span class="info-label">Phone</span><span class="info-value"><?php echo htmlspecialchars($app['phone'] ?? '-'); ?></span></div>
        <?php if ($app['email']): ?>
        <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?php echo htmlspecialchars($app['email']); ?></span></div>
        <?php endif; ?>
        <?php if ($app['village']): ?>
        <div class="info-row"><span class="info-label">Location</span><span class="info-value"><?php echo htmlspecialchars($app['village'] . ($app['district'] ? ', ' . $app['district'] : '')); ?></span></div>
        <?php endif; ?>
    </div>
    
    <!-- Loan Information -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-credit-card"></i> Loan Information</h3>
        <div class="info-row"><span class="info-label">Product</span><span class="info-value"><?php echo htmlspecialchars($app['product_name']); ?></span></div>
        <div class="info-row"><span class="info-label">Amount Requested</span><span class="info-value font-bold text-blue-600">UGX <?php echo number_format($app['amount_requested']); ?></span></div>
        <div class="info-row"><span class="info-label">Interest Rate</span><span class="info-value"><?php echo $app['interest_rate']; ?>%</span></div>
        <div class="info-row"><span class="info-label">Repayment Period</span><span class="info-value"><?php echo $app['repayment_period_months']; ?> months</span></div>
        <div class="info-row"><span class="info-label">Applied On</span><span class="info-value"><?php echo formatDate($app['created_at'], 'M j, Y g:i A'); ?></span></div>
    </div>
</div>

<!-- Purpose -->
<div class="mt-6 bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-bullseye"></i> Purpose of Loan</h3>
    <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($app['purpose'])); ?></p>
</div>

<!-- Review Information -->
<?php if ($app['reviewed_by_name'] || $app['approved_by_name']): ?>
<div class="mt-6 bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-3"><i class="fa-solid fa-clipboard-check"></i> Review Information</h3>
    <?php if ($app['reviewed_by_name']): ?>
    <div class="info-row"><span class="info-label">Reviewed By</span><span class="info-value"><?php echo htmlspecialchars($app['reviewed_by_name']); ?></span></div>
    <div class="info-row"><span class="info-label">Reviewed At</span><span class="info-value"><?php echo formatDate($app['reviewed_at'], 'M j, Y g:i A'); ?></span></div>
    <?php endif; ?>
    <?php if ($app['approved_by_name']): ?>
    <div class="info-row"><span class="info-label">Approved By</span><span class="info-value"><?php echo htmlspecialchars($app['approved_by_name']); ?></span></div>
    <div class="info-row"><span class="info-label">Approved At</span><span class="info-value"><?php echo formatDate($app['approved_at'], 'M j, Y g:i A'); ?></span></div>
    <?php endif; ?>
    <?php if ($app['rejected_reason']): ?>
    <div class="info-row"><span class="info-label">Rejection Reason</span><span class="info-value text-red-600"><?php echo htmlspecialchars($app['rejected_reason']); ?></span></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<style>
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
</style>

<?php
$content = ob_get_clean();
renderPage('Loan Application Details', 'View loan application details', $content);
?>