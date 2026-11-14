<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$auth = new Auth();
$auth->requireLogin();

// Get the current user for sidebar/header
$user = $auth->getCurrentUser();

$db = Database::getInstance();

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(team_name LIKE ? OR team_type LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM teams $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

$sql = "SELECT t.*, 
               CONCAT(m.first_name, ' ', m.last_name) as leader_name,
               (SELECT COUNT(*) FROM team_members WHERE team_id = t.id AND is_active = 1) as member_count
        FROM teams t
        LEFT JOIN members m ON t.team_leader_id = m.id
        $where
        ORDER BY t.team_name ASC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$teams = $stmt->get_result();

$can_create = $auth->hasPermission('teams.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('teams.edit') || $auth->hasPermission('members.edit');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teams - <?php echo APP_NAME; ?></title>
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
        .team-card { background: white; border-radius: 12px; border: 1px solid #e2e8f0; padding: 16px; transition: all 0.2s; margin-bottom: 12px; }
        .team-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="container mx-auto px-4">
        <div class="flex flex-wrap items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-people-group"></i> Teams</h1>
                <p class="text-gray-500 text-sm">Manage work teams and their members</p>
            </div>
            <!-- In teams/index.php, update the page header actions -->
<div class="flex gap-2">
    <?php if ($can_create): ?>
    <a href="<?php echo BASE_URL; ?>/teams/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
        <i class="fa-solid fa-users"></i> Create Team
    </a>
    <?php endif; ?>
    <?php if ($auth->hasPermission('settings.manage')): ?>
    <a href="<?php echo BASE_URL; ?>/teams/team_types.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
        <i class="fa-solid fa-tags"></i> Team Types
    </a>
    <?php endif; ?>
</div>
        </div>
        
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Total Teams</p>
                <p class="text-2xl font-bold"><?php echo getCount('teams'); ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Active</p>
                <p class="text-2xl font-bold text-green-600"><?php echo getCount('teams', "status = 'active'"); ?></p>
            </div>
            <div class="stat-card">
                <p class="text-gray-500 text-sm">Inactive</p>
                <p class="text-2xl font-bold text-red-600"><?php echo getCount('teams', "status = 'inactive'"); ?></p>
            </div>
        </div>
        
        <div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
            <form method="GET" class="flex flex-wrap gap-3">
                <div class="flex-1 min-w-[200px]">
                    <input type="text" name="search" placeholder="Search teams..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
                <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="<?php echo BASE_URL; ?>/teams/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
            </form>
        </div>
        
        <?php if ($teams->num_rows === 0): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
            <i class="fa-solid fa-people-group text-4xl block mb-2 text-gray-300"></i>
            No teams found.
        </div>
        <?php endif; ?>
        
        <?php while ($team = $teams->fetch_assoc()): ?>
        <div class="team-card">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex-1">
                    <div class="flex items-center gap-3">
                        <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($team['team_name']); ?></h3>
                        <?php echo getStatusBadge($team['status']); ?>
                        <span class="text-sm bg-gray-100 px-2 py-0.5 rounded"><?php echo htmlspecialchars($team['team_type']); ?></span>
                    </div>
                    <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($team['description'] ?? ''); ?></p>
                    <div class="flex flex-wrap gap-4 text-sm text-gray-600 mt-2">
                        <span><i class="fa-solid fa-user"></i> Leader: <?php echo htmlspecialchars($team['leader_name'] ?? 'Not assigned'); ?></span>
                        <span><i class="fa-solid fa-users"></i> <?php echo $team['member_count']; ?> members</span>
                    </div>
                </div>
                <div class="flex gap-2">
                    <a href="<?php echo BASE_URL; ?>/teams/view.php?id=<?php echo $team['id']; ?>" class="text-blue-600 hover:text-blue-800 px-3 py-1 border border-blue-200 rounded-lg text-sm">
                        <i class="fa-regular fa-eye"></i> View
                    </a>
                    <?php if ($can_edit): ?>
                    <a href="<?php echo BASE_URL; ?>/teams/edit.php?id=<?php echo $team['id']; ?>" class="text-green-600 hover:text-green-800 px-3 py-1 border border-green-200 rounded-lg text-sm">
                        <i class="fa-solid fa-pencil"></i> Edit
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        
        <?php if ($total_pages > 1): ?>
        <div class="flex items-center justify-between mt-4">
            <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
            <div class="flex gap-1">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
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