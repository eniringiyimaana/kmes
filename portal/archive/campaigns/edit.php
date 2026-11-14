<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/campaigns/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM fundraising_campaigns WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$campaign = $stmt->get_result()->fetch_assoc();

if (!$campaign) {
    $_SESSION['flash_message'] = "Campaign not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/campaigns/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $title = sanitize($_POST['title'] ?? '');
    $campaign_type = sanitize($_POST['campaign_type'] ?? 'general');
    $target_amount = floatval($_POST['target_amount'] ?? 0);
    $raised_amount = floatval($_POST['raised_amount'] ?? 0);
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $status = sanitize($_POST['status'] ?? 'draft');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    
    if (empty($title)) $errors[] = 'Title is required';
    
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE fundraising_campaigns SET title=?, campaign_type=?, target_amount=?, raised_amount=?, start_date=?, end_date=?, description=?, status=?, priority=? WHERE id=?");
        $stmt->bind_param("ssddsssssi", $title, $campaign_type, $target_amount, $raised_amount, $start_date, $end_date, $description, $status, $priority, $id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Campaign updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/campaigns/view.php?id=' . $id);
            exit;
        } else {
            $errors[] = 'Error updating campaign';
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); 
?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/campaigns/view.php?id=<?php echo $id; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-pencil"></i> Edit Campaign</h1>
</div>
<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Campaign Details</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" value="<?php echo htmlspecialchars($campaign['title'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Type</label><select name="campaign_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="general" <?php echo $campaign['campaign_type']==='general'?'selected':''; ?>>General</option><option value="emergency" <?php echo $campaign['campaign_type']==='emergency'?'selected':''; ?>>Emergency</option><option value="project" <?php echo $campaign['campaign_type']==='project'?'selected':''; ?>>Project</option><option value="equipment" <?php echo $campaign['campaign_type']==='equipment'?'selected':''; ?>>Equipment</option><option value="scholarship" <?php echo $campaign['campaign_type']==='scholarship'?'selected':''; ?>>Scholarship</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Priority</label><select name="priority" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="low" <?php echo $campaign['priority']==='low'?'selected':''; ?>>Low</option><option value="medium" <?php echo $campaign['priority']==='medium'?'selected':''; ?>>Medium</option><option value="high" <?php echo $campaign['priority']==='high'?'selected':''; ?>>High</option><option value="urgent" <?php echo $campaign['priority']==='urgent'?'selected':''; ?>>Urgent</option></select></div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Funding</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Target Amount (UGX)</label><input type="number" step="0.01" name="target_amount" value="<?php echo htmlspecialchars($campaign['target_amount'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Raised Amount (UGX)</label><input type="number" step="0.01" name="raised_amount" value="<?php echo htmlspecialchars($campaign['raised_amount'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="draft" <?php echo $campaign['status']==='draft'?'selected':''; ?>>Draft</option><option value="active" <?php echo $campaign['status']==='active'?'selected':''; ?>>Active</option><option value="paused" <?php echo $campaign['status']==='paused'?'selected':''; ?>>Paused</option><option value="completed" <?php echo $campaign['status']==='completed'?'selected':''; ?>>Completed</option><option value="cancelled" <?php echo $campaign['status']==='cancelled'?'selected':''; ?>>Cancelled</option></select></div>
        </div>
    </div>
    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label><input type="date" name="start_date" value="<?php echo htmlspecialchars($campaign['start_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">End Date</label><input type="date" name="end_date" value="<?php echo htmlspecialchars($campaign['end_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
    </div>
    <div class="mt-6"><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($campaign['description'] ?? ''); ?></textarea></div>
    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update</button>
        <a href="<?php echo BASE_URL; ?>/campaigns/view.php?id=<?php echo $id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a>
    </div>
</form>
<?php
$content = ob_get_clean();
renderPage('Edit Campaign', 'Edit campaign details', $content);