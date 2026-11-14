<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('training.edit');

$db = Database::getInstance();
$session_id = (int)($_GET['session_id'] ?? 0);
$error = '';
$success = '';

if (!$session_id) {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

// Get session info
$session_sql = "SELECT ts.*, tc.course_name FROM training_sessions ts 
                JOIN training_courses tc ON ts.course_id = tc.id 
                WHERE ts.id = ?";
$session_stmt = $db->prepare($session_sql);
$session_stmt->bind_param("i", $session_id);
$session_stmt->execute();
$session = $session_stmt->get_result()->fetch_assoc();

if (!$session) {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

// Get available members
$available_sql = "SELECT m.id, m.member_number, 
                         CONCAT(m.first_name, ' ', m.last_name) as member_name,
                         m.phone, m.email
                  FROM members m
                  WHERE m.status = 'active'
                  AND m.id NOT IN (
                      SELECT member_id FROM training_registrations WHERE session_id = ?
                  )
                  ORDER BY m.first_name ASC";
$available_stmt = $db->prepare($available_sql);
$available_stmt->bind_param("i", $session_id);
$available_stmt->execute();
$available_members = $available_stmt->get_result();

// Get already registered
$registered_sql = "SELECT tr.*, 
                          CONCAT(m.first_name, ' ', m.last_name) as member_name
                   FROM training_registrations tr
                   JOIN members m ON tr.member_id = m.id
                   WHERE tr.session_id = ?
                   ORDER BY tr.registration_date DESC";
$registered_stmt = $db->prepare($registered_sql);
$registered_stmt->bind_param("i", $session_id);
$registered_stmt->execute();
$registered_members = $registered_stmt->get_result();

// Handle bulk registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $member_ids = $_POST['member_ids'] ?? [];
    $errors = [];
    $success_count = 0;
    
    if (empty($member_ids)) {
        $error = 'Please select at least one member to register.';
    } else {
        $db->beginTransaction();
        
        try {
            $sql = "INSERT INTO training_registrations (session_id, member_id, registration_date, attendance_status) 
                    VALUES (?, ?, CURDATE(), 'registered')";
            $stmt = $db->prepare($sql);
            
            foreach ($member_ids as $member_id) {
                $stmt->bind_param("ii", $session_id, $member_id);
                $stmt->execute();
                $success_count++;
            }
            
            $db->commit();
            
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            $_SESSION['flash_message'] = "$success_count member(s) registered successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/training/session_view.php?id=' . $session_id);
            exit;
            
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error registering members: ' . $e->getMessage();
        }
    }
}

// Handle single registration via AJAX or direct
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_single'])) {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $member_id = (int)($_POST['member_id'] ?? 0);
    
    if ($member_id) {
        $check_sql = "SELECT id FROM training_registrations WHERE session_id = ? AND member_id = ?";
        $check_stmt = $db->prepare($check_sql);
        $check_stmt->bind_param("ii", $session_id, $member_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows === 0) {
            $sql = "INSERT INTO training_registrations (session_id, member_id, registration_date, attendance_status) 
                    VALUES (?, ?, CURDATE(), 'registered')";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("ii", $session_id, $member_id);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Member registered successfully!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $error = 'Member is already registered.';
        }
    }
    
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header('Location: ' . BASE_URL . '/training/session_view.php?id=' . $session_id);
    exit;
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/training/session_view.php?id=<?php echo $session_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Session
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-user-plus"></i> Register Members</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($session['course_name']); ?> - <?php echo htmlspecialchars($session['session_code']); ?></p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4"><?php echo $success; ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Available Members -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Available Members</h2>
        
        <?php if ($available_members->num_rows === 0): ?>
        <p class="text-gray-500">All active members are already registered for this session.</p>
        <?php else: ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="register" value="1">
            
            <div class="max-h-96 overflow-y-auto border border-gray-200 rounded-lg p-2">
                <?php while ($member = $available_members->fetch_assoc()): ?>
                <label class="flex items-center gap-3 p-2 hover:bg-gray-50 rounded cursor-pointer">
                    <input type="checkbox" name="member_ids[]" value="<?php echo $member['id']; ?>" 
                           class="w-4 h-4 text-blue-600 rounded">
                    <div>
                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($member['member_name']); ?></p>
                        <p class="text-xs text-gray-500">#<?php echo htmlspecialchars($member['member_number']); ?> • <?php echo htmlspecialchars($member['phone']); ?></p>
                    </div>
                </label>
                <?php endwhile; ?>
            </div>
            
            <div class="mt-4 flex gap-3">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                    <i class="fa-solid fa-user-plus"></i> Register Selected
                </button>
                <button type="button" onclick="selectAll()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm">
                    Select All
                </button>
                <button type="button" onclick="deselectAll()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm">
                    Deselect All
                </button>
            </div>
        </form>
        <?php endif; ?>
    </div>
    
    <!-- Already Registered -->
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Already Registered</h2>
        
        <?php if ($registered_members->num_rows === 0): ?>
        <p class="text-gray-500">No members registered yet.</p>
        <?php else: ?>
        <div class="max-h-96 overflow-y-auto">
            <?php while ($reg = $registered_members->fetch_assoc()): ?>
            <div class="flex items-center justify-between p-2 border-b border-gray-100">
                <div>
                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($reg['member_name']); ?></p>
                    <p class="text-xs text-gray-500">Registered: <?php echo formatDate($reg['registration_date']); ?></p>
                </div>
                <?php echo getStatusBadge($reg['attendance_status']); ?>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
        
        <div class="mt-4 pt-4 border-t">
            <p class="text-sm text-gray-500">
                <i class="fa-solid fa-info-circle"></i> Total registered: <?php echo $registered_members->num_rows; ?>
                <?php if ($session['capacity'] > 0): ?>
                / <?php echo $session['capacity']; ?>
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<script>
function selectAll() {
    document.querySelectorAll('input[name="member_ids[]"]').forEach(cb => cb.checked = true);
}
function deselectAll() {
    document.querySelectorAll('input[name="member_ids[]"]').forEach(cb => cb.checked = false);
}
</script>

<?php
$content = ob_get_clean();
renderPage('Register Members', 'Register members for training session', $content);
?>