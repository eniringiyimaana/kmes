<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/donations/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM donations WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$donation = $stmt->get_result()->fetch_assoc();

if (!$donation) {
    $_SESSION['flash_message'] = "Donation not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/donations/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $donation_date = sanitize($_POST['donation_date'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $donation_type = sanitize($_POST['donation_type'] ?? 'cash');
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');
    $reference_number = sanitize($_POST['reference_number'] ?? '');
    $status = sanitize($_POST['status'] ?? 'received');
    $description = sanitize($_POST['description'] ?? '');
    
    if ($amount <= 0) $errors[] = 'Amount must be greater than 0';
    
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE donations SET donation_date=?, amount=?, donation_type=?, payment_method=?, reference_number=?, status=?, description=? WHERE id=?");
        $stmt->bind_param("sdsssssi", $donation_date, $amount, $donation_type, $payment_method, $reference_number, $status, $description, $id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Donation updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/donations/view.php?id=' . $id);
            exit;
        } else {
            $errors[] = 'Error updating donation';
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); 
?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/donations/view.php?id=<?php echo $id; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-pencil"></i> Edit Donation</h1>
</div>
<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Date</label><input type="date" name="donation_date" value="<?php echo htmlspecialchars($donation['donation_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Amount</label><input type="number" step="0.01" name="amount" value="<?php echo htmlspecialchars($donation['amount'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Type</label><select name="donation_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="cash" <?php echo $donation['donation_type']==='cash'?'selected':''; ?>>Cash</option><option value="in_kind" <?php echo $donation['donation_type']==='in_kind'?'selected':''; ?>>In-Kind</option><option value="grant" <?php echo $donation['donation_type']==='grant'?'selected':''; ?>>Grant</option></select></div>
        </div>
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label><select name="payment_method" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="cash" <?php echo $donation['payment_method']==='cash'?'selected':''; ?>>Cash</option><option value="bank_transfer" <?php echo $donation['payment_method']==='bank_transfer'?'selected':''; ?>>Bank Transfer</option><option value="mobile_money" <?php echo $donation['payment_method']==='mobile_money'?'selected':''; ?>>Mobile Money</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Reference #</label><input type="text" name="reference_number" value="<?php echo htmlspecialchars($donation['reference_number'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="received" <?php echo $donation['status']==='received'?'selected':''; ?>>Received</option><option value="pending" <?php echo $donation['status']==='pending'?'selected':''; ?>>Pending</option><option value="acknowledged" <?php echo $donation['status']==='acknowledged'?'selected':''; ?>>Acknowledged</option></select></div>
        </div>
    </div>
    <div class="mt-4"><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($donation['description'] ?? ''); ?></textarea></div>
    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update</button>
        <a href="<?php echo BASE_URL; ?>/donations/view.php?id=<?php echo $id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a>
    </div>
</form>
<?php
$content = ob_get_clean();
renderPage('Edit Donation', 'Edit donation details', $content);
?>