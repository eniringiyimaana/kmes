<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$table_check = $db->query("SHOW TABLES LIKE 'indicators'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM indicators WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Indicator deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting indicator.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/impact/index.php');
    exit;
}

$total_indicators = $table_exists ? getCount('indicators') : 0;
$active_indicators = $table_exists ? getCount('indicators', "status = 'active'") : 0;

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('impact.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('impact.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('impact.delete') || $auth->hasPermission('members.delete');

$indicators = null;
if ($table_exists) {
    $indicators = $db->query("SELECT i.*, o.outcome_name FROM indicators i LEFT JOIN outcomes o ON i.outcome_id = o.id ORDER BY i.created_at DESC LIMIT 50");
}

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-chart-line"></i> Impact Measurement</h1>
            <p class="text-gray-500 text-sm">Track outcomes, indicators, and impact</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/impact/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-plus-circle"></i> Add Indicator</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $flash_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700'; ?>"><?php echo htmlspecialchars($flash_message); ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-chart-line text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_indicators; ?></p><p class="text-xs text-gray-500">Total Indicators</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-check-circle text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $active_indicators; ?></p><p class="text-xs text-gray-500">Active</p></div></div></div>
</div>

<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50"><tr>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Indicator</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Target</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actual</th>
                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Impact tables not set up yet.</td></tr>
                <?php elseif (!$indicators || $indicators->num_rows === 0): ?>
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-chart-line text-4xl block mb-2 text-gray-300"></i>No indicators found.</td></tr>
                <?php else: ?>
                <?php while ($ind = $indicators->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50"><td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($ind['indicator_code']); ?></td><td class="px-4 py-3"><p class="font-medium text-gray-800"><?php echo htmlspecialchars($ind['indicator_name']); ?></p></td><td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $ind['indicator_type'] === 'output' ? 'bg-blue-100 text-blue-600' : 'bg-purple-100 text-purple-600'; ?>"><?php echo ucfirst($ind['indicator_type']); ?></span></td><td class="px-4 py-3 text-sm text-right font-medium"><?php echo number_format($ind['target_value']); ?></td><td class="px-4 py-3 text-sm text-right font-medium text-green-600"><?php echo number_format($ind['actual_value']); ?></td><td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/impact/view.php?id=<?php echo $ind['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/impact/edit.php?id=<?php echo $ind['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><a href="<?php echo BASE_URL; ?>/impact/index.php?delete=<?php echo $ind['id']; ?>" class="text-red-600 hover:text-red-800 p-1" title="Delete" onclick="return confirm('Delete this indicator?');"><i class="fa-solid fa-trash-can"></i></a><?php endif; ?></div></td></tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Impact Measurement', 'Track outcomes, indicators, and impact', $content);
?>