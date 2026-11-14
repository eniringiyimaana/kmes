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

if (!$session || $session['status'] !== 'ongoing') {
    $_SESSION['flash_message'] = "Attendance can only be recorded for ongoing sessions.";
    $_SESSION['flash_type'] = 'warning';
    header('Location: ' . BASE_URL . '/training/session_view.php?id=' . $session_id);
    exit;
}

// Get registrations
$registrations_sql = "SELECT tr.*, 
                             CONCAT(m.first_name, ' ', m.last_name) as member_name,
                             m.member_number
                      FROM training_registrations tr
                      JOIN members m ON tr.member_id = m.id
                      WHERE tr.session_id = ?
                      ORDER BY m.first_name ASC";
$registrations_stmt = $db->prepare($registrations_sql);
$registrations_stmt->bind_param("i", $session_id);
$registrations_stmt->execute();
$registrations = $registrations_stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $attendance = $_POST['attendance'] ?? [];
    $assessments = $_POST['assessment'] ?? [];
    $notes = $_POST['notes'] ?? [];
    $complete_session = isset($_POST['complete_session']) ? 1 : 0;
    
    $db->beginTransaction();
    
    try {
        foreach ($attendance as $registration_id => $status) {
            $assessment = $assessments[$registration_id] ?? null;
            $note = $notes[$registration_id] ?? null;
            
            $sql = "UPDATE training_registrations 
                    SET attendance_status = ?, assessment_score = ?, notes = ? 
                    WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("sdsi", $status, $assessment, $note, $registration_id);
            $stmt->execute();
        }
        
        // Mark session as completed if requested
        if ($complete_session) {
            $sql = "UPDATE training_sessions SET status = 'completed' WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("i", $session_id);
            $stmt->execute();
        }
        
        $db->commit();
        
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        
        $_SESSION['flash_message'] = "Attendance recorded successfully!";
        $_SESSION['flash_type'] = 'success';
        
        header('Location: ' . BASE_URL . '/training/session_view.php?id=' . $session_id);
        exit;
        
    } catch (Exception $e) {
        $db->rollback();
        $error = 'Error recording attendance: ' . $e->getMessage();
    }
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
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-clipboard-check"></i> Record Attendance</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($session['course_name']); ?> - <?php echo htmlspecialchars($session['session_code']); ?></p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($registrations->num_rows === 0): ?>
<div class="bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
    <i class="fa-solid fa-users text-4xl block mb-2 text-gray-300"></i>
    No members registered for this session.
</div>
<?php else: ?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Assessment (%)</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php while ($reg = $registrations->fetch_assoc()): ?>
                    <tr>
                        <td class="px-4 py-3">
                            <div>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($reg['member_name']); ?></p>
                                <p class="text-xs text-gray-500">#<?php echo htmlspecialchars($reg['member_number']); ?></p>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <select name="attendance[<?php echo $reg['id']; ?>]" class="form-control w-auto">
                                <option value="registered" <?php echo $reg['attendance_status'] === 'registered' ? 'selected' : ''; ?>>Registered</option>
                                <option value="attended" <?php echo $reg['attendance_status'] === 'attended' ? 'selected' : ''; ?>>Attended</option>
                                <option value="absent" <?php echo $reg['attendance_status'] === 'absent' ? 'selected' : ''; ?>>Absent</option>
                                <option value="completed" <?php echo $reg['attendance_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </td>
                        <td class="px-4 py-3">
                            <input type="number" name="assessment[<?php echo $reg['id']; ?>]" 
                                   class="form-control w-24" min="0" max="100" step="0.5"
                                   value="<?php echo $reg['assessment_score']; ?>">
                        </td>
                        <td class="px-4 py-3">
                            <input type="text" name="notes[<?php echo $reg['id']; ?>]" 
                                   class="form-control" placeholder="Notes"
                                   value="<?php echo htmlspecialchars($reg['notes'] ?? ''); ?>">
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="mt-6 bg-white rounded-lg border border-gray-200 p-4">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="complete_session" value="1">
            <span class="text-sm text-gray-700">Mark session as <strong>Completed</strong> after saving</span>
        </label>
        <p class="text-xs text-gray-500 mt-1">This will change the session status to completed and allow certificate issuance.</p>
    </div>
    
    <div class="flex gap-3 mt-6">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Save Attendance
        </button>
        <a href="<?php echo BASE_URL; ?>/training/session_view.php?id=<?php echo $session_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Record Attendance', 'Record attendance for training session', $content);
?>