<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $title = sanitize($_POST['title'] ?? '');
    $visit_type = sanitize($_POST['visit_type'] ?? 'monitoring');
    $location = sanitize($_POST['location'] ?? '');
    $district = sanitize($_POST['district'] ?? '');
    $visit_date = sanitize($_POST['visit_date'] ?? '');
    $purpose = sanitize($_POST['purpose'] ?? '');
    $objective = sanitize($_POST['objective'] ?? '');
    $status = sanitize($_POST['status'] ?? 'planned');

    if (empty($title)) $errors[] = 'Title is required';
    if (empty($visit_date)) $errors[] = 'Visit date is required';

    if (empty($errors)) {
        $count_result = $db->query("SELECT COUNT(*) as count FROM field_visits");
        $count = $count_result->fetch_assoc()['count'] + 1;
        $visit_number = 'FV-' . date('Y') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        
        $stmt = $db->prepare("INSERT INTO field_visits (visit_number, title, visit_type, location, district, visit_date, purpose, objective, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssssi", $visit_number, $title, $visit_type, $location, $district, $visit_date, $purpose, $objective, $status, $auth->getUserId());
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Field visit created successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/field_visits/index.php');
            exit;
        } else { $errors[] = 'Error creating field visit'; }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
ob_start(); ?>
<div class="mb-6"><a href="<?php echo BASE_URL; ?>/field_visits/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a><h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-plus-circle"></i> Schedule Field Visit</h1></div>
<?php if (!empty($errors)): ?><div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Visit Details</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" required value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Visit Type</label><select name="visit_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="monitoring">Monitoring</option><option value="evaluation">Evaluation</option><option value="inspection">Inspection</option><option value="training">Training</option><option value="community_outreach">Community Outreach</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Visit Date *</label><input type="date" name="visit_date" required value="<?php echo htmlspecialchars($_POST['visit_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="planned">Planned</option><option value="in_progress">In Progress</option><option value="completed">Completed</option></select></div>
        </div>
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Location & Purpose</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Location</label><input type="text" name="location" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">District</label><input type="text" name="district" value="<?php echo htmlspecialchars($_POST['district'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Purpose</label><textarea name="purpose" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['purpose'] ?? ''); ?></textarea></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Objective</label><textarea name="objective" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['objective'] ?? ''); ?></textarea></div>
        </div>
    </div>
    <div class="mt-6 flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save</button><a href="<?php echo BASE_URL; ?>/field_visits/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a></div>
</form>
<?php $content = ob_get_clean(); renderPage('New Field Visit', 'Schedule a new field visit', $content); ?>