<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$contacts = $db->query("SELECT id, organization_name, contact_first_name, contact_last_name FROM contacts WHERE status = 'active' ORDER BY organization_name, contact_first_name");
$projects = $db->query("SELECT id, project_name AS title, project_code FROM projects WHERE status IN ('planning','active') ORDER BY project_name");

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transaction_type = sanitize($_POST['transaction_type'] ?? '');
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $transaction_date = sanitize($_POST['transaction_date'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    $reference_number = sanitize($_POST['reference_number'] ?? '');
    $contact_id = intval($_POST['contact_id'] ?? 0) ?: null;
    $project_id = intval($_POST['project_id'] ?? 0) ?: null;
    $receipt_number = sanitize($_POST['receipt_number'] ?? '');
    $status = sanitize($_POST['status'] ?? 'pending');
    $notes = sanitize($_POST['notes'] ?? '');

    if (empty($transaction_type)) { $errors[] = "Transaction type is required."; }
    if (empty($description)) { $errors[] = "Description is required."; }
    if (empty($amount) || $amount <= 0) { $errors[] = "Amount is required and must be greater than 0."; }
    if (empty($transaction_date)) { $errors[] = "Transaction date is required."; }

    if (empty($errors)) {
        $count_result = $db->query("SELECT COUNT(*) as count FROM transactions WHERE transaction_type = '$transaction_type'");
        $count = $count_result->fetch_assoc()['count'] + 1;
        
        $prefixes = ['donation' => 'DON', 'income' => 'INC', 'expense' => 'EXP', 'grant' => 'GRT', 'transfer' => 'TRF', 'refund' => 'REF', 'other' => 'TRN'];
        $prefix = $prefixes[$transaction_type] ?? 'TRN';
        $transaction_code = $prefix . '-' . date('Y') . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);

        $sql = "INSERT INTO transactions (transaction_code, transaction_type, description, amount, transaction_date, category, payment_method, reference_number, contact_id, project_id, receipt_number, status, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $created_by = $auth->getUserId();
        $stmt->bind_param("sssdssssissssi", $transaction_code, $transaction_type, $description, $amount, $transaction_date, $category, $payment_method, $reference_number, $contact_id, $project_id, $receipt_number, $status, $notes, $created_by);

        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Transaction created successfully.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/finance/view.php?id=' . $db->lastInsertId());
            exit;
        } else { $errors[] = "Error creating transaction: " . $stmt->error; }
    }
}

ob_start();
?>
<div class="mb-6"><div class="flex items-center gap-4"><a href="<?php echo BASE_URL; ?>/finance/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Finance</a></div><h1 class="text-2xl font-bold text-gray-800 mt-2"><i class="fa-solid fa-circle-plus"></i> Add New Transaction</h1></div>
<?php if (!empty($errors)): ?><div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700"><ul class="list-disc list-inside"><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Transaction Type *</label><select name="transaction_type" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Type</option><option value="donation" <?php echo ($_POST['transaction_type'] ?? '') === 'donation' ? 'selected' : ''; ?>>Donation</option><option value="income" <?php echo ($_POST['transaction_type'] ?? '') === 'income' ? 'selected' : ''; ?>>Income</option><option value="expense" <?php echo ($_POST['transaction_type'] ?? '') === 'expense' ? 'selected' : ''; ?>>Expense</option><option value="grant" <?php echo ($_POST['transaction_type'] ?? '') === 'grant' ? 'selected' : ''; ?>>Grant</option><option value="transfer" <?php echo ($_POST['transaction_type'] ?? '') === 'transfer' ? 'selected' : ''; ?>>Transfer</option><option value="refund" <?php echo ($_POST['transaction_type'] ?? '') === 'refund' ? 'selected' : ''; ?>>Refund</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="pending" <?php echo ($_POST['status'] ?? 'pending') === 'pending' ? 'selected' : ''; ?>>Pending</option><option value="completed" <?php echo ($_POST['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option><option value="cancelled" <?php echo ($_POST['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option><option value="refunded" <?php echo ($_POST['status'] ?? '') === 'refunded' ? 'selected' : ''; ?>>Refunded</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Amount *</label><input type="number" step="0.01" name="amount" value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Transaction Date *</label><input type="date" name="transaction_date" value="<?php echo htmlspecialchars($_POST['transaction_date'] ?? ''); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Transaction Details</h3>
<div class="grid grid-cols-1 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Description *</label><textarea name="description" rows="3" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Payment Details</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Category</label><input type="text" name="category" value="<?php echo htmlspecialchars($_POST['category'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label><select name="payment_method" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Method</option><option value="cash" <?php echo ($_POST['payment_method'] ?? '') === 'cash' ? 'selected' : ''; ?>>Cash</option><option value="bank_transfer" <?php echo ($_POST['payment_method'] ?? '') === 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option><option value="mobile_money" <?php echo ($_POST['payment_method'] ?? '') === 'mobile_money' ? 'selected' : ''; ?>>Mobile Money</option><option value="cheque" <?php echo ($_POST['payment_method'] ?? '') === 'cheque' ? 'selected' : ''; ?>>Cheque</option><option value="card" <?php echo ($_POST['payment_method'] ?? '') === 'card' ? 'selected' : ''; ?>>Card</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Reference Number</label><input type="text" name="reference_number" value="<?php echo htmlspecialchars($_POST['reference_number'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Receipt Number</label><input type="text" name="receipt_number" value="<?php echo htmlspecialchars($_POST['receipt_number'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Links</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Contact / Donor</label><select name="contact_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Contact</option><?php while ($contact = $contacts->fetch_assoc()): ?><option value="<?php echo $contact['id']; ?>" <?php echo ($_POST['contact_id'] ?? '') == $contact['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($contact['organization_name'] ?: ($contact['contact_first_name'] . ' ' . $contact['contact_last_name'])); ?></option><?php endwhile; ?></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Project</label><select name="project_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Project</option><?php while ($project = $projects->fetch_assoc()): ?><option value="<?php echo $project['id']; ?>" <?php echo ($_POST['project_id'] ?? '') == $project['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($project['title']); ?></option><?php endwhile; ?></select></div></div>
<div class="mb-6"><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><textarea name="notes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea></div>
<div class="flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save Transaction</button><a href="<?php echo BASE_URL; ?>/finance/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg"><i class="fa-solid fa-times"></i> Cancel</a></div>
</form>
<?php $content = ob_get_clean(); renderPage('Add Transaction', 'Create a new transaction', $content); ?>