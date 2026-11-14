<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/beneficiaries/index.php');
    exit;
}

$stmt = $db->prepare("SELECT b.*, CONCAT(m.first_name, ' ', m.last_name) as member_name, m.member_number FROM beneficiaries b LEFT JOIN members m ON b.member_id = m.id WHERE b.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$beneficiary = $stmt->get_result()->fetch_assoc();

if (!$beneficiary) {
    $_SESSION['flash_message'] = "Beneficiary not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/beneficiaries/index.php');
    exit;
}

$can_edit = $auth->hasPermission('beneficiaries.edit') || $auth->hasPermission('members.edit');

ob_start(); ?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/beneficiaries/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <div class="flex items-center justify-between mt-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-users-rectangle"></i> <?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></h1>
            <p class="text-gray-500 text-sm">Beneficiary #<?php echo htmlspecialchars($beneficiary['beneficiary_number']); ?></p>
        </div>
        <?php if ($can_edit): ?>
        <a href="<?php echo BASE_URL; ?>/beneficiaries/edit.php?id=<?php echo $beneficiary['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Personal Information</h3>
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div><span class="text-gray-500">First Name:</span><p class="font-medium"><?php echo htmlspecialchars($beneficiary['first_name']); ?></p></div>
                <div><span class="text-gray-500">Last Name:</span><p class="font-medium"><?php echo htmlspecialchars($beneficiary['last_name']); ?></p></div>
                <div><span class="text-gray-500">Gender:</span><p class="font-medium"><?php echo ucfirst($beneficiary['gender'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">Phone:</span><p class="font-medium"><?php echo htmlspecialchars($beneficiary['phone'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">Email:</span><p class="font-medium"><?php echo htmlspecialchars($beneficiary['email'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">District:</span><p class="font-medium"><?php echo htmlspecialchars($beneficiary['district'] ?? '-'); ?></p></div>
            </div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Status & Membership</h3>
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div><span class="text-gray-500">Status:</span><p class="font-medium"><span class="px-2 py-1 text-xs rounded-full <?php echo $beneficiary['status'] === 'active' ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600'; ?>"><?php echo ucfirst($beneficiary['status']); ?></span></p></div>
                <div><span class="text-gray-500">Is Member:</span><p class="font-medium"><?php echo $beneficiary['is_member'] ? 'Yes' : 'No'; ?></p></div>
                <?php if ($beneficiary['is_member'] && $beneficiary['member_name']): ?>
                <div class="col-span-2"><span class="text-gray-500">Member:</span><p class="font-medium"><a href="<?php echo BASE_URL; ?>/members/view.php?id=<?php echo $beneficiary['member_id']; ?>" class="text-blue-600 hover:underline"><?php echo htmlspecialchars($beneficiary['member_name']); ?></a></p></div>
                <?php endif; ?>
                <div class="col-span-2"><span class="text-gray-500">Notes:</span><p class="font-medium"><?php echo nl2br(htmlspecialchars($beneficiary['notes'] ?? '-')); ?></p></div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('View Beneficiary', 'Beneficiary details', $content);
?>