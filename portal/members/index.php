<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

$auth = new Auth();
$auth->requirePermission('members.view');

// Get the current user for sidebar/header
$user = $auth->getCurrentUser();

$db = Database::getInstance();

// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(first_name LIKE ? OR last_name LIKE ? OR member_number LIKE ? OR phone LIKE ? OR email LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'sssss';
}

if ($status) {
    $where_conditions[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($category) {
    $where_conditions[] = "category_id = ?";
    $params[] = $category;
    $types .= 'i';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM members $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_result = $count_stmt->get_result();
$total = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Get members
$sql = "SELECT m.id, m.member_number, m.first_name, m.last_name, m.phone, m.email, 
               m.village, m.district, m.status, m.date_joined, m.photo,
               c.category_name
        FROM members m
        LEFT JOIN membership_categories c ON m.category_id = c.id
        $where 
        ORDER BY m.id DESC 
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$members = $stmt->get_result();

// Get categories for filter
$categories_sql = "SELECT id, category_name FROM membership_categories WHERE is_active = 1";
$categories = $db->query($categories_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* Sidebar and layout styles */
        .sidebar { background: #0d2b3e; min-height: 100vh; width: 260px; position: fixed; top: 0; left: 0; overflow-y: auto; z-index: 50; transition: transform 0.3s ease; }
        .main-content { margin-left: 260px; padding: 20px; min-height: 100vh; background: #f1f5f9; }
        .sidebar-link { display: flex; align-items: center; padding: 10px 20px; color: #94a3b8; text-decoration: none; border-radius: 8px; margin: 2px 8px; transition: all 0.2s; }
        .sidebar-link:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .sidebar-link.active { background: rgba(59, 130, 246, 0.2); color: #60a5fa; }
        .sidebar-link i { width: 24px; margin-right: 12px; text-align: center; }
        .sidebar-section { padding: 8px 16px; color: #64748b; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 12px; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .sidebar.open { transform: translateX(0); } .main-content { margin-left: 0; } .mobile-toggle { display: block !important; } }
        .mobile-toggle { display: none; }
        .stat-card { background: white; border-radius: 12px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; transition: all 0.2s; }
        .stat-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .member-avatar { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 16px; color: white; flex-shrink: 0; }
        .table-hover tr:hover { background: #f8fafc; }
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
                <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-users"></i> Members</h1>
                <p class="text-gray-500 text-sm">Manage all KYEDI members and their records</p>
            </div>
            <div class="flex gap-2">
                <?php if ($auth->hasPermission('members.create')): ?>
                <a href="<?php echo BASE_URL; ?>/members/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
                    <i class="fa-solid fa-user-plus"></i> Add Member
                </a>
                <?php endif; ?>
                <?php if ($auth->hasPermission('reports.export')): ?>
                <a href="<?php echo BASE_URL; ?>/members/export.php" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
                    <i class="fa-solid fa-file-export"></i> Export
                </a>
                <?php endif; ?>
                <?php if ($auth->hasPermission('members.approve')): ?>
                <a href="<?php echo BASE_URL; ?>/members/applications.php" class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
                    <i class="fa-solid fa-clipboard-list"></i> Applications
                    <?php 
                    $pending_count = getCount('membership_applications', "status IN ('submitted', 'under_review')");
                    if ($pending_count > 0): ?>
                    <span class="bg-red-500 text-white text-xs rounded-full px-2 py-0.5"><?php echo $pending_count; ?></span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Total</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo getCount('members'); ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Active</p>
                <p class="text-2xl font-bold text-green-600"><?php echo getCount('members', "status = 'active'"); ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Pending</p>
                <p class="text-2xl font-bold text-yellow-600"><?php echo getCount('members', "status = 'pending'"); ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Suspended</p>
                <p class="text-2xl font-bold text-red-600"><?php echo getCount('members', "status = 'suspended'"); ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Inactive</p>
                <p class="text-2xl font-bold text-gray-600"><?php echo getCount('members', "status = 'inactive'"); ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Exited</p>
                <p class="text-2xl font-bold text-gray-400"><?php echo getCount('members', "status = 'exited'"); ?></p>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
            <form method="GET" class="flex flex-wrap gap-3">
                <div class="flex-1 min-w-[200px]">
                    <input type="text" name="search" placeholder="Search by name, number, phone, email..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <div>
                    <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="suspended" <?php echo $status === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="exited" <?php echo $status === 'exited' ? 'selected' : ''; ?>>Exited</option>
                    </select>
                </div>
                <div>
                    <select name="category" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="0">All Categories</option>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $category === (int)$cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
                    <i class="fa-solid fa-filter"></i> Filter
                </button>
                <a href="<?php echo BASE_URL; ?>/members/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
                    <i class="fa-solid fa-undo"></i> Reset
                </a>
            </form>
        </div>
        
        <!-- Members Table -->
        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Number</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contact</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Joined</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if ($members->num_rows === 0): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-users text-4xl block mb-2 text-gray-300"></i>
                                No members found matching your criteria.
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php while ($member = $members->fetch_assoc()): 
                            $avatar_color = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6'][ord(strtoupper(substr($member['first_name'] ?? 'M', 0, 1))) % 7];
                        ?>
                        <tr class="table-hover">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <?php if ($member['photo']): ?>
                                    <img src="<?php echo BASE_URL . '/' . htmlspecialchars($member['photo']); ?>" 
                                         class="w-10 h-10 rounded-full object-cover">
                                    <?php else: ?>
                                    <div class="member-avatar" style="background: <?php echo $avatar_color; ?>">
                                        <?php echo getInitials($member['first_name'], $member['last_name']); ?>
                                    </div>
                                    <?php endif; ?>
                                    <div>
                                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></p>
                                        <p class="text-xs text-gray-500">ID: <?php echo htmlspecialchars($member['member_number']); ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($member['member_number']); ?></td>
                            <td class="px-4 py-3">
                                <div class="text-sm text-gray-600"><?php echo htmlspecialchars($member['phone']); ?></div>
                                <?php if ($member['email']): ?>
                                <div class="text-xs text-gray-400"><?php echo htmlspecialchars($member['email']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($member['village'] ?? '-'); ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($member['category_name'] ?? '-'); ?></td>
                            <td class="px-4 py-3"><?php echo getStatusBadge($member['status']); ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?php echo formatDate($member['date_joined']); ?></td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <a href="<?php echo BASE_URL; ?>/members/view.php?id=<?php echo $member['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                                        <i class="fa-regular fa-eye text-sm"></i> View
                                    </a>
                                    <?php if ($auth->hasPermission('members.edit')): ?>
                                    <a href="<?php echo BASE_URL; ?>/members/edit.php?id=<?php echo $member['id']; ?>" 
                                       class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1">
                                        <i class="fa-solid fa-pencil text-sm"></i> Edit
                                    </a>
                                    <?php endif; ?>
                                    <?php if ($auth->hasPermission('members.delete')): ?>
                                    <a href="#" onclick="confirmDelete(<?php echo $member['id']; ?>)" 
                                       class="text-red-600 hover:text-red-800 text-sm flex items-center gap-1">
                                        <i class="fa-solid fa-trash-can text-sm"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="px-4 py-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
                <div class="flex gap-1 flex-wrap">
                    <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $category ? '&category=' . $category : ''; ?>" 
                       class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                        <i class="fa-solid fa-chevron-left text-sm"></i>
                    </a>
                    <?php endif; ?>
                    
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    for ($i = $start_page; $i <= $end_page; $i++): 
                    ?>
                    <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $category ? '&category=' . $category : ''; ?>" 
                       class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $category ? '&category=' . $category : ''; ?>" 
                       class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                        <i class="fa-solid fa-chevron-right text-sm"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this member? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/members/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="member_id" id="deleteMemberId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id) {
    document.getElementById('deleteMemberId').value = id;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDelete() {
    document.getElementById('deleteModal').classList.add('hidden');
}

// Close modal on outside click
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});

// Mobile sidebar toggle
document.getElementById('mobileToggle')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('open');
});
</script>

</body>
</html>