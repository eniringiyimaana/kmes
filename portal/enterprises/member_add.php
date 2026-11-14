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

// Get active members not already in this enterprise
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
    CSRF::validateRequest();
    
    $member_id = (int)($_POST['member_id'] ?? 0);
    $role = sanitize($_POST['role'] ?? 'member');
    $contribution = (float)($_POST['contribution'] ?? 0);
    $ownership_percentage = (float)($_POST['ownership_percentage'] ?? 0);
    $join_date = sanitize($_POST['join_date'] ?? date('Y-m-d'));
    
    $errors = [];
    if (!$member_id) $errors[] = 'Please select a member';
    
    if (empty($errors)) {
        $sql = "INSERT INTO enterprise_members (
            enterprise_id, member_id, role, contribution, ownership_percentage, join_date
        ) VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "iisdds",
            $enterprise_id,
            $member_id,
            $role,
            $contribution,
            $ownership_percentage,
            $join_date
        );
        
        if ($stmt->execute()) {
            // Update enterprise capital
            $update_sql = "UPDATE enterprises SET current_capital = current_capital + ? WHERE id = ?";
            $update_stmt = $db->prepare($update_sql);
            $update_stmt->bind_param("di", $contribution, $enterprise_id);
            $update_stmt->execute();
            
            $_SESSION['flash_message'] = "Member added to enterprise successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/enterprises/view.php?id=' . $enterprise_id . '&tab=members');
            exit;
        } else {
            $error = 'Database error: ' . $db->getConnection()->error;
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $enterprise_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Enterprise
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-user-plus"></i> Add Member</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($enterprise['enterprise_number']); ?> - <?php echo htmlspecialchars($enterprise['enterprise_name']); ?></p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($available_members->num_rows === 0): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-lg mb-4">
    <i class="fa-solid fa-info-circle mr-2"></i>
    No available members to add. All active members are already in this enterprise.
</div>
<?php else: ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <?php echo CSRF::getTokenField(); ?>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Select Member *</label>
            <select name="member_id" class="form-control" required>
                <option value="">Select Member</option>
                <?php while ($m = $available_members->fetch_assoc()): ?>
                <option value="<?php echo $m['id']; ?>" <?php echo ((int)($_POST['member_id'] ?? 0)) === $m['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($m['member_name'] . ' (#' . $m['member_number'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Role</label>
            <select name="role" class="form-control">
                <option value="member" <?php echo ($_POST['role'] ?? '') === 'member' ? 'selected' : ''; ?>>Member</option>
                <option value="manager" <?php echo ($_POST['role'] ?? '') === 'manager' ? 'selected' : ''; ?>>Manager</option>
                <option value="supervisor" <?php echo ($_POST['role'] ?? '') === 'supervisor' ? 'selected' : ''; ?>>Supervisor</option>
                <option value="worker" <?php echo ($_POST['role'] ?? '') === 'worker' ? 'selected' : ''; ?>>Worker</option>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Contribution (UGX)</label>
            <input type="number" step="0.01" name="contribution" class="form-control" min="0"
                   value="<?php echo htmlspecialchars($_POST['contribution'] ?? 0); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Ownership Percentage (%)</label>
            <input type="number" step="0.01" name="ownership_percentage" class="form-control" min="0" max="100"
                   value="<?php echo htmlspecialchars($_POST['ownership_percentage'] ?? 0); ?>">
            <p class="text-xs text-gray-500 mt-1">Total ownership should not exceed 100%</p>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Join Date</label>
        <input type="date" name="join_date" class="form-control"
               value="<?php echo htmlspecialchars($_POST['join_date'] ?? date('Y-m-d')); ?>">
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-user-plus"></i> Add Member
        </button>
        <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $enterprise_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Add Member', 'Add a member to enterprise', $content);
?>