<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/impact/index.php');
    exit;
}

$stmt = $db->prepare("SELECT i.*, o.outcome_name FROM indicators i LEFT JOIN outcomes o ON i.outcome_id = o.id WHERE i.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$indicator = $stmt->get_result()->fetch_assoc();

if (!$indicator) {
    $_SESSION['flash_message'] = "Indicator not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/impact/index.php');
    exit;
}

$can_edit = $auth->hasPermission('impact.edit') || $auth->hasPermission('members.edit');

// Get values
$values_stmt = $db->prepare("SELECT * FROM indicator_values WHERE indicator_id = ? ORDER BY value_date DESC LIMIT 20");
$values_stmt->bind_param("i", $id);
$values_stmt->execute();
$values = $values_stmt->get_result();

$achievement = $indicator['target_value'] > 0 ? round(($indicator['actual_value'] / $indicator['target_value']) * 100, 1) : 0;

ob_start(); 
?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/impact/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <div class="flex items-center justify-between mt-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-chart-line"></i> <?php echo htmlspecialchars($indicator['indicator_name']); ?></h1>
            <p class="text-gray-500 text-sm">Code: <?php echo htmlspecialchars($indicator['indicator_code']); ?></p>
        </div>
        <?php if ($can_edit): ?>
        <a href="<?php echo BASE_URL; ?>/impact/edit.php?id=<?php echo $indicator['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="text-center p-4 bg-blue-50 rounded-lg">
            <p class="text-3xl font-bold text-blue-600"><?php echo number_format($indicator['target_value']); ?></p>
            <p class="text-sm text-gray-500">Target</p>
        </div>
        <div class="text-center p-4 bg-green-50 rounded-lg">
            <p class="text-3xl font-bold text-green-600"><?php echo number_format($indicator['actual_value']); ?></p>
            <p class="text-sm text-gray-500">Actual</p>
        </div>
        <div class="text-center p-4 bg-purple-50 rounded-lg">
            <p class="text-3xl font-bold text-purple-600"><?php echo $achievement; ?>%</p>
            <p class="text-sm text-gray-500">Achievement</p>
        </div>
        <div class="text-center p-4 bg-yellow-50 rounded-lg">
            <p class="text-lg font-bold text-yellow-600"><?php echo ucfirst($indicator['frequency']); ?></p>
            <p class="text-sm text-gray-500">Frequency</p>
        </div>
    </div>
    <?php if ($indicator['outcome_name']): ?>
    <div class="mt-4 pt-4 border-t border-gray-200 text-sm">
        <span class="text-gray-500">Linked Outcome:</span> <span class="font-medium"><?php echo htmlspecialchars($indicator['outcome_name']); ?></span>
    </div>
    <?php endif; ?>
</div>

<!-- Values History -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="px-4 py-3 border-b border-gray-200"><h3 class="font-semibold text-gray-800">Value History</h3></div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th><th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Value</th><th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Target</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Notes</th></tr></thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($values->num_rows === 0): ?>
                <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">No values recorded yet.</td></tr>
                <?php else: ?>
                <?php while ($val = $values->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50"><td class="px-4 py-3 text-sm"><?php echo date('M j, Y', strtotime($val['value_date'])); ?></td><td class="px-4 py-3 text-sm text-right font-medium"><?php echo number_format($val['value']); ?></td><td class="px-4 py-3 text-sm text-right"><?php echo number_format($val['target_value']); ?></td><td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($val['notes'] ?? '-'); ?></td></tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('View Indicator', 'Indicator details', $content);
?>