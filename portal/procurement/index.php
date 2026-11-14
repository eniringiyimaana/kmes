<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// ============================================================
// PERMISSION CHECK
// ============================================================
if (!$auth->hasPermission('procurement.view')) {
    $perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'procurement.view'");
    if ($perm_check->num_rows === 0) {
        $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('procurement.view', 'View Procurement', 'procurement')");
        $perm_id = $db->lastInsertId();
        $db->query("INSERT INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id) ON DUPLICATE KEY UPDATE role_id = 1");
        $auth = new Auth();
        $auth->requireLogin();
        $user = $auth->getCurrentUser();
        
        if (!$auth->hasPermission('procurement.view')) {
            ob_start(); ?>
            <div class="bg-yellow-50 border border-yellow-200 p-6 rounded-lg text-center">
                <div class="text-4xl text-yellow-600 mb-3">⚠️</div>
                <h2 class="text-lg font-semibold text-yellow-800">Permission Issue</h2>
                <p class="text-yellow-700 mt-2">The procurement.view permission was not found. Please contact your administrator.</p>
                <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                    <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
                </a>
            </div>
            <?php
            $content = ob_get_clean();
            renderPage('Procurement', 'Manage procurement requests and purchasing.', $content);
            exit;
        }
    } else {
        ob_start(); ?>
        <div class="bg-red-50 border border-red-200 p-6 rounded-lg text-center">
            <div class="text-4xl text-red-500 mb-3">🔒</div>
            <h2 class="text-lg font-semibold text-red-800">Access Denied</h2>
            <p class="text-red-700 mt-2">You don't have permission to view procurement requests. Please contact your administrator.</p>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
            </a>
        </div>
        <?php
        $content = ob_get_clean();
        renderPage('Procurement', 'Manage procurement requests and purchasing.', $content);
        exit;
    }
}

// ============================================================
// MAIN PROCUREMENT LISTING
// ============================================================

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(request_ref LIKE ? OR title LIKE ? OR description LIKE ?)";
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

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM procurement_requests $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get procurement requests
$sql = "SELECT pr.*, 
               CONCAT(u.first_name, ' ', u.last_name) as requested_by_name,
               CONCAT(a.first_name, ' ', a.last_name) as approved_by_name,
               s.name as supplier_name
        FROM procurement_requests pr
        LEFT JOIN users u ON pr.requested_by = u.id
        LEFT JOIN users a ON pr.approved_by = a.id
        LEFT JOIN suppliers s ON pr.supplier_id = s.id
        $where
        ORDER BY pr.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$requests = $stmt->get_result();

// Stats
$total_requests = getCount('procurement_requests');
$pending_requests = getCount('procurement_requests', "status IN ('submitted', 'reviewed')");
$approved_requests = getCount('procurement_requests', "status IN ('approved', 'ordered', 'delivered', 'paid')");
$total_cost = getSum('procurement_requests', 'estimated_cost');

// Statuses for filter
$statuses = ['draft', 'submitted', 'reviewed', 'approved', 'rejected', 'ordered', 'delivered', 'paid'];

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('procurement.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('procurement.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('procurement.delete') || $auth->hasPermission('members.delete');
$can_approve = $auth->hasPermission('procurement.approve') || $auth->hasPermission('members.approve');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-cart-shopping"></i> Procurement</h1>
        <p class="text-gray-500 text-sm">Manage procurement requests and purchasing.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/procurement/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-plus-circle"></i> New Request
        </a>
        <?php endif; ?>
        <a href="<?php echo BASE_URL; ?>/suppliers/index.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-truck"></i> Suppliers
        </a>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Requests</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_requests); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Pending</p>
        <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($pending_requests); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Approved/Ordered</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($approved_requests); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Cost</p>
        <p class="text-2xl font-bold text-purple-600">UGX <?php echo number_format($total_cost); ?></p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by ref, title, description..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Status</option>
            <?php foreach ($statuses as $s): ?>
            <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>>
                <?php echo ucfirst($s); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/procurement/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Procurement Cards -->
<?php if ($requests->num_rows === 0): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-cart-shopping text-4xl block mb-2 text-gray-300"></i>
    No procurement requests found.
    <?php if ($can_create): ?>
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/procurement/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
            <i class="fa-solid fa-plus-circle"></i> Create First Request
        </a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <?php while ($req = $requests->fetch_assoc()): ?>
    <div class="bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md transition">
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-mono">
                    <?php echo htmlspecialchars($req['request_ref']); ?>
                </span>
                <?php echo getStatusBadge($req['status']); ?>
            </div>
            <span class="text-xs text-gray-400"><?php echo formatDate($req['created_at'], 'M j, Y'); ?></span>
        </div>
        <h3 class="text-lg font-semibold text-gray-800 mt-2"><?php echo htmlspecialchars($req['title']); ?></h3>
        <p class="text-sm text-gray-600 mt-1 line-clamp-2"><?php echo htmlspecialchars(truncateText($req['description'] ?? '', 80)); ?></p>
        <div class="flex flex-wrap gap-3 mt-2 text-sm text-gray-500">
            <span><i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($req['requested_by_name'] ?? 'N/A'); ?></span>
            <?php if ($req['supplier_name']): ?>
            <span><i class="fa-solid fa-truck"></i> <?php echo htmlspecialchars($req['supplier_name']); ?></span>
            <?php endif; ?>
            <span><i class="fa-solid fa-coins"></i> UGX <?php echo number_format($req['estimated_cost']); ?></span>
            <?php if ($req['delivery_date']): ?>
            <span><i class="fa-regular fa-calendar"></i> <?php echo formatDate($req['delivery_date']); ?></span>
            <?php endif; ?>
        </div>
        <div class="flex gap-2 mt-3 pt-3 border-t border-gray-100">
            <a href="<?php echo BASE_URL; ?>/procurement/view.php?id=<?php echo $req['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                <i class="fa-regular fa-eye"></i> View
            </a>
            <?php if ($can_edit && in_array($req['status'], ['draft', 'submitted'])): ?>
            <a href="<?php echo BASE_URL; ?>/procurement/edit.php?id=<?php echo $req['id']; ?>" class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <?php if ($can_approve && in_array($req['status'], ['submitted', 'reviewed'])): ?>
            <a href="<?php echo BASE_URL; ?>/procurement/approve.php?id=<?php echo $req['id']; ?>" class="text-purple-600 hover:text-purple-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-check-circle"></i> Review
            </a>
            <?php endif; ?>
            <?php if ($can_edit && in_array($req['status'], ['draft', 'submitted'])): ?>
            <a href="<?php echo BASE_URL; ?>/procurement/items.php?request_id=<?php echo $req['id']; ?>" class="text-orange-600 hover:text-orange-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-list"></i> Items
            </a>
            <?php endif; ?>
            <?php if ($can_delete && in_array($req['status'], ['draft', 'submitted'])): ?>
            <a href="#" onclick="confirmDelete(<?php echo $req['id']; ?>)" class="text-red-600 hover:text-red-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-trash-can"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="flex flex-wrap items-center justify-between gap-2 mt-4">
    <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
    <div class="flex gap-1 flex-wrap">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?>
        <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this procurement request? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/procurement/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="request_id" id="deleteRequestId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id) {
    document.getElementById('deleteRequestId').value = id;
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
renderPage('Procurement', 'Manage procurement requests and purchasing.', $content);
?>