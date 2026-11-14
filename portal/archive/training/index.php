<?php
require_once __DIR__ . '/../includes/page_start.php';
// Remove the strict permission check - use login check instead
// $auth->requirePermission('training.view');

$db = Database::getInstance();

// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(tc.course_name LIKE ? OR tc.course_code LIKE ? OR tc.description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "tc.is_active = ?";
    $params[] = $status === 'active' ? 1 : 0;
    $types .= 'i';
}

if ($category) {
    $where_conditions[] = "tc.category = ?";
    $params[] = $category;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM training_courses tc $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Get courses with session stats
$sql = "SELECT tc.*,
               (SELECT COUNT(*) FROM training_sessions WHERE course_id = tc.id) as session_count,
               (SELECT COUNT(*) FROM training_registrations tr 
                JOIN training_sessions ts ON tr.session_id = ts.id 
                WHERE ts.course_id = tc.id AND tr.attendance_status = 'completed') as completed_count
        FROM training_courses tc
        $where
        ORDER BY tc.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$courses = $stmt->get_result();

// Get categories for filter
$categories_sql = "SELECT DISTINCT category FROM training_courses WHERE category IS NOT NULL ORDER BY category";
$categories = $db->query($categories_sql);

// Stats
$total_courses = getCount('training_courses', "is_active = 1");
$total_sessions = getCount('training_sessions', "status != 'cancelled'");
$total_participants = getCount('training_registrations', "attendance_status = 'completed'");
$upcoming_sessions = getCount('training_sessions', "start_date >= CURDATE() AND status = 'scheduled'");

// Check permissions for buttons
$can_create = $auth->hasPermission('training.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('training.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('training.delete');

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-graduation-cap"></i> Training</h1>
            <p class="text-gray-500 text-sm">Manage training courses, sessions, and registrations</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/training/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
            <i class="fa-solid fa-plus-circle"></i> Create Course
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-book"></i> Active Courses</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_courses); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-calendar-check"></i> Upcoming Sessions</p>
        <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($upcoming_sessions); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-user-graduate"></i> Completed</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($total_participants); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm"><i class="fa-solid fa-clock"></i> Total Sessions</p>
        <p class="text-2xl font-bold text-purple-600"><?php echo number_format($total_sessions); ?></p>
    </div>
</div>

<!-- Quick Links to Related Modules -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <a href="<?php echo BASE_URL; ?>/skills/index.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-lightbulb text-2xl text-yellow-600 mb-2 block"></i>
        <span class="text-sm font-medium">Skills</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/certificates/index.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-certificate text-2xl text-green-600 mb-2 block"></i>
        <span class="text-sm font-medium">Certificates</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/apprenticeships/index.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-user-graduate text-2xl text-purple-600 mb-2 block"></i>
        <span class="text-sm font-medium">Apprenticeships</span>
    </a>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search courses..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Status</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
        <select name="category" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Categories</option>
            <?php while ($cat = $categories->fetch_assoc()): ?>
            <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($cat['category']); ?>
            </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/training/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Course Cards -->
<?php if ($courses->num_rows === 0): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-graduation-cap text-4xl block mb-2 text-gray-300"></i>
    No training courses found.
    <?php if ($can_create): ?>
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/training/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
            <i class="fa-solid fa-plus-circle"></i> Create First Course
        </a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php while ($course = $courses->fetch_assoc()): ?>
    <div class="bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md transition">
        <div class="flex items-start justify-between">
            <div class="flex-1">
                <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded"><?php echo htmlspecialchars($course['course_code']); ?></span>
                <?php if ($course['is_active']): ?>
                <span class="text-xs bg-green-100 text-green-600 px-2 py-0.5 rounded ml-1">Active</span>
                <?php else: ?>
                <span class="text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded ml-1">Inactive</span>
                <?php endif; ?>
                <?php if ($course['category']): ?>
                <span class="text-xs bg-blue-100 text-blue-600 px-2 py-0.5 rounded ml-1"><?php echo htmlspecialchars($course['category']); ?></span>
                <?php endif; ?>
            </div>
            <?php if ($can_delete): ?>
            <button onclick="confirmDelete(<?php echo $course['id']; ?>, '<?php echo htmlspecialchars(addslashes($course['course_name'])); ?>')" 
                    class="text-red-500 hover:text-red-700 text-sm transition" title="Delete Course">
                <i class="fa-solid fa-trash-can"></i>
            </button>
            <?php endif; ?>
        </div>
        <h3 class="text-lg font-semibold text-gray-800 mt-2"><?php echo htmlspecialchars($course['course_name']); ?></h3>
        <p class="text-sm text-gray-600 mt-1 line-clamp-2"><?php echo htmlspecialchars(truncateText($course['description'] ?? '', 100)); ?></p>
        <div class="flex items-center gap-4 mt-3 text-sm text-gray-500">
            <span><i class="fa-regular fa-clock"></i> <?php echo $course['duration_hours']; ?> hrs</span>
            <span><i class="fa-regular fa-calendar"></i> <?php echo $course['session_count']; ?> sessions</span>
            <span><i class="fa-solid fa-user-graduate"></i> <?php echo $course['completed_count']; ?> completed</span>
        </div>
        <div class="flex gap-2 mt-3 pt-3 border-t border-gray-100">
            <a href="<?php echo BASE_URL; ?>/training/view.php?id=<?php echo $course['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                <i class="fa-regular fa-eye"></i> View
            </a>
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/training/edit.php?id=<?php echo $course['id']; ?>" class="text-green-600 hover:text-green-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <?php if ($can_create): ?>
            <a href="<?php echo BASE_URL; ?>/training/session_add.php?course_id=<?php echo $course['id']; ?>" class="text-purple-600 hover:text-purple-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-plus-circle"></i> Add Session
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
        <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?>
        <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?>" 
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?>" 
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete Course</h3>
        <p class="text-gray-600 mb-4">
            Are you sure you want to delete the training course "<strong id="deleteCourseName"></strong>"? 
            This action cannot be undone.
        </p>
        <p class="text-yellow-600 mb-4" id="deleteWarning" style="display: none;">
            <i class="fa-solid fa-triangle-exclamation"></i> This course has sessions. They will be deleted as well.
        </p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/training/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="course_id" id="deleteCourseId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition">Delete Course</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    document.getElementById('deleteCourseId').value = id;
    document.getElementById('deleteCourseName').textContent = name;
    document.getElementById('deleteModal').classList.add('active');
}

function closeDelete() {
    document.getElementById('deleteModal').classList.remove('active');
}

// Close modal on outside click
document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});

// Auto-hide flash messages
document.addEventListener('DOMContentLoaded', function() {
    const flashMessages = document.querySelectorAll('.flash-success, .flash-error, .flash-warning, .flash-info');
    flashMessages.forEach(function(msg) {
        setTimeout(function() {
            msg.style.transition = 'opacity 0.5s';
            msg.style.opacity = '0';
            setTimeout(function() { if (msg.parentNode) msg.remove(); }, 500);
        }, 5000);
    });
});
</script>

<style>
.modal { 
    position: fixed; 
    inset: 0; 
    background: rgba(0,0,0,0.5); 
    z-index: 999; 
    display: none; 
    align-items: center; 
    justify-content: center; 
    padding: 20px;
}
.modal.active { display: flex; }
.modal-content { 
    background: white; 
    border-radius: 12px; 
    padding: 24px; 
    max-width: 500px; 
    width: 100%; 
    max-height: 90vh; 
    overflow-y: auto; 
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>

<?php
$content = ob_get_clean();
renderPage('Training', 'Manage training courses, sessions, and registrations', $content);
?>