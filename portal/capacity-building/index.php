<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'training_programs'");
$table_exists = $table_check && $table_check->num_rows > 0;

// Deletion is a POST action so it can be CSRF protected and permission checked.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    CSRF::validateRequest();
    if (!$auth->hasAnyPermission(['training.delete', 'apprenticeships.delete'])) {
        $auth->requirePermission('training.delete'); // renders the standard 403 page
    }

    $delete_id = (int)($_POST['program_id'] ?? 0);
    $lookup = $db->prepare("SELECT program_code, title FROM training_programs WHERE id = ?");
    $lookup->bind_param("i", $delete_id);
    $lookup->execute();
    $deleted_program = $lookup->get_result()->fetch_assoc();

    if ($deleted_program) {
        $stmt = $db->prepare("DELETE FROM training_programs WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            logCapacityAudit($db, $auth, 'deleted_program', $delete_id, [
                'program_code' => $deleted_program['program_code'],
                'title'        => $deleted_program['title'],
            ]);
            $_SESSION['flash_message'] = "Program deleted successfully.";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = "Error deleting program.";
            $_SESSION['flash_type'] = 'error';
        }
    } else {
        $_SESSION['flash_message'] = "Program not found.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/capacity-building/index.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$program_type = sanitize($_GET['program_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(p.program_code LIKE ? OR p.title LIKE ? OR p.location LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($status) {
    $where_conditions[] = "p.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($program_type) {
    $where_conditions[] = "p.program_type = ?";
    $params[] = $program_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$total = 0;
$total_pages = 0;
$programs = null;
if ($table_exists) {
    $count_sql = "SELECT COUNT(*) as total FROM training_programs p $where";
    $count_stmt = $db->prepare($count_sql);
    if ($params) { $count_stmt->bind_param($types, ...$params); }
    $count_stmt->execute();
    $total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $total_pages = (int)ceil($total / $limit);

    $sql = "SELECT p.*,
            (SELECT COUNT(*) FROM program_participants pp WHERE pp.program_id = p.id) as participant_count
            FROM training_programs p 
            $where 
            ORDER BY p.start_date DESC 
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $programs = $stmt->get_result();
}

$total_programs = 0;
$active_programs = 0;
$completed_programs = 0;
$type_counts = [];

if ($table_exists) {
    $total_programs = getCount('training_programs');
    $active_programs = getCount('training_programs', "status = 'active'");
    $completed_programs = getCount('training_programs', "status = 'completed'");
    
    $type_result = $db->query("SELECT program_type, COUNT(*) as count FROM training_programs GROUP BY program_type");
    while ($row = $type_result->fetch_assoc()) {
        $type_counts[$row['program_type']] = $row['count'];
    }
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('training.create') || $auth->hasPermission('apprenticeships.create');
$can_edit = $auth->hasPermission('training.edit') || $auth->hasPermission('apprenticeships.edit');
$can_delete = $auth->hasPermission('training.delete') || $auth->hasPermission('apprenticeships.delete');

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-graduation-cap"></i> Capacity Building</h1>
            <p class="text-gray-500 text-sm">Manage training, apprenticeships, and skills development</p>
        </div>
        <div class="flex gap-2 flex-wrap">
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/capacity-building/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-plus-circle"></i> Add Program
        </a>
        <?php endif; ?>
        <a href="<?php echo BASE_URL; ?>/capacity-building/skills.php" class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-lightbulb"></i> Skills
        </a>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $flash_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : ($flash_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-blue-50 border border-blue-200 text-blue-700'); ?>">
    <?php echo htmlspecialchars($flash_message); ?>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-graduation-cap text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_programs; ?></p><p class="text-xs text-gray-500">Total</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-play-circle text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $active_programs; ?></p><p class="text-xs text-gray-500">Active</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center"><i class="fa-solid fa-check-circle text-purple-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $completed_programs; ?></p><p class="text-xs text-gray-500">Completed</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center"><i class="fa-solid fa-chalkboard-user text-yellow-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['training'] ?? 0; ?></p><p class="text-xs text-gray-500">Training</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-orange-100 flex items-center justify-center"><i class="fa-solid fa-user-gear text-orange-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['apprenticeship'] ?? 0; ?></p><p class="text-xs text-gray-500">Apprenticeships</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-cyan-100 flex items-center justify-center"><i class="fa-solid fa-handshake text-cyan-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['workshop'] ?? 0; ?></p><p class="text-xs text-gray-500">Workshops</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by code, title, or location..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="program_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <option value="training" <?php echo $program_type === 'training' ? 'selected' : ''; ?>>Training</option>
            <option value="apprenticeship" <?php echo $program_type === 'apprenticeship' ? 'selected' : ''; ?>>Apprenticeship</option>
            <option value="workshop" <?php echo $program_type === 'workshop' ? 'selected' : ''; ?>>Workshop</option>
            <option value="seminar" <?php echo $program_type === 'seminar' ? 'selected' : ''; ?>>Seminar</option>
            <option value="course" <?php echo $program_type === 'course' ? 'selected' : ''; ?>>Course</option>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="planning" <?php echo $status === 'planning' ? 'selected' : ''; ?>>Planning</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/capacity-building/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Programs Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Start Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Participants</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Training programs table not set up yet. Run the migration first.</td></tr>
                <?php elseif (!$programs || $programs->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-graduation-cap text-4xl block mb-2 text-gray-300"></i>No programs found.</td></tr>
                <?php else: ?>
                <?php while ($program = $programs->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($program['program_code']); ?></td>
                    <td class="px-4 py-3">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($program['title']); ?></p>
                            <?php if($program['location']): ?>
                            <p class="text-xs text-gray-400"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($program['location']); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full <?php 
                            echo $program['program_type'] === 'training' ? 'bg-blue-100 text-blue-600' : 
                                ($program['program_type'] === 'apprenticeship' ? 'bg-green-100 text-green-600' : 
                                ($program['program_type'] === 'workshop' ? 'bg-yellow-100 text-yellow-600' : 
                                ($program['program_type'] === 'seminar' ? 'bg-purple-100 text-purple-600' : 
                                ($program['program_type'] === 'course' ? 'bg-red-100 text-red-600' : 'bg-gray-100 text-gray-600')))); 
                        ?>"><?php echo ucfirst($program['program_type']); ?></span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo $program['start_date'] ? date('d M Y', strtotime($program['start_date'])) : '-'; ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo $program['participant_count']; ?> / <?php echo $program['target_participants']; ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $program['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($program['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : ($program['status'] === 'active' ? 'bg-blue-100 text-blue-600' : 'bg-yellow-100 text-yellow-600')); ?>"><?php echo ucfirst($program['status']); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/capacity-building/view.php?id=<?php echo $program['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/capacity-building/edit.php?id=<?php echo $program['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><a href="<?php echo BASE_URL; ?>/capacity-building/participants.php?id=<?php echo $program['id']; ?>" class="text-purple-600 hover:text-purple-800 p-1" title="Participants"><i class="fa-solid fa-users"></i></a><?php endif; ?><?php if ($can_delete): ?><form method="POST" action="<?php echo BASE_URL; ?>/capacity-building/index.php" class="inline" onsubmit="return confirm('Delete this program? Its enrolments will be removed too.');"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="program_id" value="<?php echo $program['id']; ?>"><button type="submit" class="text-red-600 hover:text-red-800 p-1" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($total_pages > 1): ?>
<div class="flex flex-wrap items-center justify-between gap-2 mt-4">
    <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo number_format($total); ?></p>
    <div class="flex gap-1 flex-wrap items-center">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $program_type ? '&program_type=' . urlencode($program_type) : ''; ?>"
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
        <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $program_type ? '&program_type=' . urlencode($program_type) : ''; ?>"
           class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $program_type ? '&program_type=' . urlencode($program_type) : ''; ?>"
           class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Capacity Building', 'Manage all training programs', $content);