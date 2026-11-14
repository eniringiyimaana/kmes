<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('leadership.view');

$db = Database::getInstance();

$search = sanitize($_GET['search'] ?? '');
$level = sanitize($_GET['level'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(position_name LIKE ? OR position_key LIKE ? OR category LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($level) {
    $where_conditions[] = "position_level = ?";
    $params[] = $level;
    $types .= 's';
}

if ($status === 'active') {
    $where_conditions[] = "is_active = 1";
} elseif ($status === 'inactive') {
    $where_conditions[] = "is_active = 0";
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM leadership_positions $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get positions
$sql = "SELECT lp.*,
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number,
               la.id as assignment_id,
               la.start_date as assignment_start,
               la.end_date as assignment_end
        FROM leadership_positions lp
        LEFT JOIN leadership_assignments la ON lp.id = la.position_id AND la.status = 'active'
        LEFT JOIN members m ON la.member_id = m.id
        $where
        ORDER BY lp.position_level DESC, lp.sort_order ASC, lp.position_name ASC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$positions = $stmt->get_result();

$levels = ['executive', 'senior', 'mid', 'junior'];
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('leadership.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('leadership.edit') || $auth->hasPermission('members.edit');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-list"></i> Leadership Positions</h1>
        <p class="text-gray-500 text-sm">Manage leadership positions and assignments.</p>
    </div>
    <div class="flex gap-2">
        <a href="<?php echo BASE_URL; ?>/leadership/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/leadership/position_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-plus-circle"></i> Create Position
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by name, key, category..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="level" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Levels</option>
            <?php foreach ($levels as $l): ?>
            <option value="<?php echo $l; ?>" <?php echo $level === $l ? 'selected' : ''; ?>>
                <?php echo ucfirst($l); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Status</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/leadership/positions.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Positions Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Position</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Level</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Current Holder</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($positions->num_rows === 0): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-list text-4xl block mb-2 text-gray-300"></i>
                        No leadership positions found.
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($pos = $positions->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800">
                        <?php echo htmlspecialchars($pos['position_name']); ?>
                        <?php if ($pos['is_elected']): ?>
                        <span class="text-xs bg-yellow-100 text-yellow-600 px-2 py-0.5 rounded ml-1">Elected</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <span class="px-2 py-1 text-xs rounded-full bg-<?php echo $pos['position_level'] === 'executive' ? 'purple' : ($pos['position_level'] === 'senior' ? 'blue' : 'gray'); ?>-100 text-<?php echo $pos['position_level'] === 'executive' ? 'purple' : ($pos['position_level'] === 'senior' ? 'blue' : 'gray'); ?>-600">
                            <?php echo ucfirst($pos['position_level']); ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo ucfirst(htmlspecialchars($pos['category'] ?? 'General')); ?></td>
                    <td class="px-4 py-3">
                        <?php if ($pos['member_name']): ?>
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($pos['member_name']); ?></p>
                            <p class="text-xs text-gray-500">#<?php echo htmlspecialchars($pos['member_number']); ?></p>
                        </div>
                        <?php else: ?>
                        <span class="text-gray-400">Vacant</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3"><?php echo $pos['is_active'] ? getStatusBadge('active') : getStatusBadge('inactive'); ?></td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <?php if ($can_edit): ?>
                            <a href="<?php echo BASE_URL; ?>/leadership/position_edit.php?id=<?php echo $pos['id']; ?>" class="text-green-600 hover:text-green-800 text-sm">
                                <i class="fa-solid fa-pencil"></i>
                            </a>
                            <?php if (!$pos['member_name']): ?>
                            <a href="<?php echo BASE_URL; ?>/leadership/members.php?position_id=<?php echo $pos['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-solid fa-user-plus"></i>
                            </a>
                            <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex items-center justify-between">
        <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
        <div class="flex gap-1">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $level ? '&level=' . urlencode($level) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Leadership Positions', 'Manage leadership positions and assignments.', $content);
?>