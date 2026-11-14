<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $title = sanitize($_POST['title'] ?? '');
    $resolution_type = sanitize($_POST['resolution_type'] ?? 'operational');
    $description = sanitize($_POST['description'] ?? '');
    $discussion_notes = sanitize($_POST['discussion_notes'] ?? '');
    $effective_date = sanitize($_POST['effective_date'] ?? '');
    $status = sanitize($_POST['status'] ?? 'draft');
    $vote_for = (int)($_POST['vote_for'] ?? 0);
    $vote_against = (int)($_POST['vote_against'] ?? 0);
    $vote_abstain = (int)($_POST['vote_abstain'] ?? 0);
    $decision = sanitize($_POST['decision'] ?? 'approved');

    if (empty($title)) $errors[] = 'Title is required';

    if (empty($errors)) {
        $count_result = $db->query("SELECT COUNT(*) as count FROM resolutions");
        $count = $count_result->fetch_assoc()['count'] + 1;
        $resolution_number = 'RES-' . date('Y') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        
        $stmt = $db->prepare("INSERT INTO resolutions (resolution_number, title, resolution_type, description, discussion_notes, effective_date, status, vote_for, vote_against, vote_abstain, decision, proposed_by, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssiiiiissi", $resolution_number, $title, $resolution_type, $description, $discussion_notes, $effective_date, $status, $vote_for, $vote_against, $vote_abstain, $decision, $user['member_id'] ?? null, $auth->getUserId());
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Resolution created successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/resolutions/index.php');
            exit;
        } else { $errors[] = 'Error creating resolution'; }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
ob_start(); ?>
<div class="mb-6"><a href="<?php echo BASE_URL; ?>/resolutions/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a><h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-plus-circle"></i> New Resolution</h1></div>
<?php if (!empty($errors)): ?><div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Resolution Details</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" required value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Type</label><select name="resolution_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="policy">Policy</option><option value="operational">Operational</option><option value="financial">Financial</option><option value="strategic">Strategic</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Effective Date</label><input type="date" name="effective_date" value="<?php echo htmlspecialchars($_POST['effective_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
        </div>
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Voting</h3>
            <div class="grid grid-cols-3 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">For</label><input type="number" name="vote_for" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Against</label><input type="number" name="vote_against" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Abstain</label><input type="number" name="vote_abstain" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Decision</label><select name="decision" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="deferred">Deferred</option></select></div>
        </div>
    </div>
    <div class="mt-6"><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div>
    <div class="mt-6 flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save</button><a href="<?php echo BASE_URL; ?>/resolutions/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a></div>
</form>
<?php $content = ob_get_clean(); renderPage('New Resolution', 'Create a new resolution', $content); ?>