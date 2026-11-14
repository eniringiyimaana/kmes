<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/donations/index.php');
    exit;
}

$stmt = $db->prepare("SELECT dn.*, d.organization_name, d.contact_first_name, d.contact_last_name, d.email, d.phone FROM donations dn LEFT JOIN contacts d ON dn.contact_id = d.id WHERE dn.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$donation = $stmt->get_result()->fetch_assoc();

if (!$donation) {
    $_SESSION['flash_message'] = "Donation not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/donations/index.php');
    exit;
}

$can_edit = $auth->hasPermission('donations.edit') || $auth->hasPermission('members.edit');

ob_start(); 
?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/donations/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <div class="flex items-center justify-between mt-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-money-bill-wave"></i> Donation #<?php echo htmlspecialchars($donation['donation_number']); ?></h1>
            <p class="text-gray-500 text-sm">Recorded on <?php echo date('M j, Y', strtotime($donation['donation_date'])); ?></p>
        </div>
        <?php if ($can_edit): ?>
        <a href="<?php echo BASE_URL; ?>/donations/edit.php?id=<?php echo $donation['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Donor Information</h3>
            <div class="text-sm space-y-2">
                <div><span class="text-gray-500">Donor:</span><p class="font-medium"><?php echo htmlspecialchars($donation['organization_name'] ?: ($donation['contact_first_name'] . ' ' . $donation['contact_last_name'])); ?></p></div>
                <?php if($donation['email']): ?><div><span class="text-gray-500">Email:</span><p class="font-medium"><?php echo htmlspecialchars($donation['email']); ?></p></div><?php endif; ?>
                <?php if($donation['phone']): ?><div><span class="text-gray-500">Phone:</span><p class="font-medium"><?php echo htmlspecialchars($donation['phone']); ?></p></div><?php endif; ?>
            </div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Donation Details</h3>
            <div class="text-sm space-y-2">
                <div><span class="text-gray-500">Amount:</span><p class="font-medium text-green-600 text-lg">UGX <?php echo number_format($donation['amount']); ?></p></div>
                <div><span class="text-gray-500">Type:</span><p class="font-medium"><?php echo ucfirst($donation['donation_type']); ?></p></div>
                <div><span class="text-gray-500">Payment Method:</span><p class="font-medium"><?php echo ucfirst(str_replace('_', ' ', $donation['payment_method'])); ?></p></div>
            </div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Status</h3>
            <div class="text-sm space-y-2">
                <div><span class="text-gray-500">Status:</span><p><span class="px-2 py-1 text-xs rounded-full <?php echo $donation['status'] === 'received' ? 'bg-green-100 text-green-600' : 'bg-yellow-100 text-yellow-600'; ?>"><?php echo ucfirst($donation['status']); ?></span></p></div>
                <?php if($donation['reference_number']): ?><div><span class="text-gray-500">Reference:</span><p class="font-medium"><?php echo htmlspecialchars($donation['reference_number']); ?></p></div><?php endif; ?>
            </div>
        </div>
    </div>
    <?php if($donation['description']): ?>
    <div class="mt-6 pt-4 border-t border-gray-200">
        <h3 class="font-semibold text-gray-800 mb-2">Description</h3>
        <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($donation['description'])); ?></p>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('View Donation', 'Donation details', $content);
?>