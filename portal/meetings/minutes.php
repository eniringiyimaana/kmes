<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('meetings.edit');

$db = Database::getInstance();

$meeting_id = (int)($_GET['meeting_id'] ?? 0);
if (!$meeting_id) {
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

$meeting_stmt = $db->prepare("SELECT id, title, meeting_code, minutes, action_items, decisions, resolution_text, resolution_status FROM meetings WHERE id = ?");
$meeting_stmt->bind_param("i", $meeting_id);
$meeting_stmt->execute();
$meeting = $meeting_stmt->get_result()->fetch_assoc();
if (!$meeting) {
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

$error = '';
$allowed_resolution = ['proposed','approved','rejected','pending'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();

    $minutes = sanitize($_POST['minutes'] ?? '');
    $decisions = sanitize($_POST['decisions'] ?? '');
    $action_items_text = sanitize($_POST['action_items'] ?? '');
    $resolution_text = sanitize($_POST['resolution_text'] ?? '');
    $resolution_status = sanitize($_POST['resolution_status'] ?? '');

    $minutes = ($minutes !== '') ? $minutes : null;
    $decisions = ($decisions !== '') ? $decisions : null;
    $action_items_text = ($action_items_text !== '') ? $action_items_text : null;
    $resolution_text = ($resolution_text !== '') ? $resolution_text : null;
    if (!in_array($resolution_status, $allowed_resolution, true)) $resolution_status = null;

    $errors = [];
    if ($minutes === null && $decisions === null && $action_items_text === null && $resolution_text === null) {
        $errors[] = 'Please enter minutes, decisions, action items or a resolution.';
    }

    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE meetings SET minutes = ?, action_items = ?, decisions = ?, resolution_text = ?, resolution_status = ? WHERE id = ?");
        if ($stmt === false) {
            $error = 'Database error: ' . $db->getConnection()->error;
        } else {
            $stmt->bind_param("sssssi", $minutes, $action_items_text, $decisions, $resolution_text, $resolution_status, $meeting_id);
            try {
                if ($stmt->execute()) {
                    $_SESSION['flash_message'] = 'Minutes saved successfully.';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: ' . BASE_URL . '/meetings/view.php?id=' . $meeting_id);
                    exit;
                } else {
                    $error = 'Database error: ' . $stmt->error;
                }
            } catch (mysqli_sql_exception $e) {
                error_log("meetings/minutes save failed: " . $e->getMessage());
                $error = 'Database error: ' . $e->getMessage();
            }
            $stmt->close();
        }
    } else {
        $error = implode('<br>', $errors);
    }
    $meeting['minutes'] = sanitize($_POST['minutes'] ?? '');
    $meeting['decisions'] = sanitize($_POST['decisions'] ?? '');
    $meeting['action_items'] = sanitize($_POST['action_items'] ?? '');
    $meeting['resolution_text'] = sanitize($_POST['resolution_text'] ?? '');
    $meeting['resolution_status'] = sanitize($_POST['resolution_status'] ?? '');
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>

<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/meetings/view.php?id=<?php echo $meeting_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fa-solid fa-file-lines"></i> Meeting Minutes & Decisions
            </h1>
            <p class="text-gray-500 text-sm">
                <?php echo htmlspecialchars($meeting['meeting_code']); ?> - <?php echo htmlspecialchars($meeting['title']); ?>
            </p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<form method="POST" class="space-y-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Minutes</h2>
        
        <div class="form-group">
            <label class="form-label">Minutes</label>
            <textarea name="minutes" rows="6" class="form-control" placeholder="Detailed minutes of discussions..."><?php echo htmlspecialchars($meeting['minutes'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-group">
            <label class="form-label">Decisions</label>
            <textarea name="decisions" rows="4" class="form-control" placeholder="Decisions made..."><?php echo htmlspecialchars($meeting['decisions'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-group">
            <label class="form-label">Action Items (summary text)</label>
            <textarea name="action_items" rows="3" class="form-control" placeholder="Brief summary... For tracked tasks use Action Items page."><?php echo htmlspecialchars($meeting['action_items'] ?? ''); ?></textarea>
            <p class="text-xs text-gray-500 mt-1">For tracked tasks with owners + deadlines, use <a class="text-blue-600 hover:underline" href="<?php echo BASE_URL; ?>/meetings/action_items.php?meeting_id=<?php echo $meeting_id; ?>">Action Items</a>.</p>
        </div>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Resolution</h2>
        <div class="form-group">
            <label class="form-label">Resolution Text</label>
            <textarea name="resolution_text" rows="4" class="form-control" placeholder="Formal resolution wording..."><?php echo htmlspecialchars($meeting['resolution_text'] ?? ''); ?></textarea>
        </div>
        <div class="form-group">
            <label class="form-label">Resolution Status</label>
            <select name="resolution_status" class="form-control">
                <option value="">No resolution</option>
                <?php foreach (['proposed','approved','rejected','pending'] as $rs): ?>
                <option value="<?php echo $rs; ?>" <?php echo (($meeting['resolution_status'] ?? '') === $rs) ? 'selected' : ''; ?>><?php echo ucfirst($rs); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="flex gap-3">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Save Minutes
        </button>
        <a href="<?php echo BASE_URL; ?>/meetings/view.php?id=<?php echo $meeting_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; font-size: 0.95rem; background: white; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Meeting Minutes', 'Minutes for ' . htmlspecialchars($meeting['title']), $content);
?>