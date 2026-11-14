<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('documents.view');

$db = Database::getInstance();

// ============================================================
// GET SEARCH PARAMETERS
// ============================================================
$search = sanitize($_GET['search'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$status = sanitize($_GET['status'] ?? '');
$access_level = sanitize($_GET['access_level'] ?? '');
$date_from = sanitize($_GET['date_from'] ?? '');
$date_to = sanitize($_GET['date_to'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// ============================================================
// BUILD QUERY
// ============================================================
$where_conditions = [];
$params = [];
$types = '';

// Always include search
if ($search) {
    $where_conditions[] = "(d.title LIKE ? OR d.description LIKE ? OR d.document_number LIKE ? OR d.file_name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssss';
}

if ($category) {
    $where_conditions[] = "d.category_id = ?";
    $params[] = $category;
    $types .= 'i';
}

if ($status) {
    $where_conditions[] = "d.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($access_level) {
    $where_conditions[] = "d.access_level = ?";
    $params[] = $access_level;
    $types .= 's';
}

if ($date_from) {
    $where_conditions[] = "DATE(d.uploaded_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if ($date_to) {
    $where_conditions[] = "DATE(d.uploaded_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

// If no search parameters, show message
$has_search = !empty($search) || $category || $status || $access_level || $date_from || $date_to;

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM documents d $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get documents
$sql = "SELECT d.*, dc.category_name,
               CONCAT(u.first_name, ' ', u.last_name) as uploaded_by_name
        FROM documents d
        LEFT JOIN document_categories dc ON d.category_id = dc.id
        LEFT JOIN users u ON d.uploaded_by = u.id
        $where
        ORDER BY d.uploaded_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$documents = $stmt->get_result();

// Get categories for filter
$categories = $db->query("SELECT id, category_name FROM document_categories WHERE is_active = 1 ORDER BY category_name");

// Statuses for filter
$statuses = ['draft', 'published', 'archived'];
$access_levels = ['public', 'protected', 'private'];

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('documents.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('documents.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('documents.delete') || $auth->hasPermission('members.delete');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-magnifying-glass"></i> Document Search</h1>
        <p class="text-gray-500 text-sm">Advanced search for organizational documents</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a href="<?php echo BASE_URL; ?>/documents/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> Back to Documents
        </a>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/documents/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-upload"></i> Upload Document
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Search Form -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <form method="GET" class="space-y-4">
        <div class="form-group">
            <label class="form-label">Search Keywords</label>
            <input type="text" name="search" class="form-control" 
                   value="<?php echo htmlspecialchars($search); ?>"
                   placeholder="Search by title, description, document number, or file name...">
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="form-group">
                <label class="form-label">Category</label>
                <select name="category" class="form-control">
                    <option value="0">All Categories</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $category === (int)$cat['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['category_name']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <?php foreach ($statuses as $s): ?>
                    <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>>
                        <?php echo ucfirst($s); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Access Level</label>
                <select name="access_level" class="form-control">
                    <option value="">All Access Levels</option>
                    <?php foreach ($access_levels as $level): ?>
                    <option value="<?php echo $level; ?>" <?php echo $access_level === $level ? 'selected' : ''; ?>>
                        <?php echo ucfirst($level); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="form-group">
                <label class="form-label">Uploaded From</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Uploaded To</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
        </div>
        
        <div class="flex gap-3">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium flex items-center gap-2">
                <i class="fa-solid fa-magnifying-glass"></i> Search
            </button>
            <a href="<?php echo BASE_URL; ?>/documents/search.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-undo"></i> Reset
            </a>
        </div>
    </form>
</div>

<!-- Search Results -->
<?php if ($has_search): ?>
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
        <h3 class="font-semibold text-gray-700">Search Results</h3>
        <span class="text-sm text-gray-500">Found <?php echo number_format($total); ?> document(s)</span>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Number</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Access</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($documents->num_rows === 0): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-inbox text-4xl block mb-2 text-gray-300"></i>
                        No documents found matching your search criteria.
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($doc = $documents->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-800">
                        <?php echo htmlspecialchars($doc['title']); ?>
                        <?php if ($doc['description']): ?>
                        <p class="text-xs text-gray-400"><?php echo htmlspecialchars(truncateText($doc['description'], 60)); ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($doc['document_number']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($doc['category_name'] ?? '-'); ?></td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full bg-<?php echo $doc['access_level'] === 'public' ? 'green' : ($doc['access_level'] === 'protected' ? 'yellow' : 'red'); ?>-100 text-<?php echo $doc['access_level'] === 'public' ? 'green' : ($doc['access_level'] === 'protected' ? 'yellow' : 'red'); ?>-600">
                            <?php echo ucfirst($doc['access_level']); ?>
                        </span>
                    </td>
                    <td class="px-4 py-3"><?php echo getStatusBadge($doc['status']); ?></td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <a href="<?php echo BASE_URL; ?>/documents/view.php?id=<?php echo $doc['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-regular fa-eye"></i>
                            </a>
                            <?php if ($doc['file_path']): ?>
                            <a href="<?php echo BASE_URL; ?>/documents/download.php?id=<?php echo $doc['id']; ?>" class="text-green-600 hover:text-green-800 text-sm">
                                <i class="fa-solid fa-download"></i>
                            </a>
                            <?php endif; ?>
                            <?php if ($can_edit): ?>
                            <a href="<?php echo BASE_URL; ?>/documents/edit.php?id=<?php echo $doc['id']; ?>" class="text-green-600 hover:text-green-800 text-sm">
                                <i class="fa-solid fa-pencil"></i>
                            </a>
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
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&status=<?php echo urlencode($status); ?>&access_level=<?php echo urlencode($access_level); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>" 
               class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                <i class="fa-solid fa-chevron-left"></i>
            </a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&status=<?php echo urlencode($status); ?>&access_level=<?php echo urlencode($access_level); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&status=<?php echo urlencode($status); ?>&access_level=<?php echo urlencode($access_level); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>" 
               class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                <i class="fa-solid fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php elseif (!$has_search): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-magnifying-glass text-4xl block mb-2 text-gray-300"></i>
    <h3 class="text-lg font-semibold text-gray-600 mb-2">Search for Documents</h3>
    <p class="text-gray-500">Use the search form above to find documents by title, description, category, status, or date range.</p>
</div>
<?php endif; ?>

<style>
.form-group { margin-bottom: 0; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const flashMessages = document.querySelectorAll('.flash-success, .flash-error, .flash-warning, .flash-info');
    flashMessages.forEach(function(msg) {
        setTimeout(function() {
            msg.style.transition = 'opacity 0.5s';
            msg.style.opacity = '0';
            setTimeout(function() { msg.remove(); }, 500);
        }, 5000);
    });
});
</script>

<?php
$content = ob_get_clean();
renderPage('Document Search', 'Advanced search for organizational documents', $content);
?>