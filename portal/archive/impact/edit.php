<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/impact/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM indicators WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$indicator = $stmt->get_result()->fetch_assoc();

if (!$indicator) {
    $_SESSION['flash_message'] = "Indicator not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/impact/index.php');
    exit;
}

$errors = [];
$outcomes = $db->query("SELECT id, outcome_name FROM outcomes ORDER BY outcome_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $indicator_name = sanitize($_POST['indicator_name'] ?? '');
    $indicator_type = sanitize($_POST['indicator_type'] ?? 'output');
    $target_value = floatval($_POST['target_value'] ?? 0);
    $actual_value = floatval($_POST['actual_value'] ?? 0);
    $outcome_id = intval($_POST['outcome_id'] ?? 0) ?: null;
    $frequency = sanitize($_POST['frequency'] ?? 'quarterly');
    $status = sanitize($_POST['status'] ?? 'active');
    
    if (empty($indicator_name)) $errors[] = 'Name is required';
    
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE indicators SET indicator_name=?, indicator_type=?, target_value=?, actual_value=?, outcome_id=?, frequency=?, status=? WHERE id=?");
        $stmt->bind_param("ssddissi", $indicator_name, $indicator_type, $target_value, $actual_value, $outcome_id, $frequency, $status, $id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Indicator updated!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/impact/view.php?id=' . $id);
            exit;
        } else {
            $errors[] = 'Error updating';
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); 
?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/impact/view.php?id=<?php echo $id; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-pencil"></i> Edit Indicator</h1>
</div>
<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Name *</label><input type="text" name="indicator_name" value="<?php echo htmlspecialchars($indicator['indicator_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Type</label><select name="indicator_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="output" <?php echo $indicator['indicator_type']==='output'?'selected':''; ?>>Output</option><option value="outcome" <?php echo $indicator['indicator_type']==='outcome'?'selected':''; ?>>Outcome</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Frequency</label><select name="frequency" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="monthly" <?php echo $indicator['frequency']==='monthly'?'selected':''; ?>>Monthly</option><option value="quarterly" <?php echo $indicator['frequency']==='quarterly'?'selected':''; ?>>Quarterly</option><option value="annual" <?php echo $indicator['frequency']==='annual'?'selected':''; ?>>Annual</option></select></div>
        </div>
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Target</label><input type="number" step="0.01" name="target_value" value="<?php echo htmlspecialchars($indicator['target_value'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Actual</label><input type="number" step="0.01" name="actual_value" value="<?php echo htmlspecialchars($indicator['actual_value'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="active" <?php echo $indicator['status']==='active'?'selected':''; ?>>Active</option><option value="inactive" <?php echo $indicator['status']==='inactive'?'selected':''; ?>>Inactive</option></select></div>
        </div>
    </div>
    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update</button>
        <a href="<?php echo BASE_URL; ?>/impact/view.php?id=<?php echo $id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a>
    </div>
</form>
<?php
$content = ob_get_clean();
renderPage('Edit Indicator', 'Edit indicator details', $content);
?>