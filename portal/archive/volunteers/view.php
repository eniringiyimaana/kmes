<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/volunteers/index.php');
    exit;
}

$stmt = $db->prepare("SELECT v.*, CONCAT(m.first_name, ' ', m.last_name) as member_name, m.member_number FROM volunteers v LEFT JOIN members m ON v.member_id = m.id WHERE v.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$volunteer = $stmt->get_result()->fetch_assoc();

if (!$volunteer) {
    $_SESSION['flash_message'] = "Volunteer not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/volunteers/index.php');
    exit;
}

$can_edit = $auth->hasPermission('volunteers.edit') || $auth->hasPermission('members.edit');

$hours_stmt = $db->prepare("SELECT COALESCE(SUM(hours_worked), 0) as total FROM volunteer_activities WHERE volunteer_id = ? AND status = 'completed'");
$hours_stmt->bind_param("i", $id);
$hours_stmt->execute();
$total_hours = $hours_stmt->get_result()->fetch_assoc()['total'] ?? 0;

ob_start(); ?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/volunteers/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <div class="flex items-center justify-between mt-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-hand-holding-heart"></i> <?php echo htmlspecialchars($volunteer['first_name'] . ' ' . $volunteer['last_name']); ?></h1>
            <p class="text-gray-500 text-sm">Volunteer #<?php echo htmlspecialchars($volunteer['volunteer_number']); ?></p>
        </div>
        <?php if ($can_edit): ?>
        <a href="<?php echo BASE_URL; ?>/volunteers/edit.php?id=<?php echo $volunteer['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Personal Information</h3>
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div><span class="text-gray-500">First Name:</span><p class="font-medium"><?php echo htmlspecialchars($volunteer['first_name']); ?></p></div>
                <div><span class="text-gray-500">Last Name:</span><p class="font-medium"><?php echo htmlspecialchars($volunteer['last_name']); ?></p></div>
                <div><span class="text-gray-500">Gender:</span><p class="font-medium"><?php echo ucfirst($volunteer['gender'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">Phone:</span><p class="font-medium"><?php echo htmlspecialchars($volunteer['phone'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">Email:</span><p class="font-medium"><?php echo htmlspecialchars($volunteer['email'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">Occupation:</span><p class="font-medium"><?php echo htmlspecialchars($volunteer['occupation'] ?? '-'); ?></p></div>
            </div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Volunteer Information</h3>
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div><span class="text-gray-500">Status:</span><p class="font-medium"><span class="px-2 py-1 text-xs rounded-full <?php echo $volunteer['status'] === 'active' ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600'; ?>"><?php echo ucfirst($volunteer['status']); ?></span></p></div>
                <div><span class="text-gray-500">Availability:</span><p class="font-medium"><?php echo ucfirst(str_replace('_', ' ', $volunteer['availability'])); ?></p></div>
                <div><span class="text-gray-500">Total Hours:</span><p class="font-medium text-blue-600"><?php echo number_format($total_hours, 1); ?> hrs</p></div>
                <div><span class="text-gray-500">Is Member:</span><p class="font-medium"><?php echo $volunteer['is_member'] ? 'Yes' : 'No'; ?></p></div>
                <?php if ($volunteer['is_member'] && $volunteer['member_name']): ?>
                <div class="col-span-2"><span class="text-gray-500">Member:</span><p class="font-medium"><a href="<?php echo BASE_URL; ?>/members/view.php?id=<?php echo $volunteer['member_id']; ?>" class="text-blue-600 hover:underline"><?php echo htmlspecialchars($volunteer['member_name']); ?></a></p></div>
                <?php endif; ?>
                <div class="col-span-2"><span class="text-gray-500">Notes:</span><p class="font-medium"><?php echo nl2br(htmlspecialchars($volunteer['notes'] ?? '-')); ?></p></div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('View Volunteer', 'Volunteer details', $content);
?>
