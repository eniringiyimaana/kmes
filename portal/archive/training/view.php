<?php
require_once __DIR__ . '/../includes/page_start.php';
// Remove strict permission check
// $auth->requirePermission('training.view');

$db = Database::getInstance();
$course_id = (int)($_GET['id'] ?? 0);

if (!$course_id) {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

// Get course details
$sql = "SELECT tc.*, 
               (SELECT COUNT(*) FROM training_sessions WHERE course_id = tc.id) as session_count,
               (SELECT COUNT(*) FROM training_sessions WHERE course_id = tc.id AND status = 'scheduled') as upcoming_count,
               (SELECT COUNT(*) FROM training_sessions WHERE course_id = tc.id AND status = 'ongoing') as ongoing_count,
               (SELECT COUNT(*) FROM training_sessions WHERE course_id = tc.id AND status = 'completed') as completed_count,
               (SELECT COUNT(*) FROM training_registrations tr 
                JOIN training_sessions ts ON tr.session_id = ts.id 
                WHERE ts.course_id = tc.id AND tr.attendance_status = 'completed') as total_completed
        FROM training_courses tc
        WHERE tc.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

// Get sessions
$sessions_sql = "SELECT ts.*, 
                        CONCAT(u.first_name, ' ', u.last_name) as created_by_name,
                        (SELECT COUNT(*) FROM training_registrations WHERE session_id = ts.id) as registered_count
                 FROM training_sessions ts
                 LEFT JOIN users u ON ts.created_by = u.id
                 WHERE ts.course_id = ?
                 ORDER BY ts.start_date DESC";
$sessions_stmt = $db->prepare($sessions_sql);
$sessions_stmt->bind_param("i", $course_id);
$sessions_stmt->execute();
$sessions = $sessions_stmt->get_result();

$tab = $_GET['tab'] ?? 'details';

$can_edit = $auth->hasPermission('training.edit') || $auth->hasPermission('members.edit');
$can_create = $auth->hasPermission('training.create') || $auth->hasPermission('members.create');
$can_delete = $auth->hasPermission('training.delete');

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/training/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Training
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Course Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($course['course_code']); ?></span>
                <?php if ($course['is_active']): ?>
                <span class="text-xs bg-green-100 text-green-600 px-2 py-0.5 rounded">Active</span>
                <?php else: ?>
                <span class="text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded">Inactive</span>
                <?php endif; ?>
                <?php if ($course['category']): ?>
                <span class="text-xs bg-blue-100 text-blue-600 px-2 py-0.5 rounded"><?php echo htmlspecialchars($course['category']); ?></span>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($course['course_name']); ?></h1>
            <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($course['description']); ?></p>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <span><i class="fa-regular fa-clock"></i> <?php echo $course['duration_hours']; ?> hours</span>
                <span><i class="fa-regular fa-calendar"></i> <?php echo $course['session_count']; ?> sessions</span>
                <span><i class="fa-solid fa-user-graduate"></i> <?php echo $course['total_completed']; ?> completed</span>
                <span><i class="fa-regular fa-clock"></i> <?php echo $course['upcoming_count']; ?> upcoming</span>
            </div>
        </div>
        <div class="flex gap-2">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/training/edit.php?id=<?php echo $course['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <?php if ($can_create): ?>
            <a href="<?php echo BASE_URL; ?>/training/session_add.php?course_id=<?php echo $course['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Add Session
            </a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <button onclick="confirmDelete(<?php echo $course['id']; ?>, '<?php echo htmlspecialchars(addslashes($course['course_name'])); ?>')" 
                    class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-trash-can"></i> Delete
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Tabs -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="border-b border-gray-200 flex overflow-x-auto">
        <a href="?id=<?php echo $course['id']; ?>&tab=details" class="tab-btn <?php echo $tab === 'details' ? 'active' : ''; ?>">
            <i class="fa-solid fa-info-circle"></i> Details
        </a>
        <a href="?id=<?php echo $course['id']; ?>&tab=sessions" class="tab-btn <?php echo $tab === 'sessions' ? 'active' : ''; ?>">
            <i class="fa-regular fa-calendar"></i> Sessions (<?php echo $sessions->num_rows; ?>)
        </a>
    </div>
    
    <div class="p-6">
        <?php if ($tab === 'details'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Course Information</h3>
                <div class="info-row"><span class="info-label">Code</span><span class="info-value"><?php echo htmlspecialchars($course['course_code']); ?></span></div>
                <div class="info-row"><span class="info-label">Name</span><span class="info-value"><?php echo htmlspecialchars($course['course_name']); ?></span></div>
                <div class="info-row"><span class="info-label">Category</span><span class="info-value"><?php echo htmlspecialchars($course['category'] ?? '-'); ?></span></div>
                <div class="info-row"><span class="info-label">Duration</span><span class="info-value"><?php echo $course['duration_hours']; ?> hours</span></div>
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo $course['is_active'] ? 'Active' : 'Inactive'; ?></span></div>
                <div class="info-row"><span class="info-label">Created</span><span class="info-value"><?php echo formatDate($course['created_at'], 'M j, Y g:i A'); ?></span></div>
            </div>
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Statistics</h3>
                <div class="info-row"><span class="info-label">Total Sessions</span><span class="info-value"><?php echo $course['session_count']; ?></span></div>
                <div class="info-row"><span class="info-label">Upcoming</span><span class="info-value"><?php echo $course['upcoming_count']; ?></span></div>
                <div class="info-row"><span class="info-label">Ongoing</span><span class="info-value"><?php echo $course['ongoing_count']; ?></span></div>
                <div class="info-row"><span class="info-label">Completed</span><span class="info-value"><?php echo $course['completed_count']; ?></span></div>
                <div class="info-row"><span class="info-label">Total Graduates</span><span class="info-value"><?php echo $course['total_completed']; ?></span></div>
            </div>
        </div>
        <?php if ($course['description']): ?>
        <div class="mt-4 p-4 bg-gray-50 rounded-lg">
            <h4 class="font-semibold text-gray-700 mb-1">Full Description</h4>
            <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($tab === 'sessions'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Training Sessions</h3>
                <?php if ($can_create): ?>
                <a href="<?php echo BASE_URL; ?>/training/session_add.php?course_id=<?php echo $course['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-plus-circle"></i> Add Session
                </a>
                <?php endif; ?>
            </div>
            
            <?php if ($sessions->num_rows === 0): ?>
            <p class="text-gray-500">No sessions created yet.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Session</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Dates</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Location</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Trainer</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Registered</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($session = $sessions->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2 font-mono text-sm"><?php echo htmlspecialchars($session['session_code']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600">
                                <?php echo formatDate($session['start_date']); ?> - <?php echo formatDate($session['end_date']); ?>
                            </td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($session['location'] ?? '-'); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($session['trainer_name'] ?? '-'); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo $session['registered_count']; ?> / <?php echo $session['capacity'] ?: '∞'; ?></td>
                            <td class="px-4 py-2"><?php echo getStatusBadge($session['status']); ?></td>
                            <td class="px-4 py-2">
                                <div class="flex gap-1">
                                    <a href="<?php echo BASE_URL; ?>/training/session_view.php?id=<?php echo $session['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm" title="View">
                                        <i class="fa-regular fa-eye"></i>
                                    </a>
                                    <?php if ($can_delete && $session['registered_count'] == 0): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>/training/session_delete.php" onsubmit="return confirm('Delete this session?')" class="inline">
                                        <?php echo CSRF::getTokenField(); ?>
                                        <input type="hidden" name="session_id" value="<?php echo $session['id']; ?>">
                                        <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                        <button type="submit" class="text-red-500 hover:text-red-700 text-sm" title="Delete Session">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                    <?php elseif ($can_delete && $session['registered_count'] > 0): ?>
                                    <span class="text-gray-400 text-sm cursor-not-allowed" title="Cannot delete - has <?php echo $session['registered_count']; ?> registration(s)">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete Course</h3>
        <p class="text-gray-600 mb-4">
            Are you sure you want to delete the training course "<strong id="deleteCourseName"></strong>"? 
            This action cannot be undone.
        </p>
        <?php if ($sessions->num_rows > 0): ?>
        <p class="text-yellow-600 mb-4">
            <i class="fa-solid fa-triangle-exclamation"></i> This course has <?php echo $sessions->num_rows; ?> session(s). 
            They will be deleted as well.
        </p>
        <?php endif; ?>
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
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 160px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
.tab-btn { padding: 10px 20px; border-bottom: 3px solid transparent; color: #6b7280; font-weight: 500; transition: all 0.2s; }
.tab-btn:hover { color: #374151; background: #f9fafb; }
.tab-btn.active { border-bottom-color: #3b82f6; color: #1e40af; background: #eff6ff; border-radius: 8px 8px 0 0; }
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
</style>

<?php
$content = ob_get_clean();
renderPage('Training Course Details', 'View training course details', $content);
?>