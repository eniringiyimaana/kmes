<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $title = sanitize($_POST['title'] ?? '');
    $campaign_type = sanitize($_POST['campaign_type'] ?? 'general');
    $target_amount = (float)($_POST['target_amount'] ?? 0);
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $status = sanitize($_POST['status'] ?? 'draft');

    if (empty($title)) $errors[] = 'Title is required';

    if (empty($errors)) {
        $count_result = $db->query("SELECT COUNT(*) as count FROM fundraising_campaigns");
        $count = $count_result->fetch_assoc()['count'] + 1;
        $campaign_number = 'CMP-' . date('Y') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        
        $stmt = $db->prepare("INSERT INTO fundraising_campaigns (campaign_number, title, campaign_type, target_amount, start_date, end_date, description, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssdssssi", $campaign_number, $title, $campaign_type, $target_amount, $start_date, $end_date, $description, $status, $auth->getUserId());
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Campaign created successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/campaigns/index.php');
            exit;
        } else { $errors[] = 'Error creating campaign'; }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
ob_start(); ?>
<div class="mb-6"><a href="<?php echo BASE_URL; ?>/campaigns/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a><h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-plus-circle"></i> New Campaign</h1></div>
<?php if (!empty($errors)): ?><div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Campaign Details</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" required value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Type</label><select name="campaign_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="general">General</option><option value="emergency">Emergency</option><option value="project">Project</option><option value="equipment">Equipment</option><option value="scholarship">Scholarship</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Target Amount (UGX)</label><input type="number" name="target_amount" value="<?php echo htmlspecialchars($_POST['target_amount'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
        </div>
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Timeline</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label><input type="date" name="start_date" value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">End Date</label><input type="date" name="end_date" value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="draft">Draft</option><option value="active">Active</option></select></div>
        </div>
    </div>
    <div class="mt-6"><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div>
    <div class="mt-6 flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save</button><a href="<?php echo BASE_URL; ?>/campaigns/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a></div>
</form>
<?php $content = ob_get_clean(); renderPage('New Campaign', 'Create a new fundraising campaign', $content); ?>