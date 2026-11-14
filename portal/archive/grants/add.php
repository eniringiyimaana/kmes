<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$errors = [];

// Get programs and members for dropdowns
$programs = $db->query("SELECT id, program_name FROM programs WHERE status = 'active' ORDER BY program_name");
$members = $db->query("SELECT id, first_name, last_name FROM members ORDER BY first_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $funder_name = sanitize($_POST['funder_name'] ?? '');
    $funder_contact = sanitize($_POST['funder_contact'] ?? '');
    $funder_email = sanitize($_POST['funder_email'] ?? '');
    $funder_website = sanitize($_POST['funder_website'] ?? '');
    $grant_type = sanitize($_POST['grant_type'] ?? 'other');
    $amount_requested = floatval($_POST['amount_requested'] ?? 0);
    $amount_awarded = floatval($_POST['amount_awarded'] ?? 0);
    $currency = sanitize($_POST['currency'] ?? 'UGX');
    $submission_deadline = sanitize($_POST['submission_deadline'] ?? '');
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $duration_months = intval($_POST['duration_months'] ?? 0);
    $program_id = intval($_POST['program_id'] ?? 0) ?: null;
    $manager_id = intval($_POST['manager_id'] ?? 0) ?: null;
    $status = sanitize($_POST['status'] ?? 'researching');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $notes = sanitize($_POST['notes'] ?? '');
    
    if (empty($title)) $errors[] = 'Title is required';
    if (empty($funder_name)) $errors[] = 'Funder name is required';
    
    if (empty($errors)) {
        $count_result = $db->query("SELECT COUNT(*) as count FROM grants");
        $count = $count_result->fetch_assoc()['count'] + 1;
        $grant_number = 'GRN-' . date('Y') . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
        
        $stmt = $db->prepare("INSERT INTO grants (grant_number, title, description, funder_name, funder_contact, funder_email, funder_website, grant_type, amount_requested, amount_awarded, currency, submission_deadline, start_date, end_date, duration_months, program_id, manager_id, status, priority, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssssddsssiissssi", $grant_number, $title, $description, $funder_name, $funder_contact, $funder_email, $funder_website, $grant_type, $amount_requested, $amount_awarded, $currency, $submission_deadline, $start_date, $end_date, $duration_months, $program_id, $manager_id, $status, $priority, $notes, $auth->getUserId());
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Grant created successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/grants/index.php');
            exit;
        } else {
            $errors[] = 'Error creating grant';
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); 
?><div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/grants/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-plus-circle"></i> Add Grant</h1>
</div>
<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Grant Information</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Funder Name *</label><input type="text" name="funder_name" value="<?php echo htmlspecialchars($_POST['funder_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Grant Type</label><select name="grant_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="government">Government</option><option value="foundation">Foundation</option><option value="corporate">Corporate</option><option value="multilateral">Multilateral</option><option value="bilateral">Bilateral</option><option value="other">Other</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Priority</label><select name="priority" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Funding Details</h3>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Amount Requested</label><input type="number" step="0.01" name="amount_requested" value="<?php echo htmlspecialchars($_POST['amount_requested'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Amount Awarded</label><input type="number" step="0.01" name="amount_awarded" value="<?php echo htmlspecialchars($_POST['amount_awarded'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Currency</label><select name="currency" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="UGX">UGX</option><option value="USD">USD</option><option value="EUR">EUR</option><option value="GBP">GBP</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Submission Deadline</label><input type="date" name="submission_deadline" value="<?php echo htmlspecialchars($_POST['submission_deadline'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label><input type="date" name="start_date" value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">End Date</label><input type="date" name="end_date" value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            </div>
        </div>
    </div>
    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Program</label><select name="program_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Program</option><?php while ($prog = $programs->fetch_assoc()): ?><option value="<?php echo $prog['id']; ?>"><?php echo htmlspecialchars($prog['program_name']); ?></option><?php endwhile; ?></select></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Manager</label><select name="manager_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Manager</option><?php while ($mem = $members->fetch_assoc()): ?><option value="<?php echo $mem['id']; ?>"><?php echo htmlspecialchars($mem['first_name'] . ' ' . $mem['last_name']); ?></option><?php endwhile; ?></select></div>
    </div>
    <div class="mt-6"><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><textarea name="notes" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea></div>
    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save</button>
        <a href="<?php echo BASE_URL; ?>/grants/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a>
    </div>
</form>
<?php
$content = ob_get_clean();
renderPage('Add Grant', 'Register a new grant opportunity', $content);
?>
