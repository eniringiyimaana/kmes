<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/donors/index.php');
    exit;
}

$stmt = $db->prepare("SELECT d.*, (SELECT COALESCE(SUM(dn.amount), 0) FROM donations dn WHERE dn.donor_id = d.id AND dn.status = 'received') as total_donated FROM donors d WHERE d.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$donor = $stmt->get_result()->fetch_assoc();

if (!$donor) {
    $_SESSION['flash_message'] = "Donor not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/donors/index.php');
    exit;
}

$can_edit = $auth->hasPermission('donors.edit') || $auth->hasPermission('members.edit');

// Get donations
$donations_stmt = $db->prepare("SELECT * FROM donations WHERE donor_id = ? ORDER BY donation_date DESC LIMIT 20");
$donations_stmt->bind_param("i", $id);
$donations_stmt->execute();
$donations = $donations_stmt->get_result();

ob_start(); ?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/donors/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <div class="flex items-center justify-between mt-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-hand-holding-dollar"></i> <?php echo htmlspecialchars($donor['organization_name'] ?: ($donor['contact_first_name'] . ' ' . $donor['contact_last_name'])); ?></h1>
            <p class="text-gray-500 text-sm">Donor #<?php echo htmlspecialchars($donor['donor_number']); ?></p>
        </div>
        <?php if ($can_edit): ?>
        <a href="<?php echo BASE_URL; ?>/donors/edit.php?id=<?php echo $donor['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Donor Information</h3>
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div><span class="text-gray-500">Type:</span><p class="font-medium"><?php echo ucfirst($donor['donor_type']); ?></p></div>
                <div><span class="text-gray-500">Status:</span><p class="font-medium"><span class="px-2 py-1 text-xs rounded-full <?php echo $donor['status'] === 'active' ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600'; ?>"><?php echo ucfirst($donor['status']); ?></span></p></div>
            </div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Contact Details</h3>
            <div class="grid grid-cols-1 gap-2 text-sm">
                <div><span class="text-gray-500">Name:</span><p class="font-medium"><?php echo htmlspecialchars(($donor['contact_first_name'] . ' ' . $donor['contact_last_name']) ?: '-'); ?></p></div>
                <div><span class="text-gray-500">Email:</span><p class="font-medium"><?php echo htmlspecialchars($donor['email'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">Phone:</span><p class="font-medium"><?php echo htmlspecialchars($donor['phone'] ?? '-'); ?></p></div>
            </div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Donation Summary</h3>
            <div class="text-center py-4">
                <p class="text-3xl font-bold text-green-600">UGX <?php echo number_format($donor['total_donated']); ?></p>
                <p class="text-gray-500 text-sm">Total Donated</p>
            </div>
        </div>
    </div>
</div>

<!-- Recent Donations -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="px-4 py-3 border-b border-gray-200"><h3 class="font-semibold text-gray-800">Recent Donations</h3></div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th><th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th></tr></thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($donations->num_rows === 0): ?><tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">No donations found.</td></tr>
                <?php else: ?>
                <?php while ($donation = $donations->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50"><td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($donation['donation_date']); ?></td><td class="px-4 py-3 text-sm"><?php echo ucfirst($donation['donation_type']); ?></td><td class="px-4 py-3 text-sm text-right font-medium">UGX <?php echo number_format($donation['amount']); ?></td><td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $donation['status'] === 'received' ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600'; ?>"><?php echo ucfirst($donation['status']); ?></span></td></tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('View Donor', 'Donor details', $content);
?>
