<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('apprenticeships.view');

$db = Database::getInstance();
$apprenticeship_id = (int)($_GET['id'] ?? 0);

if (!$apprenticeship_id) {
    header('Location: ' . BASE_URL . '/apprenticeships/index.php');
    exit;
}

// Get apprenticeship details
$sql = "SELECT a.*, 
               CONCAT(app.first_name, ' ', app.last_name) as apprentice_name,
               app.member_number as apprentice_number,
               app.phone as apprentice_phone,
               CONCAT(men.first_name, ' ', men.last_name) as mentor_name,
               s.skill_name,
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name
        FROM apprenticeships a
        LEFT JOIN members app ON a.apprentice_id = app.id
        LEFT JOIN members men ON a.mentor_id = men.id
        LEFT JOIN skills s ON a.skill_id = s.id
        LEFT JOIN users u ON a.created_by = u.id
        WHERE a.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $apprenticeship_id);
$stmt->execute();
$apprenticeship = $stmt->get_result()->fetch_assoc();

if (!$apprenticeship) {
    header('Location: ' . BASE_URL . '/apprenticeships/index.php');
    exit;
}

// Get skill level from member_skills
$level_sql = "SELECT skill_level, years_experience, training_completed, certification, verified 
              FROM member_skills 
              WHERE member_id = ? AND skill_id = ?";
