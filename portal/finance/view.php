<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/finance/index.php');
    exit;
}

$stmt = $db->prepare("SELECT t.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name, c.organization_name, c.contact_first_name, c.contact_last_name, p.project_name as project_title, p.project_code FROM transactions t LEFT JOIN users u ON t.created_by = u.id LEFT JOIN contacts c ON t.contact_id = c.id LEFT JOIN projects p ON t.project_id = p.id WHERE t.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();

if (!$transaction) {
    $_SESSION['flash_message'] = "Transaction not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/finance/index.php');
    exit;
}

$can_edit = $auth->hasPermission('finance.edit') || $auth->hasPermission('donations.edit');
$can_delete = $auth->hasPermission('finance.delete') || $auth->hasPermission('donations.delete');

ob_start();
?>
<div class="mb-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="<?php echo BASE_URL; ?>/finance/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Finance</a>
        </div>
        <div class="flex gap-2">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/finance/edit.php?id=<?php echo $transaction['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <a href="<?php echo BASE_URL; ?>/finance/index.php?delete=<?php echo $transaction['id']; ?>" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg" onclick="return confirm('Delete this transaction?');"><i class="fa-solid fa-trash-can"></i> Delete</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Transaction Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex items-start gap-6">
        <div class="w-20 h-20 rounded-full <?php echo in_array($transaction['transaction_type'], ['donation','income','grant']) ? 'bg-green-100' : 'bg-red-100'; ?> flex items-center justify-center flex-shrink-0">
            <i class="fa-solid fa-<?php echo $transaction['transaction_type'] === 'donation' ? 'gift' : ($transaction['transaction_type'] === 'expense' ? 'receipt' : 'money-bill'); ?> <?php echo in_array($transaction['transaction_type'], ['donation','income','grant']) ? 'text-green-600' : 'text-red-600'; ?> text-3xl"></i>
        </div>
        <div class="flex-1">
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($transaction['description'] ?? ''); ?></h1>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $transaction['transaction_type'] === 'donation' ? 'bg-purple-100 text-purple-600' : ($transaction['transaction_type'] === 'income' ? 'bg-green-100 text-green-600' : ($transaction['transaction_type'] === 'expense' ? 'bg-red-100 text-red-600' : 'bg-blue-100 text-blue-600')); ?>"><?php echo ucfirst($transaction['transaction_type']); ?></span>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $transaction['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($transaction['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : 'bg-yellow-100 text-yellow-600'); ?>"><?php echo ucfirst($transaction['status']); ?></span>
            </div>
            <p class="text-gray-500 font-mono text-sm"><?php echo htmlspecialchars($transaction['transaction_code']); ?></p>
            <p class="text-2xl font-bold <?php echo in_array($transaction['transaction_type'], ['donation','income','grant']) ? 'text-green-600' : 'text-red-600'; ?> mt-2">UGX <?php echo number_format($transaction['amount']); ?></p>
            <p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-calendar"></i> <?php echo date('d M Y', strtotime($transaction['transaction_date'])); ?></p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <?php if($transaction['description']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-info-circle"></i> Description</h3>
            <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($transaction['description'])); ?></p>
        </div>
        <?php endif; ?>

        <!-- Payment Details -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-credit-card"></i> Payment Details</h3>
            <div class="grid grid-cols-2 gap-4">
                <?php if($transaction['category']): ?><div><p class="text-sm text-gray-500">Category</p><p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($transaction['category']); ?></p></div><?php endif; ?>
                <?php if($transaction['payment_method']): ?><div><p class="text-sm text-gray-500">Payment Method</p><p class="text-sm font-medium text-gray-800"><?php echo ucfirst(str_replace('_', ' ', $transaction['payment_method'])); ?></p></div><?php endif; ?>
                <?php if($transaction['reference_number']): ?><div><p class="text-sm text-gray-500">Reference Number</p><p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($transaction['reference_number']); ?></p></div><?php endif; ?>
                <?php if($transaction['receipt_number']): ?><div><p class="text-sm text-gray-500">Receipt Number</p><p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($transaction['receipt_number']); ?></p></div><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <!-- Contact -->
        <?php if($transaction['organization_name'] || $transaction['contact_first_name']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-user"></i> Contact / Donor</h3>
            <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($transaction['organization_name'] ?: ($transaction['contact_first_name'] . ' ' . $transaction['contact_last_name'])); ?></p>
        </div>
        <?php endif; ?>

        <!-- Project -->
        <?php if($transaction['project_title']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-folder-tree"></i> Project</h3>
            <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($transaction['project_title']); ?></p>
            <p class="text-xs text-gray-500 font-mono"><?php echo htmlspecialchars($transaction['project_code']); ?></p>
        </div>
        <?php endif; ?>

        <?php if($transaction['notes']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-sticky-note"></i> Notes</h3>
            <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($transaction['notes'])); ?></p>
        </div>
        <?php endif; ?>

        <!-- Meta -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-info"></i> Meta</h3>
            <div class="space-y-2">
                <div class="flex justify-between"><span class="text-sm text-gray-500">Created</span><span class="text-sm text-gray-800"><?php echo date('d M Y', strtotime($transaction['created_at'])); ?></span></div>
                <?php if($transaction['creator_name']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Created By</span><span class="text-sm text-gray-800"><?php echo htmlspecialchars($transaction['creator_name']); ?></span></div><?php endif; ?>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Updated</span><span class="text-sm text-gray-800"><?php echo date('d M Y', strtotime($transaction['updated_at'])); ?></span></div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
// Subtitle: the query selects p.project_name as project_title - there is no
// `title` key on $transaction, which previously raised "Undefined array key".
renderPage('View Transaction', htmlspecialchars($transaction['description'] ?? $transaction['transaction_code']), $content);