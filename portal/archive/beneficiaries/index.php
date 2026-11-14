<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Check if tables exist
$table_check = $db->query("SHOW TABLES LIKE 'beneficiaries'");
$table_exists = $table_check && $table_check->num_rows > 0;

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM beneficiaries WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Beneficiary deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting beneficiary.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/beneficiaries/index.php');
    exit;
}

// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$gender = sanitize($_GET['gender'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(b.first_name LIKE ? OR b.last_name LIKE ? OR b.beneficiary_number LIKE ? OR b.phone LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssss';
}

if ($status) {
    $where_conditions[] = "b.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($gender) {
    $where_conditions[] = "b.gender = ?";
    $params[] = $gender;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM beneficiaries b $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get beneficiaries
$beneficiaries = null;
if ($table_exists) {
    $sql = "SELECT b.*, 
                   CONCAT(m.first_name, ' ', m.last_name) as member_name,
                   m.member_number
            FROM beneficiaries b
            LEFT JOIN members m ON b.member_id = m.id
            $where
            ORDER BY b.created_at DESC
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $beneficiaries = $stmt->get_result();
}

// Stats
$total_beneficiaries = 0;
$active_beneficiaries = 0;
$member_beneficiaries = 0;
$graduated_beneficiaries = 0;

if ($table_exists) {
    $total_beneficiaries = getCount('beneficiaries');
    $active_beneficiaries = getCount('beneficiaries', "status = 'active'");
    $member_beneficiaries = getCount('beneficiaries', "is_member = 1");
    $graduated_beneficiaries = getCount('beneficiaries', "status = 'graduated'");
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('beneficiaries.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('beneficiaries.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('beneficiaries.delete') || $auth->hasPermission('members.delete');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-users-rectangle"></i> Beneficiaries</h1>
            <p class="text-gray-500 text-sm">Manage program beneficiaries and track their progress</p>
        </div>
        <div class="flex gap-2">
            <?php if ($can_create): ?>
            <a href="<?php echo BASE_URL; ?>/beneficiaries/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Add Beneficiary
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Quick Links to Related Modules -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <a href="<?php echo BASE_URL; ?>/members/index.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-user-group text-2xl text-blue-600 mb-2 block"></i>
        <span class="text-sm font-medium">Members</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/programs/index.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-folder-tree text-2xl text-green-600 mb-2 block"></i>
        <span class="text-sm font-medium">Programs</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/projects/index.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-project-diagram text-2xl text-purple-600 mb-2 block"></i>
        <span class="text-sm font-medium">Projects</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/training/index.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-graduation-cap text-2xl text-orange-600 mb-2 block"></i>
        <span class="text-sm font-medium">Training</span>
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-users text-blue-500"></i> Total Beneficiaries</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_beneficiaries); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-user-check text-green-500"></i> Active</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($active_beneficiaries); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-user-tie text-purple-500"></i> Members</p>
        <p class="text-2xl font-bold text-purple-600"><?php echo number_format($member_beneficiaries); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-graduation-cap text-orange-500"></i> Graduated</p>
        <p class="text-2xl font-bold text-orange-600"><?php echo number_format($graduated_beneficiaries); ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by name, number, or phone..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            <option value="graduated" <?php echo $status === 'graduated' ? 'selected' : ''; ?>>Graduated</option>
            <option value="transferred" <?php echo $status === 'transferred' ? 'selected' : ''; ?>>Transferred</option>
        </select>
        <select name="gender" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Genders</option>
            <option value="male" <?php echo $gender === 'male' ? 'selected' : ''; ?>>Male</option>
            <option value="female" <?php echo $gender === 'female' ? 'selected' : ''; ?>>Female</option>
            <option value="other" <?php echo $gender === 'other' ? 'selected' : ''; ?>>Other</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/beneficiaries/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Beneficiaries Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Number</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Gender</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>
                        Beneficiary tables not set up yet. Please run the database setup first.
                    </td>
                </tr>
                <?php elseif (!$beneficiaries || $beneficiaries->num_rows === 0): ?>
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-users-rectangle text-4xl block mb-2 text-gray-300"></i>
                        No beneficiaries found.
                        <?php if ($can_create): ?>
                        <div class="mt-4">
                            <a href="<?php echo BASE_URL; ?>/beneficiaries/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
                                <i class="fa-solid fa-plus-circle"></i> Add First Beneficiary
                            </a>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php while ($ben = $beneficiaries->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600">
                        <?php echo htmlspecialchars($ben['beneficiary_number']); ?>
                    </td>
                    <td class="px-4 py-3">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($ben['first_name'] . ' ' . $ben['last_name']); ?></p>
                            <?php if ($ben['email']): ?>
                            <p class="text-xs text-gray-400"><?php echo htmlspecialchars($ben['email']); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <?php if ($ben['gender']): ?>
                        <span class="px-2 py-1 text-xs rounded-full <?php echo $ben['gender'] === 'male' ? 'bg-blue-100 text-blue-600' : ($ben['gender'] === 'female' ? 'bg-pink-100 text-pink-600' : 'bg-gray-100 text-gray-600'); ?>">
                            <?php echo ucfirst($ben['gender']); ?>
                        </span>
                        <?php else: ?>
                        <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <?php echo htmlspecialchars($ben['phone'] ?? '-'); ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <?php
                        $location = [];
                        if ($ben['village']) $location[] = $ben['village'];
                        if ($ben['parish']) $location[] = $ben['parish'];
                        if ($ben['sub_county']) $location[] = $ben['sub_county'];
                        if ($ben['district']) $location[] = $ben['district'];
                        echo htmlspecialchars(implode(', ', $location) ?: '-');
                        ?>
                    </td>
                    <td class="px-4 py-3">
                        <?php
                        $status_class = 'bg-gray-100 text-gray-600';
                        switch($ben['status']) {
                            case 'active': $status_class = 'bg-green-100 text-green-600'; break;
                            case 'inactive': $status_class = 'bg-gray-100 text-gray-600'; break;
                            case 'graduated': $status_class = 'bg-blue-100 text-blue-600'; break;
                            case 'transferred': $status_class = 'bg-yellow-100 text-yellow-600'; break;
                        }
                        ?>
                        <span class="px-2 py-1 text-xs rounded-full <?php echo $status_class; ?>">
                            <?php echo ucfirst($ben['status']); ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <?php if ($ben['is_member']): ?>
                        <a href="<?php echo BASE_URL; ?>/members/view.php?id=<?php echo $ben['member_id']; ?>" class="text-blue-600 hover:text-blue-800" title="View Member">
                            <i class="fa-solid fa-user-tie"></i>
                        </a>
                        <?php else: ?>
                        <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex justify-center gap-2">
                            <a href="<?php echo BASE_URL; ?>/beneficiaries/view.php?id=<?php echo $ben['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View">
                                <i class="fa-regular fa-eye"></i>
                            </a>
                            <?php if ($can_edit): ?>
                            <a href="<?php echo BASE_URL; ?>/beneficiaries/edit.php?id=<?php echo $ben['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit">
                                <i class="fa-solid fa-pencil"></i>
                            </a>
                            <?php endif; ?>
                            <?php if ($can_delete): ?>
                            <a href="<?php echo BASE_URL; ?>/beneficiaries/index.php?delete=<?php echo $ben['id']; ?>" 
                               class="text-red-600 hover:text-red-800 p-1" 
                               title="Delete"
                               onclick="return confirm('Delete this beneficiary? This cannot be undone.');">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm text-gray-500">
            Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?> beneficiaries
        </p>
        <div class="flex gap-1">
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&gender=<?php echo $gender; ?>" class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-50">
                <i class="fa-solid fa-chevron-left"></i>
            </a>
            <?php endif; ?>
            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&gender=<?php echo $gender; ?>" class="px-3 py-1 border border-gray-300 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'hover:bg-gray-50'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&gender=<?php echo $gender; ?>" class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-50">
                <i class="fa-solid fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Beneficiaries', 'Manage program beneficiaries and track their progress', $content);
?>