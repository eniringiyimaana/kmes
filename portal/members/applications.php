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

// Get filter parameters
$status = sanitize($_GET['status'] ?? 'submitted');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = [];
$params = [];
$types = '';

if ($status) {
    $where_conditions[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM membership_applications $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_result = $count_stmt->get_result();
$total = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Get applications
$sql = "SELECT a.*, 
               CONCAT(a.first_name, ' ', a.last_name) as full_name,
               c.category_name
        FROM membership_applications a
        LEFT JOIN membership_categories c ON a.category_id = c.id
        $where
        ORDER BY a.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$applications = $stmt->get_result();

// Count stats
$submitted_count = getCount('membership_applications', "status = 'submitted'");
$under_review_count = getCount('membership_applications', "status = 'under_review'");
$total_pending = $submitted_count + $under_review_count;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Applications - <?php echo APP_NAME; ?></title>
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
        .stat-card { background: white; border-radius: 12px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
        .application-card { background: white; border-radius: 12px; border: 1px solid #e2e8f0; transition: all 0.2s; }
        .application-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="container mx-auto px-4">
        <!-- Page Header -->
        <div class="flex flex-wrap items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-clipboard-list"></i> Membership Applications</h1>
                <p class="text-gray-500 text-sm">Review and process member applications</p>
            </div>
            <div class="flex gap-2">
                <a href="<?php echo BASE_URL; ?>/members/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                    <i class="fa-solid fa-user-plus"></i> Add Direct
                </a>
            </div>
        </div>
        
        <!-- Stats -->
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div class="stat-card">
                <p class="text-gray-500 text-sm"><i class="fa-solid fa-clock"></i> Total Pending</p>
                <p class="text-2xl font-bold text-yellow-600"><?php echo $total_pending; ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm"><i class="fa-solid fa-paper-plane"></i> Submitted</p>
                <p class="text-2xl font-bold text-blue-600"><?php echo $submitted_count; ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm"><i class="fa-solid fa-magnifying-glass"></i> Under Review</p>
                <p class="text-2xl font-bold text-purple-600"><?php echo $under_review_count; ?></p>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
            <form method="GET" class="flex flex-wrap gap-3">
                <div>
                    <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">All Status</option>
                        <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>Draft</option>
                        <option value="submitted" <?php echo $status === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                        <option value="under_review" <?php echo $status === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                        <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="withdrawn" <?php echo $status === 'withdrawn' ? 'selected' : ''; ?>>Withdrawn</option>
                    </select>
                </div>
                <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
                    <i class="fa-solid fa-filter"></i> Filter
                </button>
                <a href="<?php echo BASE_URL; ?>/members/applications.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
                    <i class="fa-solid fa-undo"></i> Reset
                </a>
            </form>
        </div>
        
        <!-- Applications List -->
        <?php if ($applications->num_rows === 0): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
            <i class="fa-solid fa-clipboard-list text-4xl block mb-2 text-gray-300"></i>
            No applications found.
        </div>
        <?php endif; ?>
        
        <?php while ($app = $applications->fetch_assoc()): ?>
        <div class="application-card p-4 mb-4">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex-1">
                    <div class="flex items-center gap-3 mb-2">
                        <span class="font-mono text-sm bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($app['application_ref']); ?></span>
                        <?php echo getStatusBadge($app['status']); ?>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($app['full_name']); ?></h3>
                    <div class="flex flex-wrap gap-3 text-sm text-gray-600 mt-1">
                        <span><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($app['phone']); ?></span>
                        <?php if ($app['email']): ?>
                        <span><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($app['email']); ?></span>
                        <?php endif; ?>
                        <?php if ($app['village']): ?>
                        <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($app['village']); ?></span>
                        <?php endif; ?>
                        <?php if ($app['category_name']): ?>
                        <span><i class="fa-solid fa-tag"></i> <?php echo htmlspecialchars($app['category_name']); ?></span>
                        <?php endif; ?>
                        <span><i class="fa-regular fa-calendar"></i> Submitted: <?php echo formatDate($app['created_at'], 'M j, Y g:i A'); ?></span>
                    </div>
                    <?php if ($app['review_notes']): ?>
                    <div class="mt-2 text-sm text-gray-600 bg-gray-50 p-2 rounded">
                        <strong>Review Notes:</strong> <?php echo htmlspecialchars($app['review_notes']); ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Actions -->
                <div class="flex gap-2 flex-shrink-0">
                    <a href="<?php echo BASE_URL; ?>/members/view-application.php?id=<?php echo $app['id']; ?>" 
                       class="text-blue-600 hover:text-blue-800 px-3 py-1 border border-blue-200 rounded-lg text-sm">
                        <i class="fa-regular fa-eye"></i> View
                    </a>
                    <?php if ($app['status'] === 'submitted'): ?>
                    <a href="<?php echo BASE_URL; ?>/members/approve.php?id=<?php echo $app['id']; ?>&action=review" 
                       class="bg-yellow-600 hover:bg-yellow-700 text-white px-3 py-1 rounded-lg text-sm">
                        <i class="fa-solid fa-pencil"></i> Review
                    </a>
                    <?php endif; ?>
                    <?php if ($app['status'] === 'under_review'): ?>
                    <a href="<?php echo BASE_URL; ?>/members/approve.php?id=<?php echo $app['id']; ?>&action=approve" 
                       class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded-lg text-sm">
                        <i class="fa-solid fa-check-circle"></i> Approve
                    </a>
                    <a href="<?php echo BASE_URL; ?>/members/approve.php?id=<?php echo $app['id']; ?>&action=reject" 
                       class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded-lg text-sm">
                        <i class="fa-solid fa-xmark-circle"></i> Reject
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