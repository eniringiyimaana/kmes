<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$errors = [];
$outcomes = $db->query("SELECT id, outcome_name FROM outcomes ORDER BY outcome_name");
$programs = $db->query("SELECT id, program_name FROM programs WHERE status = 'active' ORDER BY program_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $indicator_name = sanitize($_POST['indicator_name'] ?? '');
    $indicator_type = sanitize($_POST['indicator_type'] ?? 'output');
    $unit_of_measure = sanitize($_POST['unit_of_measure'] ?? '');
    $target_value = floatval($_POST['target_value'] ?? 0);
    $outcome_id = intval($_POST['outcome_id'] ?? 0) ?: null;
    $frequency = sanitize($_POST['frequency'] ?? 'quarterly');
    
    if (empty($indicator_name)) $errors[] = 'Indicator name is required';
    
    if (empty($errors)) {
        $count_result = $db->query("SELECT COUNT(*) as count FROM indicators");
        $count = $count_result->fetch_assoc()['count'] + 1;
        $indicator_code = 'IND-' . date('Y') . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
        
        $stmt = $db->prepare("INSERT INTO indicators (indicator_code, indicator_name, indicator_type, unit_of_measure, target_value, outcome_id, frequency, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssdisi", $indicator_code, $indicator_name, $indicator_type, $unit_of_measure, $target_value, $outcome_id, $frequency, $auth->getUserId());
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Indicator created successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/impact/index.php');
            exit;
        } else {
            $errors[] = 'Error creating indicator';
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); 
?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/impact/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-plus-circle"></i> Add Indicator</h1>
</div>
<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Name *</label><input type="text" name="indicator_name" value="<?php echo htmlspecialchars($_POST['indicator_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Type</label><select name="indicator_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="output">Output</option><option value="outcome">Outcome</option><option value="impact">Impact</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Unit</label><input type="text" name="unit_of_measure" value="<?php echo htmlspecialchars($_POST['unit_of_measure'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
        </div>
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Target</label><input type="number" step="0.01" name="target_value" value="<?php echo htmlspecialchars($_POST['target_value'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Outcome</label><select name="outcome_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select</option><?php while ($out = $outcomes->fetch_assoc()): ?><option value="<?php echo $out['id']; ?>"><?php echo htmlspecialchars($out['outcome_name']); ?></option><?php endwhile; ?></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Frequency</label><select name="frequency" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="monthly">Monthly</option><option value="quarterly">Quarterly</option><option value="annual">Annual</option></select></div>
        </div>
    </div>
    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save</button>
        <a href="<?php echo BASE_URL; ?>/impact/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a>
    </div>
</form>
<?php
$content = ob_get_clean();
renderPage('Add Indicator', 'Create a new indicator', $content);
?>