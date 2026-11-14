<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/resolutions/index.php'); exit; }

$stmt = $db->prepare("SELECT * FROM resolutions WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$resolution = $stmt->get_result()->fetch_assoc();

if (!$resolution) { $_SESSION['flash_message'] = "Not found."; $_SESSION['flash_type'] = 'error'; header('Location: ' . BASE_URL . '/resolutions/index.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $title = sanitize($_POST['title'] ?? '');
    $resolution_type = sanitize($_POST['resolution_type'] ?? 'operational');
    $description = sanitize($_POST['description'] ?? '');
    $status = sanitize($_POST['status'] ?? 'draft');
    $vote_for = (int)($_POST['vote_for'] ?? 0);
    $vote_against = (int)($_POST['vote_against'] ?? 0);
    $vote_abstain = (int)($_POST['vote_abstain'] ?? 0);
    $decision = sanitize($_POST['decision'] ?? 'approved');

    if (empty($title)) $errors[] = 'Title is required';
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE resolutions SET title=?, resolution_type=?, description=?, status=?, vote_for=?, vote_against=?, vote_abstain=?, decision=? WHERE id=?");
        $stmt->bind_param("sssssiiii", $title, $resolution_type, $description, $status, $vote_for, $vote_against, $vote_abstain, $decision, $id);
        if ($stmt->execute()) { $_SESSION['flash_message'] = "Updated!"; $_SESSION['flash_type'] = 'success'; header('Location: ' . BASE_URL . '/resolutions/view.php?id=' . $id); exit; }
        else { $errors[] = 'Error updating'; }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
ob_start(); ?>
<div class="mb-6"><a href="<?php echo BASE_URL; ?>/resolutions/view.php?id=<?php echo $id; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a><h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-pencil"></i> Edit Resolution</h1></div>
<?php if (!empty($errors)): ?><div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Details</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" required value="<?php echo htmlspecialchars($resolution['title']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Type</label><select name="resolution_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="policy" <?php echo $resolution['resolution_type']==='policy'?'selected':''; ?>>Policy</option><option value="operational" <?php echo $resolution['resolution_type']==='operational'?'selected':''; ?>>Operational</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="draft" <?php echo $resolution['status']==='draft'?'selected':''; ?>>Draft</option><option value="proposed" <?php echo $resolution['status']==='proposed'?'selected':''; ?>>Proposed</option><option value="approved" <?php echo $resolution['status']==='approved'?'selected':''; ?>>Approved</option></select></div>
        </div>
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Voting</h3>
            <div class="grid grid-cols-3 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">For</label><input type="number" name="vote_for" value="<?php echo $resolution['vote_for']; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Against</label><input type="number" name="vote_against" value="<?php echo $resolution['vote_against']; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Abstain</label><input type="number" name="vote_abstain" value="<?php echo $resolution['vote_abstain']; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Decision</label><select name="decision" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="approved" <?php echo $resolution['decision']==='approved'?'selected':''; ?>>Approved</option><option value="rejected" <?php echo $resolution['decision']==='rejected'?'selected':''; ?>>Rejected</option></select></div>
        </div>
    </div>
    <div class="mt-6"><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($resolution['description'] ?? ''); ?></textarea></div>
    <div class="mt-6 flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update</button><a href="<?php echo BASE_URL; ?>/resolutions/view.php?id=<?php echo $id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a></div>
</form>
<?php $content = ob_get_clean(); renderPage('Edit Resolution', 'Edit resolution details', $content); ?>