$level_stmt = $db->prepare($level_sql);
$level_stmt->bind_param("ii", $apprenticeship['apprentice_id'], $apprenticeship['skill_id']);
$level_stmt->execute();
$skill_level = $level_stmt->get_result()->fetch_assoc();

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_edit = $auth->hasPermission('apprenticeships.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('apprenticeships.delete') || $auth->hasPermission('members.delete');

$tab = $_GET['tab'] ?? 'details';

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/apprenticeships/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Apprenticeships
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Apprenticeship Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm bg-blue-100 text-blue-600 px-2 py-1 rounded">
                    <?php echo htmlspecialchars($apprenticeship['skill_name'] ?? 'No Skill'); ?>
                </span>
                <?php echo getStatusBadge($apprenticeship['status']); ?>
                <?php if ($can_edit): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>/apprenticeships/update_status.php" class="inline">
                    <?php echo CSRF::getTokenField(); ?>
                    <input type="hidden" name="apprenticeship_id" value="<?php echo $apprenticeship_id; ?>">
                    <select name="status" class="text-xs border border-gray-300 rounded px-2 py-1 bg-white" onchange="this.form.submit()">
                        <option value="active" <?php echo $apprenticeship['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="completed" <?php echo $apprenticeship['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="withdrawn" <?php echo $apprenticeship['status'] === 'withdrawn' ? 'selected' : ''; ?>>Withdrawn</option>
                        <option value="suspended" <?php echo $apprenticeship['status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </form>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($apprenticeship['apprentice_name']); ?></h1>
            <p class="text-gray-500 text-sm">Apprenticeship Program</p>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <span><i class="fa-regular fa-calendar"></i> Start: <?php echo formatDate($apprenticeship['start_date']); ?></span>
                <?php if ($apprenticeship['end_date']): ?>
                <span><i class="fa-regular fa-calendar-check"></i> End: <?php echo formatDate($apprenticeship['end_date']); ?></span>
                <?php endif; ?>
                <?php if ($apprenticeship['organization_name']): ?>
                <span><i class="fa-solid fa-building"></i> <?php echo htmlspecialchars($apprenticeship['organization_name']); ?></span>
                <?php endif; ?>
                <?php if ($apprenticeship['mentor_name']): ?>
                <span><i class="fa-solid fa-user"></i> Mentor: <?php echo htmlspecialchars($apprenticeship['mentor_name']); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/apprenticeships/edit.php?id=<?php echo $apprenticeship_id; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <a href="<?php echo BASE_URL; ?>/apprenticeships/progress.php?id=<?php echo $apprenticeship_id; ?>" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-chart-line"></i> Progress
            </a>
            <a href="<?php echo BASE_URL; ?>/apprenticeships/assessment.php?id=<?php echo $apprenticeship_id; ?>" class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-clipboard-check"></i> Assessment
            </a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <button onclick="confirmDelete(<?php echo $apprenticeship_id; ?>)" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-trash-can"></i> Delete
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Tabs -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="border-b border-gray-200 flex overflow-x-auto">
        <a href="?id=<?php echo $apprenticeship_id; ?>&tab=details" class="tab-btn <?php echo $tab === 'details' ? 'active' : ''; ?>">
            <i class="fa-solid fa-info-circle"></i> Details
        </a>
        <a href="?id=<?php echo $apprenticeship_id; ?>&tab=progress" class="tab-btn <?php echo $tab === 'progress' ? 'active' : ''; ?>">
            <i class="fa-solid fa-chart-line"></i> Progress
        </a>
        <a href="?id=<?php echo $apprenticeship_id; ?>&tab=assessment" class="tab-btn <?php echo $tab === 'assessment' ? 'active' : ''; ?>">
            <i class="fa-solid fa-clipboard-check"></i> Assessment
        </a>
    </div>
    
    <div class="p-6">
        <!-- Details Tab -->
        <?php if ($tab === 'details'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Apprenticeship Information</h3>
                <div class="info-row"><span class="info-label">Apprentice</span><span class="info-value"><?php echo htmlspecialchars($apprenticeship['apprentice_name']); ?></span></div>
                <div class="info-row"><span class="info-label">Member Number</span><span class="info-value">#<?php echo htmlspecialchars($apprenticeship['apprentice_number']); ?></span></div>
                <div class="info-row"><span class="info-label">Phone</span><span class="info-value"><?php echo htmlspecialchars($apprenticeship['apprentice_phone'] ?? '-'); ?></span></div>
                <div class="info-row"><span class="info-label">Skill</span><span class="info-value"><?php echo htmlspecialchars($apprenticeship['skill_name'] ?? 'N/A'); ?></span></div>
                <div class="info-row"><span class="info-label">Skill Level</span><span class="info-value">
                    <?php if ($skill_level): ?>
                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">
                        <?php echo ucfirst($skill_level['skill_level'] ?? 'Not rated'); ?>
                    </span>
                    <?php else: ?>
                    <span class="text-gray-400">Not rated</span>
                    <?php endif; ?>
                </span></div>
                <div class="info-row"><span class="info-label">Mentor</span><span class="info-value"><?php echo htmlspecialchars($apprenticeship['mentor_name'] ?? 'Not assigned'); ?></span></div>
                <div class="info-row"><span class="info-label">Organization</span><span class="info-value"><?php echo htmlspecialchars($apprenticeship['organization_name'] ?? '-'); ?></span></div>
            </div>
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Timeline</h3>
                <div class="info-row"><span class="info-label">Start Date</span><span class="info-value"><?php echo formatDate($apprenticeship['start_date']); ?></span></div>
                <?php if ($apprenticeship['end_date']): ?>
                <div class="info-row"><span class="info-label">End Date</span><span class="info-value"><?php echo formatDate($apprenticeship['end_date']); ?></span></div>
                <?php endif; ?>
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($apprenticeship['status']); ?></span></div>
                <?php if ($apprenticeship['completion_verified']): ?>
                <div class="info-row"><span class="info-label">Completion</span><span class="info-value"><span class="text-green-600">✅ Verified</span></span></div>
                <?php endif; ?>
                <div class="info-row"><span class="info-label">Created</span><span class="info-value"><?php echo formatDate($apprenticeship['created_at'], 'M j, Y g:i A'); ?></span></div>
                <?php if ($apprenticeship['created_by_name']): ?>
                <div class="info-row"><span class="info-label">Created By</span><span class="info-value"><?php echo htmlspecialchars($apprenticeship['created_by_name']); ?></span></div>
                <?php endif; ?>
                <?php if ($apprenticeship['verified_at']): ?>
                <div class="info-row"><span class="info-label">Verified</span><span class="info-value"><?php echo formatDate($apprenticeship['verified_at'], 'M j, Y g:i A'); ?></span></div>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($apprenticeship['attendance_record']): ?>
        <div class="mt-4 p-4 bg-gray-50 rounded-lg">
            <h4 class="font-semibold text-gray-700 mb-1">Attendance Record</h4>
            <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($apprenticeship['attendance_record'])); ?></p>
        </div>
        <?php endif; ?>
        <?php if ($apprenticeship['progress_notes']): ?>
        <div class="mt-4 p-4 bg-blue-50 rounded-lg">
            <h4 class="font-semibold text-gray-700 mb-1">Progress Notes</h4>
            <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($apprenticeship['progress_notes'])); ?></p>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        
        <!-- Progress Tab -->
        <?php if ($tab === 'progress'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Progress Tracking</h3>
                <?php if ($can_edit): ?>
                <a href="<?php echo BASE_URL; ?>/apprenticeships/progress.php?id=<?php echo $apprenticeship_id; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-plus-circle"></i> Update Progress
                </a>
                <?php endif; ?>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4 mb-4">
                <h4 class="font-medium text-gray-700 mb-2">Progress Summary</h4>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <p class="text-gray-500 text-sm">Attendance</p>
                        <p class="text-xl font-bold text-blue-600">
                            <?php 
                            $attendance = $apprenticeship['attendance_record'] ?: 'No records';
                            echo is_numeric($attendance) ? $attendance . '%' : 'N/A';
                            ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm">Skill Level</p>
                        <p class="text-xl font-bold text-green-600">
                            <?php echo ucfirst($skill_level['skill_level'] ?? 'Not rated'); ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm">Status</p>
                        <p class="text-xl font-bold"><?php echo getStatusBadge($apprenticeship['status']); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm">Verified</p>
                        <p class="text-xl font-bold">
                            <?php echo $apprenticeship['completion_verified'] ? '✅ Yes' : '❌ No'; ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <?php
            // Get progress timeline from progress_notes
            $progress_notes = $apprenticeship['progress_notes'] ?? '';
            if ($progress_notes):
            ?>
            <div class="mt-4">
                <h4 class="font-medium text-gray-700 mb-2">Progress Timeline</h4>
                <div class="space-y-2 max-h-80 overflow-y-auto">
                    <?php
                    $entries = explode("\n", $progress_notes);
                    foreach ($entries as $entry):
                        if (trim($entry)):
                    ?>
                    <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                        <div class="w-2 h-2 mt-2 rounded-full bg-blue-600 flex-shrink-0"></div>
                        <div>
                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($entry); ?></p>
                        </div>
                    </div>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Assessment Tab -->
        <?php if ($tab === 'assessment'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Assessment Results</h3>
                <?php if ($can_edit): ?>
                <a href="<?php echo BASE_URL; ?>/apprenticeships/assessment.php?id=<?php echo $apprenticeship_id; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-plus-circle"></i> Add Assessment
                </a>
                <?php endif; ?>
            </div>
            
            <?php
            $assessment = $apprenticeship['assessment_result'] ?? '';
            if ($assessment):
            ?>
            <div class="bg-white border border-gray-200 rounded-lg p-4">
                <div class="prose max-w-none">
                    <?php echo nl2br(htmlspecialchars($assessment)); ?>
                </div>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-center py-4">No assessment results recorded yet.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this apprenticeship? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/apprenticeships/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="apprenticeship_id" id="deleteApprenticeshipId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<style>
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
.tab-btn { padding: 10px 20px; border-bottom: 3px solid transparent; color: #6b7280; font-weight: 500; transition: all 0.2s; }
.tab-btn:hover { color: #374151; background: #f9fafb; }
.tab-btn.active { border-bottom-color: #3b82f6; color: #1e40af; background: #eff6ff; border-radius: 8px 8px 0 0; }
.modal { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none; align-items: center; justify-content: center; }
.modal.active { display: flex; }
.modal-content { background: white; border-radius: 12px; padding: 24px; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<script>
function confirmDelete(id) {
    document.getElementById('deleteApprenticeshipId').value = id;
    document.getElementById('deleteModal').classList.add('active');
}

function closeDelete() {
    document.getElementById('deleteModal').classList.remove('active');
}

document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});
</script>

<?php
$content = ob_get_clean();
renderPage('Apprenticeship Details', 'View apprenticeship details', $content);
?>