<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$errors = [];

// Donors live in the unified contacts registry (contact_type = 'donor').
// Falls back to every active contact so a donation can still be recorded
// while the donor list is being populated in Contacts.
$donors = getContactOptions(['donor']);
if (!$donors || $donors->num_rows === 0) {
    $donors = getContactOptions();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    // The picker below submits a contacts.id.
    $contact_id = intval($_POST['donor_id'] ?? 0);
    $donation_date = sanitize($_POST['donation_date'] ?? date('Y-m-d'));
    $amount = floatval($_POST['amount'] ?? 0);
    $donation_type = sanitize($_POST['donation_type'] ?? 'cash');
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');
    $reference_number = sanitize($_POST['reference_number'] ?? '');
    $status = sanitize($_POST['status'] ?? 'received');
    $description = sanitize($_POST['description'] ?? '');
    
    if (!$contact_id) $errors[] = 'Donor is required';
    if ($amount <= 0) $errors[] = 'Amount must be greater than 0';
    
    if (empty($errors)) {
        $count_result = $db->query("SELECT COUNT(*) as count FROM donations");
        $count = $count_result->fetch_assoc()['count'] + 1;
        $donation_number = 'DON-' . date('Y') . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
        
        // donor_id stays NULL (the archived `donors` table is empty); the
        // donation links to the contact instead.
        $stmt = $db->prepare("INSERT INTO donations (donation_number, contact_id, donation_date, amount, donation_type, payment_method, reference_number, status, description, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        // bind_param takes variables by reference - never inline calls.
        $created_by = $auth->getUserId();
        $stmt->bind_param("sisdsssssi", $donation_number, $contact_id, $donation_date, $amount, $donation_type, $payment_method, $reference_number, $status, $description, $created_by);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Donation recorded successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/donations/index.php');
            exit;
        } else {
            $errors[] = 'Error recording donation';
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); 
?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/donations/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-plus-circle"></i> Record Donation</h1>
</div>
<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Donor *</label><select name="donor_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Donor</option><?php while ($d = $donors->fetch_assoc()): ?><option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars(contactDisplayName($d)); ?></option><?php endwhile; ?></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Date *</label><input type="date" name="donation_date" value="<?php echo htmlspecialchars($_POST['donation_date'] ?? date('Y-m-d')); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Amount *</label><input type="number" step="0.01" name="amount" value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
        </div>
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Type</label><select name="donation_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="cash">Cash</option><option value="in_kind">In-Kind</option><option value="grant">Grant</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label><select name="payment_method" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="cash">Cash</option><option value="bank_transfer">Bank Transfer</option><option value="mobile_money">Mobile Money</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Reference #</label><input type="text" name="reference_number" value="<?php echo htmlspecialchars($_POST['reference_number'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="received">Received</option><option value="pending">Pending</option></select></div>
        </div>
    </div>
    <div class="mt-4"><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div>
    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save</button>
        <a href="<?php echo BASE_URL; ?>/donations/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a>
    </div>
</form>
<?php
$content = ob_get_clean();
renderPage('Record Donation', 'Record a new donation', $content);
?>