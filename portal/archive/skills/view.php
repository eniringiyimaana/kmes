<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('skills.view');

$db = Database::getInstance();
$skill_id = (int)($_GET['id'] ?? 0);

if (!$skill_id) {
    header('Location: ' . BASE_URL . '/skills/index.php');
    exit;
}

// Get skill details
$sql = "SELECT * FROM skills WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $skill_id);
$stmt->execute();
$skill = $stmt->get_result()->fetch_assoc();

if (!$skill) {
    header('Location: ' . BASE_URL . '/skills/index.php');
    exit;
}

// Get members with this skill
$members_sql = "SELECT ms.*, 
                       CONCAT(m.first_name, ' ', m.last_name) as member_name,
                       m.member_number, m.phone, m.photo
                FROM member_skills ms
                LEFT JOIN members m ON ms.member_id = m.id
                WHERE ms.skill_id = ?
                ORDER BY m.first_name ASC";
$members_stmt = $db->prepare($members_sql);
$members_stmt->bind_param("i", $skill_id);
$members_stmt->execute();
$members = $members_stmt->get_result();

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_edit = $auth->hasPermission('settings.manage');
$can_delete = $auth->hasPermission('settings.manage');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/skills/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Skills
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Skill Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm bg-blue-100 text-blue-600 px-2 py-1 rounded">
                    <?php echo htmlspecialchars($skill['category']); ?>
                </span>
                <?php echo $skill['is_active'] ? '<span class="text-sm bg-green-100 text-green-600 px-2 py-1 rounded">✅ Active</span>' : '<span class="text-sm bg-red-100 text-red-600 px-2 py-1 rounded">❌ Inactive</span>'; ?>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($skill['skill_name']); ?></h1>
            <p class="text-gray-500 text-sm">Category: <?php echo htmlspecialchars($skill['category']); ?></p>
        </div>
        <div class="flex gap-2">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/skills/edit.php?id=<?php echo $skill['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <a href="#" onclick="confirmDelete(<?php echo $skill['id']; ?>)" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-trash-can"></i> Delete
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Members with this Skill -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Members with this Skill (<?php echo $members->num_rows; ?>)</h3>
    
    <?php if ($members->num_rows === 0): ?>
    <p class="text-gray-500 text-center py-4">No members have this skill yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member #</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Level</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Experience</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Verified</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($member = $members->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2">
                        <div class="flex items-center gap-2">
                            <?php if ($member['photo']): ?>
                            <img src="<?php echo BASE_URL . '/' . htmlspecialchars($member['photo']); ?>" class="w-8 h-8 rounded-full object-cover">
                            <?php else: ?>
                            <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold">
                                <?php echo getInitials($member['member_name'] ?? '', ''); ?>
                            </div>
                            <?php endif; ?>
                            <span class="font-medium text-gray-800"><?php echo htmlspecialchars($member['member_name'] ?? 'Unknown'); ?></span>
                        </div>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-600">#<?php echo htmlspecialchars($member['member_number']); ?></td>
                    <td class="px-4 py-2">
                        <span class="px-2 py-1 text-xs rounded-full <?php echo $member['skill_level'] === 'expert' ? 'bg-purple-100 text-purple-800' : ($member['skill_level'] === 'advanced' ? 'bg-blue-100 text-blue-800' : ($member['skill_level'] === 'intermediate' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-600')); ?>">
                            <?php echo ucfirst($member['skill_level']); ?>
                        </span>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo $member['years_experience']; ?> years</td>
                    <td class="px-4 py-2">
                        <?php echo $member['verified'] ? '<span class="text-green-600"><i class="fa-solid fa-check-circle"></i> Verified</span>' : '<span class="text-gray-400">—</span>'; ?>
                    </td>
                    <td class="px-4 py-2">
                        <a href="<?php echo BASE_URL; ?>/members/view.php?id=<?php echo $member['member_id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                            <i class="fa-regular fa-eye"></i> View Member
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this skill? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/skills/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="skill_id" id="deleteSkillId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<style>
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
    document.getElementById('deleteSkillId').value = id;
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
renderPage('Skill Details', 'View skill details and members', $content);
?>