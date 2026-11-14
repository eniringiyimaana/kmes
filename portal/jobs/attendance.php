<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('jobs.edit');

$db = Database::getInstance();
$job_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$job_id) {
    header('Location: ' . BASE_URL . '/jobs/index.php');
    exit;
}

// Get job data
$job = $db->query("SELECT * FROM jobs WHERE id = $job_id")->fetch_assoc();
if (!$job || !in_array($job['status'], ['assigned', 'in_progress'])) {
    $_SESSION['flash_message'] = "Attendance can only be recorded for active jobs.";
    $_SESSION['flash_type'] = 'warning';
    header('Location: ' . BASE_URL . '/jobs/view.php?id=' . $job_id);
    exit;
}

// Get assigned members
$members = $db->query("
    SELECT jm.id as assignment_id, m.id as member_id, CONCAT(m.first_name, ' ', m.last_name) as name, m.member_number
    FROM job_members jm
    LEFT JOIN members m ON jm.member_id = m.id
    WHERE jm.job_id = $job_id
");

// Get existing attendance for today
$today = date('Y-m-d');
$attendance = $db->query("SELECT * FROM job_attendance WHERE job_id = $job_id AND attendance_date = '$today'");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $attendance_data = $_POST['attendance'] ?? [];
    $notes = $_POST['notes'] ?? [];
    
    $db->beginTransaction();
    
    try {
        foreach ($attendance_data as $member_id => $status) {
            $note = $notes[$member_id] ?? '';
            
            // Check if record exists
            $check = $db->prepare("SELECT id FROM job_attendance WHERE job_id = ? AND member_id = ? AND attendance_date = ?");
            $check->bind_param("iis", $job_id, $member_id, $today);
            $check->execute();
            
            if ($check->get_result()->num_rows > 0) {
                // Update
                $stmt = $db->prepare("UPDATE job_attendance SET work_status = ?, notes = ? WHERE job_id = ? AND member_id = ? AND attendance_date = ?");
                $stmt->bind_param("ssiis", $status, $note, $job_id, $member_id, $today);
                $stmt->execute();
            } else {
                // Insert
                $stmt = $db->prepare("INSERT INTO job_attendance (job_id, member_id, attendance_date, work_status, notes) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iisss", $job_id, $member_id, $today, $status, $note);
                $stmt->execute();
            }
        }
        
        $db->commit();
        
        $_SESSION['flash_message'] = "Attendance recorded successfully!";
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . BASE_URL . '/jobs/view.php?id=' . $job_id . '&tab=attendance');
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
    <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Job
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-clipboard-check"></i> Record Attendance</h1>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($job['job_number']); ?> - <?php echo formatDate($today); ?></p>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($members->num_rows === 0): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-lg mb-4">
    <i class="fa-solid fa-info-circle mr-2"></i>
    No members assigned to this job. Please assign members first.
</div>
<?php else: ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Notes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php 
                $attendance_map = [];
                while ($a = $attendance->fetch_assoc()) {
                    $attendance_map[$a['member_id']] = $a;
                }
                
                while ($member = $members->fetch_assoc()): 
                    $status = $attendance_map[$member['member_id']]['work_status'] ?? 'present';
                    $note = $attendance_map[$member['member_id']]['notes'] ?? '';
                ?>
                <tr>
                    <td class="px-4 py-2">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($member['name']); ?></p>
                            <p class="text-xs text-gray-500">#<?php echo htmlspecialchars($member['member_number']); ?></p>
                        </div>
                    </td>
                    <td class="px-4 py-2">
                        <select name="attendance[<?php echo $member['member_id']; ?>]" class="form-control w-auto">
                            <option value="present" <?php echo $status === 'present' ? 'selected' : ''; ?>>✅ Present</option>
                            <option value="absent" <?php echo $status === 'absent' ? 'selected' : ''; ?>>❌ Absent</option>
                            <option value="half_day" <?php echo $status === 'half_day' ? 'selected' : ''; ?>>🌗 Half Day</option>
                        </select>
                    </td>
                    <td class="px-4 py-2">
                        <input type="text" name="notes[<?php echo $member['member_id']; ?>]" class="form-control" 
                               placeholder="Notes" value="<?php echo htmlspecialchars($note); ?>">
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Save Attendance
        </button>
        <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo $job_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Record Attendance', 'Record job attendance', $content);
?>