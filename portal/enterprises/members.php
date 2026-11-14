<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('enterprises.edit');

$db = Database::getInstance();
$enterprise_id = (int)($_GET['enterprise_id'] ?? 0);
$error = '';
$success = '';

if (!$enterprise_id) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Get enterprise info
$enterprise_sql = "SELECT id, enterprise_name, enterprise_number FROM enterprises WHERE id = ?";
$enterprise_stmt = $db->prepare($enterprise_sql);
$enterprise_stmt->bind_param("i", $enterprise_id);
$enterprise_stmt->execute();
$enterprise = $enterprise_stmt->get_result()->fetch_assoc();

if (!$enterprise) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Get current members
$current_members_sql = "SELECT em.*, 
                               CONCAT(m.first_name, ' ', m.last_name) as member_name,
                               m.member_number, m.phone
                        FROM enterprise_members em
                        LEFT JOIN members m ON em.member_id = m.id
                        WHERE em.enterprise_id = ? AND em.is_active = 1
                        ORDER BY em.join_date DESC";
$current_members_stmt = $db->prepare($current_members_sql);
$current_members_stmt->bind_param("i", $enterprise_id);
$current_members_stmt->execute();
$current_members = $current_members_stmt->get_result();

// Get available members (not already in this enterprise)
$available_sql = "SELECT m.id, m.member_number, 
                         CONCAT(m.first_name, ' ', m.last_name) as member_name,
                         m.phone
                  FROM members m
                  WHERE m.status = 'active'
                  AND m.id NOT IN (
                      SELECT member_id FROM enterprise_members WHERE enterprise_id = ? AND is_active = 1
                  )
                  ORDER BY m.first_name ASC";
$available_stmt = $db->prepare($available_sql);
$available_stmt->bind_param("i", $enterprise_id);
$available_stmt->execute();
$available_members = $available_stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $member_id = (int)($_POST['member_id'] ?? 0);
        $role = sanitize($_POST['role'] ?? 'member');
        $contribution = (float)($_POST['contribution'] ?? 0);
        $ownership_percentage = (float)($_POST['ownership_percentage'] ?? 0);
        
        if ($member_id) {
            $sql = "INSERT INTO enterprise_members (enterprise_id, member_id, role, contribution, ownership_percentage, join_date) 
                    VALUES (?, ?, ?, ?, ?, CURDATE())";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("iisdd", $enterprise_id, $member_id, $role, $contribution, $ownership_percentage);
            
            if ($stmt->execute()) {
                // Update enterprise current capital
                $update_capital = "UPDATE enterprises SET current_capital = current_capital + ? WHERE id = ?";
                $update_stmt = $db->prepare($update_capital);
                $update_stmt->bind_param("di", $contribution, $enterprise_id);
                $update_stmt->execute();
                
                $_SESSION['flash_message'] = "Member added to enterprise successfully!";
                $_SESSION['flash_type'] = 'success';
                
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . BASE_URL . '/enterprises/members.php?enterprise_id=' . $enterprise_id);
                exit;
            } else {
                $error = 'Error adding member: ' . $db->getConnection()->error;
            }
        } else {
            $error = 'Please select a member';
        }
    } elseif ($action === 'remove') {
        $member_id = (int)($_POST['member_id'] ?? 0);
        
        if ($member_id) {
            // Get contribution to subtract from capital
            $contribution_sql = "SELECT contribution FROM enterprise_members WHERE enterprise_id = ? AND member_id = ?";
            $contribution_stmt = $db->prepare($contribution_sql);
            $contribution_stmt->bind_param("ii", $enterprise_id, $member_id);
            $contribution_stmt->execute();
            $contrib = $contribution_stmt->get_result()->fetch_assoc();
            $contribution_amount = $contrib['contribution'] ?? 0;
            
            $sql = "UPDATE enterprise_members SET is_active = 0 WHERE enterprise_id = ? AND member_id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("ii", $enterprise_id, $member_id);
            
            if ($stmt->execute()) {
                // Update enterprise current capital
                if ($contribution_amount > 0) {
                    $update_capital = "UPDATE enterprises SET current_capital = current_capital - ? WHERE id = ?";
                    $update_stmt = $db->prepare($update_capital);
                    $update_stmt->bind_param("di", $contribution_amount, $enterprise_id);
                    $update_stmt->execute();
                }
                
                $_SESSION['flash_message'] = "Member removed from enterprise.";
                $_SESSION['flash_type'] = 'success';
                
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . BASE_URL . '/enterprises/members.php?enterprise_id=' . $enterprise_id);
                exit;
            } else {
                $error = 'Error removing member: ' . $db->getConnection()->error;
            }
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $enterprise_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Enterprise
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-users"></i> Manage Enterprise Members</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($enterprise['enterprise_number']); ?> - <?php echo htmlspecialchars($enterprise['enterprise_name']); ?></p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Add Member -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-user-plus"></i> Add Member</h2>
        
        <?php if ($available_members->num_rows === 0): ?>
        <p class="text-gray-500">No available members to add. All active members are already in this enterprise.</p>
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
                        <?php echo htmlspecialchars($m['member_name'] . ' (#' . $m['member_number'] . ')'); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control">
                        <option value="member">Member</option>
                        <option value="manager">Manager</option>
                        <option value="supervisor">Supervisor</option>
                        <option value="worker">Worker</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Contribution (UGX)</label>
                    <input type="number" step="0.01" name="contribution" class="form-control" min="0"
                           value="0">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Ownership Percentage (%)</label>
                <input type="number" step="0.01" name="ownership_percentage" class="form-control" min="0" max="100"
                       value="0">
                <p class="text-xs text-gray-500 mt-1">Total ownership across all members should not exceed 100%</p>
            </div>
            
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-user-plus"></i> Add to Enterprise
            </button>
        </form>
        <?php endif; ?>
    </div>
    
    <!-- Current Members -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-users"></i> Current Members (<?php echo $current_members->num_rows; ?>)</h2>
        
        <?php if ($current_members->num_rows === 0): ?>
        <p class="text-gray-500">No members in this enterprise yet.</p>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Role</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Contribution</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Ownership</th>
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
                        <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($member['role']); ?></td>
                        <td class="px-4 py-2 text-sm text-right">UGX <?php echo number_format($member['contribution']); ?></td>
                        <td class="px-4 py-2 text-sm text-right"><?php echo number_format($member['ownership_percentage'], 1); ?>%</td>
                        <td class="px-4 py-2">
                            <form method="POST" onsubmit="return confirm('Remove this member from the enterprise?')">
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

<?php
$content = ob_get_clean();
renderPage('Manage Enterprise Members', 'Add or remove members from enterprise', $content);
?>