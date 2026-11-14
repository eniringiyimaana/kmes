<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('leadership.edit');

$db = Database::getInstance();
$position_id = (int)($_GET['position_id'] ?? 0);
$error = '';

if (!$position_id) {
    header('Location: ' . BASE_URL . '/leadership/positions.php');
    exit;
}

$position = $db->query("SELECT * FROM leadership_positions WHERE id = $position_id")->fetch_assoc();
if (!$position) {
    header('Location: ' . BASE_URL . '/leadership/positions.php');
    exit;
}

// Get current assignment
$current_assignment = $db->query("
    SELECT la.*, CONCAT(m.first_name, ' ', m.last_name) as member_name, m.member_number
    FROM leadership_assignments la
    LEFT JOIN members m ON la.member_id = m.id
    WHERE la.position_id = $position_id AND la.status = 'active'
")->fetch_assoc();

// Get available members (not already assigned to this position)
$available_members = $db->query("
    SELECT id, CONCAT(first_name, ' ', last_name) as name, member_number
    FROM members
    WHERE status = 'active'
    AND id NOT IN (
        SELECT member_id FROM leadership_assignments WHERE position_id = $position_id AND status = 'active'
    )
    ORDER BY first_name
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'assign') {
        $member_id = (int)($_POST['member_id'] ?? 0);
        $start_date = sanitize($_POST['start_date'] ?? date('Y-m-d'));
        $end_date = sanitize($_POST['end_date'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        
        if ($member_id) {
            // End current assignment if exists
            $db->query("UPDATE leadership_assignments SET status = 'ended', end_date = CURDATE() WHERE position_id = $position_id AND status = 'active'");
            
            $stmt = $db->prepare("INSERT INTO leadership_assignments (position_id, member_id, start_date, end_date, status, notes, created_by) 
                                  VALUES (?, ?, ?, ?, 'active', ?, ?)");
            $stmt->bind_param("iisssi", $position_id, $member_id, $start_date, $end_date, $notes, $auth->getUserId());
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Member assigned to position successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/leadership/positions.php');
            exit;
        }
    } elseif ($action === 'remove') {
        $assignment_id = (int)($_POST['assignment_id'] ?? 0);
        if ($assignment_id) {
            $stmt = $db->prepare("UPDATE leadership_assignments SET status = 'ended', end_date = CURDATE() WHERE id = ?");
            $stmt->bind_param("i", $assignment_id);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Member removed from position.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/leadership/positions.php');
            exit;
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/leadership/positions.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Positions
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-user-plus"></i> Assign Member</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($position['position_name']); ?></p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Assign New Member -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Assign New Member</h2>
        
        <?php if ($available_members->num_rows === 0): ?>
        <p class="text-gray-500">No available members to assign.</p>
        <?php else: ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="assign">
            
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
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Notes</label>
                <textarea name="notes" rows="2" class="form-control"></textarea>
            </div>
            
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-user-plus"></i> Assign Member
            </button>
        </form>
        <?php endif; ?>
    </div>
    
    <!-- Current Assignment -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Current Holder</h2>
        
        <?php if ($current_assignment): ?>
        <div class="border border-gray-200 rounded-lg p-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-full bg-blue-600 text-white flex items-center justify-center text-lg font-bold">
                    <?php echo getInitials($current_assignment['member_name'] ?? '', ''); ?>
                </div>
                <div>
                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($current_assignment['member_name']); ?></p>
                    <p class="text-sm text-gray-500">#<?php echo htmlspecialchars($current_assignment['member_number']); ?></p>
                    <p class="text-xs text-gray-400">Since: <?php echo formatDate($current_assignment['start_date']); ?></p>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-gray-100">
                <form method="POST" onsubmit="return confirm('Remove this member from the position?')">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="assignment_id" value="<?php echo $current_assignment['id']; ?>">
                    <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                        <i class="fa-solid fa-user-minus"></i> Remove from Position
                    </button>
                </form>
            </div>
        </div>
        <?php else: ?>
        <p class="text-gray-500">No member currently assigned to this position.</p>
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
renderPage('Assign Leadership Position', 'Assign a member to a leadership position', $content);
?>