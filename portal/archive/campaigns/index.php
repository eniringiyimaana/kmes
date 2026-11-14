<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'fundraising_campaigns'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM fundraising_campaigns WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Campaign deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting campaign.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/campaigns/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$campaign_type = sanitize($_GET['campaign_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(c.title LIKE ? OR c.campaign_number LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
    $types .= 'ss';
}

if ($status) {
    $where_conditions[] = "c.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($campaign_type) {
    $where_conditions[] = "c.campaign_type = ?";
    $params[] = $campaign_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM fundraising_campaigns c $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$campaigns = null;
if ($table_exists) {
    $sql = "SELECT c.*, 
                   CONCAT(m.first_name, ' ', m.last_name) as manager_name,
                   (SELECT COALESCE(SUM(amount), 0) FROM campaign_donations WHERE campaign_id = c.id AND status = 'confirmed') as total_raised
            FROM fundraising_campaigns c
            LEFT JOIN members m ON c.manager_id = m.id
            $where
            ORDER BY c.created_at DESC
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $campaigns = $stmt->get_result();
}

$total_campaigns = 0;
$active_campaigns = 0;
$total_raised = 0;

if ($table_exists) {
    $total_campaigns = getCount('fundraising_campaigns');
    $active_campaigns = getCount('fundraising_campaigns', "status = 'active'");
    $raised_result = $db->query("SELECT COALESCE(SUM(raised_amount), 0) as total FROM fundraising_campaigns WHERE status IN ('active','completed')");
    $total_raised = $raised_result->fetch_assoc()['total'] ?? 0;
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('campaigns.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('campaigns.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('campaigns.delete') || $auth->hasPermission('members.delete');

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-bullhorn"></i> Fundraising Campaigns</h1>
            <p class="text-gray-500 text-sm">Manage fundraising campaigns and track donations</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/campaigns/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-plus-circle"></i> Create Campaign
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $flash_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : ($flash_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-blue-50 border border-blue-200 text-blue-700'); ?>">
    <?php echo htmlspecialchars($flash_message); ?>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-bullhorn text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_campaigns; ?></p><p class="text-xs text-gray-500">Total Campaigns</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-spinner text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $active_campaigns; ?></p><p class="text-xs text-gray-500">Active</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center"><i class="fa-solid fa-coins text-purple-600"></i></div><div><p class="text-2xl font-bold text-gray-800">UGX <?php echo number_format($total_raised); ?></p><p class="text-xs text-gray-500">Total Raised</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by title or number..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>Draft</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="paused" <?php echo $status === 'paused' ? 'selected' : ''; ?>>Paused</option>
            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
        </select>
        <select name="campaign_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <option value="general" <?php echo $campaign_type === 'general' ? 'selected' : ''; ?>>General</option>
            <option value="emergency" <?php echo $campaign_type === 'emergency' ? 'selected' : ''; ?>>Emergency</option>
            <option value="project" <?php echo $campaign_type === 'project' ? 'selected' : ''; ?>>Project</option>
            <option value="equipment" <?php echo $campaign_type === 'equipment' ? 'selected' : ''; ?>>Equipment</option>
            <option value="scholarship" <?php echo $campaign_type === 'scholarship' ? 'selected' : ''; ?>>Scholarship</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/campaigns/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Campaigns Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Campaign #</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Target</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Raised</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Campaign tables not set up yet.</td></tr>
                <?php elseif (!$campaigns || $campaigns->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-bullhorn text-4xl block mb-2 text-gray-300"></i>No campaigns found.</td></tr>
                <?php else: ?>
                <?php while ($campaign = $campaigns->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($campaign['campaign_number']); ?></td>
                    <td class="px-4 py-3"><div><p class="font-medium text-gray-800"><?php echo htmlspecialchars($campaign['title']); ?></p><?php if($campaign['end_date']): ?><p class="text-xs text-gray-400">Ends: <?php echo date('M j, Y', strtotime($campaign['end_date'])); ?></p><?php endif; ?></div></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600"><?php echo ucfirst($campaign['campaign_type']); ?></span></td>
                    <td class="px-4 py-3 text-sm text-right font-medium">UGX <?php echo number_format($campaign['target_amount']); ?></td>
                    <td class="px-4 py-3 text-sm text-right font-medium text-green-600">UGX <?php echo number_format($campaign['raised_amount']); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $campaign['status'] === 'active' ? 'bg-green-100 text-green-600' : ($campaign['status'] === 'completed' ? 'bg-purple-100 text-purple-600' : ($campaign['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : 'bg-blue-100 text-blue-600')); ?>"><?php echo ucfirst($campaign['status']); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/campaigns/view.php?id=<?php echo $campaign['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/campaigns/edit.php?id=<?php echo $campaign['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/campaigns/index.php?delete=<?php echo $campaign['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this campaign?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Campaigns', 'Manage fundraising campaigns', $content);