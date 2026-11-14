<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

$auth = new Auth();
$auth->requirePermission('members.approve');

// Get the current user for sidebar/header
$user = $auth->getCurrentUser();

$db = Database::getInstance();
$app_id = (int)($_GET['id'] ?? 0);
$action = sanitize($_GET['action'] ?? '');

if (!$app_id || !$action) {
    header('Location: ' . BASE_URL . '/members/applications.php');
    exit;
}

// Get application
$sql = "SELECT * FROM membership_applications WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $app_id);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();

if (!$app) {
    header('Location: ' . BASE_URL . '/members/applications.php');
    exit;
}

$error = '';
$success = '';

// Handle review action
if ($action === 'review' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $review_notes = sanitize($_POST['review_notes'] ?? '');
    $status = sanitize($_POST['status'] ?? 'under_review');
    
    if (empty($review_notes)) {
        $error = 'Please provide review notes.';
    } else {
        $sql = "UPDATE membership_applications 
                SET status = ?, review_notes = ?, reviewed_by = ?, reviewed_at = NOW()
                WHERE id = ?";
        $stmt = $db->prepare($sql);
        // bind_param takes variables by reference - never inline calls.
        $reviewed_by = $auth->getUserId();
        $stmt->bind_param("siii", $status, $review_notes, $reviewed_by, $app_id);
        $stmt->execute();
        
        $success = 'Application reviewed successfully.';
        
        // Log audit
        $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                      VALUES (?, 'reviewed_application', 'membership', ?, ?, ?)";
        $audit_stmt = $db->prepare($audit_sql);
        $audit_user_id = $auth->getUserId();
        $audit_values = json_encode(['status' => $status]);
        $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $audit_stmt->bind_param("iiss", $audit_user_id, $app_id, $audit_values, $audit_ip);
        $audit_stmt->execute();
    }
}

// Handle approve action
if ($action === 'approve' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $member_number = generateMemberNumber();
    
    $db->beginTransaction();
    
    try {
        // Create member from application
        $sql = "INSERT INTO members (
            member_number, first_name, last_name, other_name, date_of_birth, gender,
            phone, alternate_phone, email, village, parish, sub_county, district,
            education, occupation, previous_experience, business_interests,
            category_id, status, date_joined, approval_date, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW(), ?)";
        
        $stmt = $db->prepare($sql);
        // bind_param takes variables by reference - never inline calls.
        $created_by = $auth->getUserId();
        $stmt->bind_param(
            "sssssssssssssssssssi",
            $member_number,
            $app['first_name'],
            $app['last_name'],
            $app['other_name'],
            $app['date_of_birth'],
            $app['gender'],
            $app['phone'],
            $app['alternate_phone'],
            $app['email'],
            $app['village'],
            $app['parish'],
            $app['sub_county'],
            $app['district'],
            $app['education'],
            $app['occupation'],
            $app['previous_experience'],
            $app['business_interests'],
            $app['category_id'],
            $app['date_joined'],
            $created_by
        );
        $stmt->execute();
        $member_id = $db->lastInsertId();

        // Link the freshly approved member to the unified contacts registry.
        syncMemberToContact($member_id);

        // Update application
        $sql = "UPDATE membership_applications 
                SET status = 'approved', member_id = ?, approved_by = ?, approved_at = NOW()
                WHERE id = ?";
        $stmt = $db->prepare($sql);
        // bind_param takes variables by reference - never inline calls.
        $approved_by = $auth->getUserId();
        $stmt->bind_param("iii", $member_id, $approved_by, $app_id);
        $stmt->execute();
        
        // Create savings account
        $account_number = 'SAV-' . date('Y') . '-' . str_pad($member_id, 6, '0', STR_PAD_LEFT);
        $account_sql = "INSERT INTO savings_accounts (
            member_id, account_number, account_name, opening_balance, current_balance, opened_date, created_by
        ) VALUES (?, ?, ?, 0, 0, ?, ?)";
        $account_stmt = $db->prepare($account_sql);
        $account_name = $app['first_name'] . ' ' . $app['last_name'];
        $account_created_by = $auth->getUserId();
        $account_stmt->bind_param("isssi", $member_id, $account_number, $account_name, $app['date_joined'], $account_created_by);
        $account_stmt->execute();
        
        // Log audit
        $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                      VALUES (?, 'approved_member', 'membership', ?, ?, ?)";
        $audit_stmt = $db->prepare($audit_sql);
        $audit_user_id = $auth->getUserId();
        $audit_values = json_encode(['member_number' => $member_number]);
        $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $audit_stmt->bind_param("iiss", $audit_user_id, $member_id, $audit_values, $audit_ip);
        $audit_stmt->execute();
        
        $db->commit();
        
        $success = "Member <strong>{$app['first_name']} {$app['last_name']}</strong> has been approved! Member Number: <strong>$member_number</strong>";
        
    } catch (Exception $e) {
        $db->rollback();
        $error = 'Error approving application: ' . $e->getMessage();
    }
}

