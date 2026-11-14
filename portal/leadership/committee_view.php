<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('leadership.view');

$db = Database::getInstance();
$committee_id = (int)($_GET['id'] ?? 0);

if (!$committee_id) {
    header('Location: ' . BASE_URL . '/leadership/committees.php');
    exit;
}

// Get committee details
$sql = "SELECT c.*,
               CONCAT(m.first_name, ' ', m.last_name) as chairperson_name,
               m.member_number as chairperson_number,
               m.phone as chairperson_phone,
               (SELECT COUNT(*) FROM committee_members WHERE committee_id = c.id AND is_active = 1) as member_count
        FROM committees c
        LEFT JOIN members m ON c.chairperson_id = m.id
        WHERE c.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $committee_id);
$stmt->execute();
$committee = $stmt->get_result()->fetch_assoc();

if (!$committee) {
    header('Location: ' . BASE_URL . '/leadership/committees.php');
    exit;
}

// Get committee members
$members_sql = "SELECT cm.*,
                       CONCAT(m.first_name, ' ', m.last_name) as member_name,
                       m.member_number,
                       m.phone
                FROM committee_members cm
                LEFT JOIN members m ON cm.member_id = m.id
                WHERE cm.committee_id = ? AND cm.is_active = 1
                ORDER BY cm.role DESC, m.first_name ASC";
$members_stmt = $db->prepare($members_sql);
$members_stmt->bind_param("i", $committee_id);
$members_stmt->execute();
$members = $members_stmt->get_result();

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_edit = $auth->hasPermission('leadership.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('leadership.delete') || $auth->hasPermission('members.delete');

$tab = $_GET['tab'] ?? 'details';

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/leadership/committees.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Committees
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Committee Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm bg-blue-100 text-blue-600 px-2 py-1 rounded">
                    <?php echo ucfirst(str_replace('_', ' ', $committee['committee_type'])); ?>
                </span>
                <?php echo $committee['is_active'] ? getStatusBadge('active') : getStatusBadge('inactive'); ?>
                <span class="text-sm text-gray-500"><?php echo $committee['member_count']; ?> members</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($committee['committee_name']); ?></h1>
            <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($committee['description'] ?? ''); ?></p>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <?php if ($committee['chairperson_name']): ?>
                <span><i class="fa-solid fa-user"></i> Chair: <?php echo htmlspecialchars($committee['chairperson_name']); ?></span>
                <?php endif; ?>
                <span><i class="fa-regular fa-calendar"></i> Meetings: <?php echo ucfirst($committee['meeting_frequency']); ?></span>
            </div>
        </div>
        <div class="flex gap-2">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/leadership/committee_edit.php?id=<?php echo $committee['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <a href="<?php echo BASE_URL; ?>/leadership/committee_members.php?committee_id=<?php echo $committee['id']; ?>" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-users"></i> Members
            </a>
            <?php endif; ?>
            <?php if ($can_delete && $committee['member_count'] == 0): ?>
            <a href="#" onclick="confirmDelete(<?php echo $committee['id']; ?>)" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-trash-can"></i> Delete
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Tabs -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="border-b border-gray-200 flex overflow-x-auto">
        <a href="?id=<?php echo $committee['id']; ?>&tab=details" class="tab-btn <?php echo $tab === 'details' ? 'active' : ''; ?>">
            <i class="fa-solid fa-info-circle"></i> Details
        </a>
        <a href="?id=<?php echo $committee['id']; ?>&tab=members" class="tab-btn <?php echo $tab === 'members' ? 'active' : ''; ?>">
            <i class="fa-solid fa-users"></i> Members (<?php echo $members->num_rows; ?>)
        </a>
    </div>
    
    <div class="p-6">
        <!-- Details Tab -->
        <?php if ($tab === 'details'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Committee Information</h3>
                <div class="info-row"><span class="info-label">Name</span><span class="info-value"><?php echo htmlspecialchars($committee['committee_name']); ?></span></div>
                <div class="info-row"><span class="info-label">Key</span><span class="info-value font-mono"><?php echo htmlspecialchars($committee['committee_key']); ?></span></div>
                <div class="info-row"><span class="info-label">Type</span><span class="info-value"><?php echo ucfirst(str_replace('_', ' ', $committee['committee_type'])); ?></span></div>
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo $committee['is_active'] ? getStatusBadge('active') : getStatusBadge('inactive'); ?></span></div>
                <div class="info-row"><span class="info-label">Meeting Frequency</span><span class="info-value"><?php echo ucfirst($committee['meeting_frequency']); ?></span></div>
                <?php if ($committee['chairperson_name']): ?>
                <div class="info-row"><span class="info-label">Chairperson</span><span class="info-value"><?php echo htmlspecialchars($committee['chairperson_name']); ?></span></div>
                <?php endif; ?>
            </div>
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Mandate & Description</h3>
                <?php if ($committee['description']): ?>
                <div class="bg-gray-50 rounded-lg p-4 mb-3">
                    <h4 class="font-medium text-gray-700 mb-1">Description</h4>
                    <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($committee['description'])); ?></p>
                </div>
                <?php endif; ?>
                <?php if ($committee['mandate']): ?>
                <div class="bg-blue-50 rounded-lg p-4">
                    <h4 class="font-medium text-blue-800 mb-1">Mandate / Terms of Reference</h4>
                    <p class="text-blue-700"><?php echo nl2br(htmlspecialchars($committee['mandate'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Members Tab -->
        <?php if ($tab === 'members'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Committee Members</h3>
                <?php if ($can_edit): ?>
                <a href="<?php echo BASE_URL; ?>/leadership/committee_members.php?committee_id=<?php echo $committee['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-user-plus"></i> Manage Members
                </a>
                <?php endif; ?>
            </div>
            
            <?php if ($members->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-4">No members in this committee yet.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member #</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Role</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Joined</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($member = $members->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-800"><?php echo htmlspecialchars($member['member_name']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600">#<?php echo htmlspecialchars($member['member_number']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600">
                                <?php if ($member['role'] === 'chair'): ?>
                                <span class="text-sm bg-yellow-100 text-yellow-600 px-2 py-0.5 rounded">Chair</span>
                                <?php else: ?>
                                <?php echo ucfirst(htmlspecialchars($member['role'])); ?>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($member['start_date']); ?></td>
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

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this committee? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/leadership/committee_delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="committee_id" id="deleteCommitteeId">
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
</style>

<script>
function confirmDelete(id) {
    document.getElementById('deleteCommitteeId').value = id;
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
renderPage('Committee Details', 'View committee details', $content);
?>