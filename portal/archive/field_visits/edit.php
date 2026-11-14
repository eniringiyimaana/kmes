<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/field_visits/index.php'); exit; }

$stmt = $db->prepare("SELECT * FROM field_visits WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$visit = $stmt->get_result()->fetch_assoc();

if (!$visit) { $_SESSION['flash_message'] = "Field visit not found."; $_SESSION['flash_type'] = 'error'; header('Location: ' . BASE_URL . '/field_visits/index.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $title = sanitize($_POST['title'] ?? '');
    $visit_type = sanitize($_POST['visit_type'] ?? 'monitoring');
    $location = sanitize($_POST['location'] ?? '');
    $district = sanitize($_POST['district'] ?? '');
    $visit_date = sanitize($_POST['visit_date'] ?? '');
    $findings = sanitize($_POST['findings'] ?? '');
    $recommendations = sanitize($_POST['recommendations'] ?? '');
    $status = sanitize($_POST['status'] ?? 'planned');

    if (empty($title)) $errors[] = 'Title is required';

    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE field_visits SET title=?, visit_type=?, location=?, district=?, visit_date=?, findings=?, recommendations=?, status=? WHERE id=?");
        $stmt->bind_param("ssssssssi", $title, $visit_type, $location, $district, $visit_date, $findings, $recommendations, $status, $id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Field visit updated!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/field_visits/view.php?id=' . $id);
            exit;
        } else { $errors[] = 'Error updating'; }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
ob_start(); ?>
<div class="mb-6"><a href="<?php echo BASE_URL; ?>/field_visits/view.php?id=<?php echo $id; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a><h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-pencil"></i> Edit Field Visit</h1></div>
<?php if (!empty($errors)): ?><div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Visit Details</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" required value="<?php echo htmlspecialchars($visit['title']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Visit Type</label><select name="visit_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="monitoring" <?php echo $visit['visit_type']==='monitoring'?'selected':''; ?>>Monitoring</option><option value="evaluation" <?php echo $visit['visit_type']==='evaluation'?'selected':''; ?>>Evaluation</option><option value="inspection" <?php echo $visit['visit_type']==='inspection'?'selected':''; ?>>Inspection</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Visit Date</label><input type="date" name="visit_date" value="<?php echo htmlspecialchars($visit['visit_date']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="planned" <?php echo $visit['status']==='planned'?'selected':''; ?>>Planned</option><option value="in_progress" <?php echo $visit['status']==='in_progress'?'selected':''; ?>>In Progress</option><option value="completed" <?php echo $visit['status']==='completed'?'selected':''; ?>>Completed</option></select></div>
        </div>
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Location</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Location</label><input type="text" name="location" value="<?php echo htmlspecialchars($visit['location'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">District</label><input type="text" name="district" value="<?php echo htmlspecialchars($visit['district'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Findings</label><textarea name="findings" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($visit['findings'] ?? ''); ?></textarea></div>
        </div>
    </div>
    <div class="mt-6 flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update</button><a href="<?php echo BASE_URL; ?>/field_visits/view.php?id=<?php echo $id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a></div>
</form>
<?php $content = ob_get_clean(); renderPage('Edit Field Visit', 'Edit field visit details', $content); ?>