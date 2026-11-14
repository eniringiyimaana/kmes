<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('teams.edit');

$db = Database::getInstance();
$team_id = (int)($_GET['team_id'] ?? 0);
$error = '';

if (!$team_id) {
    header('Location: ' . BASE_URL . '/teams/index.php');
    exit;
}

// Get team info
$team = $db->query("SELECT id, team_name FROM teams WHERE id = $team_id")->fetch_assoc();

if (!$team) {
    header('Location: ' . BASE_URL . '/teams/index.php');
    exit;
}

// Get current team members
$current_members = $db->query("
    SELECT tm.*, CONCAT(m.first_name, ' ', m.last_name) as member_name, m.member_number
    FROM team_members tm
    LEFT JOIN members m ON tm.member_id = m.id
    WHERE tm.team_id = $team_id AND tm.is_active = 1
    ORDER BY tm.join_date DESC
");

// Get available members (not in this team)
$available_members = $db->query("
    SELECT id, member_number, CONCAT(first_name, ' ', last_name) as name
    FROM members
    WHERE status = 'active'
    AND id NOT IN (SELECT member_id FROM team_members WHERE team_id = $team_id AND is_active = 1)
    ORDER BY first_name
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $member_id = (int)($_POST['member_id'] ?? 0);
        $role = sanitize($_POST['role'] ?? 'member');
        $join_date = sanitize($_POST['join_date'] ?? date('Y-m-d'));
        
        if ($member_id) {
            $stmt = $db->prepare("INSERT INTO team_members (team_id, member_id, role, join_date) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiss", $team_id, $member_id, $role, $join_date);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Member added to team successfully!";
            $_SESSION['flash_type'] = 'success';
        }
    } elseif ($action === 'remove') {
        $member_id = (int)($_POST['member_id'] ?? 0);
        
        if ($member_id) {
            $stmt = $db->prepare("UPDATE team_members SET is_active = 0 WHERE team_id = ? AND member_id = ?");
            $stmt->bind_param("ii", $team_id, $member_id);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Member removed from team.";
            $_SESSION['flash_type'] = 'success';
        }
    }
    
    header('Location: ' . BASE_URL . '/teams/members.php?team_id=' . $team_id);
    exit;
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/teams/view.php?id=<?php echo $team_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Team
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-users"></i> Manage Team Members</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($team['team_name']); ?></p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Add Member -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-user-plus"></i> Add Member</h2>
        
        <?php if ($available_members->num_rows === 0): ?>
        <p class="text-gray-500">No available members to add. All active members are already in this team.</p>
        <?php else: ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label class="form-label">Select Member</label>
                <select name="member_id" class="form-control" required>
                    <option value="">Select Member</option>
                    <?php while ($m = $available_members->fetch_assoc()): ?>
                    <option value="<?php echo $m['id']; ?>">
                        <?php echo htmlspecialchars($m['name'] . ' (#' . $m['member_number'] . ')'); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control">
                        <option value="member">Member</option>
                        <option value="leader">Leader</option>
                        <option value="supervisor">Supervisor</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Join Date</label>
                    <input type="date" name="join_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>
            
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-user-plus"></i> Add Member
            </button>
        </form>
        <?php endif; ?>
    </div>
    
    <!-- Current Members -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-users"></i> Current Members (<?php echo $current_members->num_rows; ?>)</h2>
        
        <?php if ($current_members->num_rows === 0): ?>
        <p class="text-gray-500">No members in this team yet.</p>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Role</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Joined</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php while ($member = $current_members->fetch_assoc()): ?>
                    <tr>
                        <td class="px-4 py-2">
                            <div>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($member['member_name']); ?></p>
                                <p class="text-xs text-gray-500">#<?php echo htmlspecialchars($member['member_number']); ?></p>
                            </div>
                        </td>
                        <td class="px-4 py-2 text-sm text-gray-600"><?php echo ucfirst(htmlspecialchars($member['role'])); ?></td>
                        <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($member['join_date']); ?></td>
                        <td class="px-4 py-2">
                            <form method="POST" onsubmit="return confirm('Remove this member from the team?')">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="member_id" value="<?php echo $member['member_id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fa-solid fa-trash-can"></i> Remove
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
</style>

<?php
$content = ob_get_clean();
renderPage('Manage Team Members', 'Add or remove team members', $content);
?>