// Handle reject action
if ($action === 'reject' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $rejection_reason = sanitize($_POST['rejection_reason'] ?? '');
    
    if (empty($rejection_reason)) {
        $error = 'Please provide a reason for rejection.';
    } else {
        $sql = "UPDATE membership_applications 
                SET status = 'rejected', review_notes = ?, reviewed_by = ?, reviewed_at = NOW()
                WHERE id = ?";
        $stmt = $db->prepare($sql);
        // bind_param takes variables by reference - never inline calls.
        $reviewed_by = $auth->getUserId();
        $stmt->bind_param("sii", $rejection_reason, $reviewed_by, $app_id);
        $stmt->execute();
        
        $success = 'Application rejected.';
        
        $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                      VALUES (?, 'rejected_application', 'membership', ?, ?, ?)";
        $audit_stmt = $db->prepare($audit_sql);
        $audit_user_id = $auth->getUserId();
        $audit_values = json_encode(['reason' => $rejection_reason]);
        $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $audit_stmt->bind_param("iiss", $audit_user_id, $app_id, $audit_values, $audit_ip);
        $audit_stmt->execute();
    }
}

// Determine which view to show
$show_form = false;
if ($action === 'review' && !$success) $show_form = 'review';
if ($action === 'approve' && !$success) $show_form = 'approve';
if ($action === 'reject' && !$success) $show_form = 'reject';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Application - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content" style="margin-left:260px;padding:20px;min-height:100vh;background:#f1f5f9;">
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="container mx-auto px-4 max-w-2xl">
        <!-- Page Header -->
        <div class="flex items-center gap-4 mb-6">
            <a href="<?php echo BASE_URL; ?>/members/applications.php" class="text-gray-600 hover:text-gray-800">
                <i class="fa-solid fa-arrow-left text-xl"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-clipboard-check"></i> Process Application</h1>
                <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($app['application_ref']); ?> - <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></p>
            </div>
        </div>
        
        <!-- Application Summary -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 mb-6">
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <span class="text-gray-500">Name:</span>
                    <span class="font-medium"><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></span>
                </div>
                <div>
                    <span class="text-gray-500">Phone:</span>
                    <span class="font-medium"><?php echo htmlspecialchars($app['phone']); ?></span>
                </div>
                <div>
                    <span class="text-gray-500">Email:</span>
                    <span class="font-medium"><?php echo htmlspecialchars($app['email'] ?? '-'); ?></span>
                </div>
                <div>
                    <span class="text-gray-500">Location:</span>
                    <span class="font-medium"><?php echo htmlspecialchars($app['village'] ?? $app['district'] ?? '-'); ?></span>
                </div>
                <div>
                    <span class="text-gray-500">Submitted:</span>
                    <span class="font-medium"><?php echo formatDate($app['created_at'], 'M j, Y g:i A'); ?></span>
                </div>
                <div>
                    <span class="text-gray-500">Status:</span>
                    <?php echo getStatusBadge($app['status']); ?>
                </div>
            </div>
        </div>
        
        <!-- Alerts -->
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4"><?php echo $success; ?></div>
        <div class="mt-4">
            <a href="<?php echo BASE_URL; ?>/members/applications.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-arrow-left"></i> Back to Applications
            </a>
            <?php if ($action === 'approve'): ?>
            <a href="<?php echo BASE_URL; ?>/members/view.php?id=<?php echo $member_id ?? 0; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg ml-2">
                <i class="fa-solid fa-user"></i> View Member
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Review Form -->
        <?php if ($show_form === 'review'): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-pencil"></i> Review Application</h3>
            <form method="POST">
                <?php echo CSRF::getTokenField(); ?>
                <div class="mb-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="under_review">Under Review</option>
                        <option value="approved">Approve</option>
                        <option value="rejected">Reject</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="form-label">Review Notes *</label>
                    <textarea name="review_notes" rows="5" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required></textarea>
                </div>
                <div class="flex gap-3">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                        <i class="fa-solid fa-check"></i> Submit Review
                    </button>
                    <a href="<?php echo BASE_URL; ?>/members/applications.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Approve Form -->
        <?php if ($show_form === 'approve'): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-2"><i class="fa-solid fa-check-circle"></i> Confirm Approval</h3>
            <p class="text-gray-600 mb-4">This will create a member account for <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?>.</p>
            <form method="POST">
                <?php echo CSRF::getTokenField(); ?>
                <div class="flex gap-3">
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg">
                        <i class="fa-solid fa-check"></i> Confirm Approve
                    </button>
                    <a href="<?php echo BASE_URL; ?>/members/applications.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Reject Form -->
        <?php if ($show_form === 'reject'): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-xmark-circle"></i> Reject Application</h3>
            <form method="POST">
                <?php echo CSRF::getTokenField(); ?>
                <div class="mb-4">
                    <label class="form-label">Reason for Rejection *</label>
                    <textarea name="rejection_reason" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required></textarea>
                </div>
                <div class="flex gap-3">
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg">
                        <i class="fa-solid fa-check"></i> Confirm Reject
                    </button>
                    <a href="<?php echo BASE_URL; ?>/members/applications.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</div>

<style>
.mobile-toggle { display: none; }
@media (max-width: 768px) { .mobile-toggle { display: block !important; } }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
</style>

<script>
document.getElementById('mobileToggle')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('open');
});
</script>

</body>
</html>