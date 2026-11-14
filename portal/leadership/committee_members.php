<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('leadership.edit');

$db = Database::getInstance();
$committee_id = (int)($_GET['committee_id'] ?? 0);
$error = '';

if (!$committee_id) {
    header('Location: ' . BASE_URL . '/leadership/committees.php');
    exit;
}

// Get committee info
$committee = $db->query("SELECT id, committee_name FROM committees WHERE id = $committee_id")->fetch_assoc();

if (!$committee) {
    header('Location: ' . BASE_URL . '/leadership/committees.php');
    exit;
}

// Get current members
$current_members = $db->query("
    SELECT cm.*, CONCAT(m.first_name, ' ', m.last_name) as member_name, m.member_number, m.phone
    FROM committee_members cm
    LEFT JOIN members m ON cm.member_id = m.id
    WHERE cm.committee_id = $committee_id AND cm.is_active = 1
    ORDER BY cm.role DESC, m.first_name ASC
");

// Get available members
$available_members = $db->query("
    SELECT id, member_number, CONCAT(first_name, ' ', last_name) as name
    FROM members
    WHERE status = 'active'
    AND id NOT IN (SELECT member_id FROM committee_members WHERE committee_id = $committee_id AND is_active = 1)
    ORDER BY first_name
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $member_id = (int)($_POST['member_id'] ?? 0);
        $role = sanitize($_POST['role'] ?? 'member');
        $start_date = sanitize($_POST['start_date'] ?? date('Y-m-d'));
        $end_date = sanitize($_POST['end_date'] ?? '');
        
        if ($member_id) {
            $stmt = $db->prepare("INSERT INTO committee_members (committee_id, member_id, role, start_date, end_date, created_by) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iisssi", $committee_id, $member_id, $role, $start_date, $end_date, $auth->getUserId());
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Member added to committee successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/leadership/committee_members.php?committee_id=' . $committee_id);
            exit;
        }
    } elseif ($action === 'remove') {
        $member_id = (int)($_POST['member_id'] ?? 0);
        if ($member_id) {
            $stmt = $db->prepare("UPDATE committee_members SET is_active = 0, end_date = CURDATE() WHERE committee_id = ? AND member_id = ?");
            $stmt->bind_param("ii", $committee_id, $member_id);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Member removed from committee.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/leadership/committee_members.php?committee_id=' . $committee_id);
            exit;
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/leadership/committee_view.php?id=<?php echo $committee_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Committee
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-users"></i> Manage Committee Members</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($committee['committee_name']); ?></p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Add Member -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-user-plus"></i> Add Member</h2>
        
        <?php if ($available_members->num_rows === 0): ?>
        <p class="text-gray-500">No available members to add.</p>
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
                        <option value="chair">Chair</option>
                        <option value="vice_chair">Vice Chair</option>
                        <option value="secretary">Secretary</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control">
                <p class="text-xs text-gray-500 mt-1">Leave empty for ongoing</p>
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
        <p class="text-gray-500">No members in this committee yet.</p>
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
                        <td class="px-4 py-2">
                            <?php if ($member['role'] === 'chair'): ?>
                            <span class="text-sm bg-yellow-100 text-yellow-600 px-2 py-0.5 rounded">Chair</span>
                            <?php else: ?>
                            <span class="text-sm text-gray-600"><?php echo ucfirst(htmlspecialchars($member['role'])); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($member['start_date']); ?></td>
                        <td class="px-4 py-2">
                            <form method="POST" onsubmit="return confirm('Remove this member from the committee?')">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="member_id" value="<?php echo $member['member_id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fa-solid fa-trash-can"></i>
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
renderPage('Committee Members', 'Manage committee members', $content);
?>