<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();
$group_id = (int)($_GET['id'] ?? 0);

if (!$group_id) {
    header('Location: ' . BASE_URL . '/savings/groups.php');
    exit;
}

// Get group details
$sql = "SELECT * FROM savings_groups WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $group_id);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();

if (!$group) {
    header('Location: ' . BASE_URL . '/savings/groups.php');
    exit;
}

// Get group members
$members_sql = "SELECT sgm.*, 
                       CONCAT(m.first_name, ' ', m.last_name) as member_name,
                       m.member_number, m.phone
                FROM savings_group_members sgm
                LEFT JOIN members m ON sgm.member_id = m.id
                WHERE sgm.group_id = ?
                ORDER BY sgm.join_date DESC";
$members_stmt = $db->prepare($members_sql);
$members_stmt->bind_param("i", $group_id);
$members_stmt->execute();
$members = $members_stmt->get_result();

$can_create = $auth->hasPermission('savings.deposit') || $auth->hasPermission('members.create');

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/savings/groups.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Groups
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($group['group_name']); ?></h1>
                <?php if ($group['status'] === 'active'): ?>
                <span class="text-sm bg-green-100 text-green-600 px-2 py-1 rounded">Active</span>
                <?php else: ?>
                <span class="text-sm bg-red-100 text-red-600 px-2 py-1 rounded">Inactive</span>
                <?php endif; ?>
            </div>
            <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($group['group_description'] ?? ''); ?></p>
        </div>
        <div class="flex gap-2">
            <?php if ($can_create && $group['status'] === 'active'): ?>
            <a href="<?php echo BASE_URL; ?>/savings/group_add_member.php?group_id=<?php echo $group['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-user-plus"></i> Add Member
            </a>
            <a href="<?php echo BASE_URL; ?>/savings/group_deposit.php?group_id=<?php echo $group['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-plus"></i> Deposit
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Group Stats -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Group Balance</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($group['group_balance']); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Members</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo $members->num_rows; ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Status</p>
        <p class="text-lg font-medium"><?php echo getStatusBadge($group['status']); ?></p>
    </div>
</div>

<!-- Members List -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-700 mb-4">Group Members</h3>
    
    <?php if ($members->num_rows === 0): ?>
    <p class="text-gray-500 text-center py-4">No members in this group yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member #</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Phone</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Contribution</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Joined</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($member = $members->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-800"><?php echo htmlspecialchars($member['member_name'] ?? 'Unknown'); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($member['member_number'] ?? '-'); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($member['phone'] ?? '-'); ?></td>
                    <td class="px-4 py-2 text-sm text-right">UGX <?php echo number_format($member['contribution_amount']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($member['join_date']); ?></td>
                    <td class="px-4 py-2"><?php echo $member['is_active'] ? getStatusBadge('active') : getStatusBadge('inactive'); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Group Details', 'View savings group details', $content);
?>