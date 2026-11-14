<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/partners/index.php'); exit; }

$stmt = $db->prepare("SELECT * FROM partners WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$partner = $stmt->get_result()->fetch_assoc();

if (!$partner) {
    $_SESSION['flash_message'] = "Partner not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/partners/index.php');
    exit;
}

$can_edit = $auth->hasPermission('partners.edit');
$activities = $db->query("SELECT * FROM partner_activities WHERE partner_id = $id ORDER BY activity_date DESC LIMIT 10");

ob_start(); ?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/partners/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <div class="flex items-center justify-between mt-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-handshake"></i> <?php echo htmlspecialchars($partner['organization_name']); ?></h1>
            <p class="text-gray-500 text-sm">Partner #<?php echo htmlspecialchars($partner['partner_number']); ?></p>
        </div>
        <?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/partners/edit.php?id=<?php echo $partner['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a><?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Organization Details</h3>
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div><span class="text-gray-500">Type:</span><p class="font-medium"><?php echo ucfirst($partner['partner_type']); ?></p></div>
                <div><span class="text-gray-500">Status:</span><p class="font-medium"><span class="px-2 py-1 text-xs rounded-full <?php echo $partner['status'] === 'active' ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600'; ?>"><?php echo ucfirst($partner['status']); ?></span></p></div>
                <div><span class="text-gray-500">Sector:</span><p class="font-medium"><?php echo htmlspecialchars($partner['sector'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">Priority:</span><p class="font-medium"><?php echo ucfirst($partner['priority']); ?></p></div>
                <div class="col-span-2"><span class="text-gray-500">Description:</span><p class="font-medium"><?php echo nl2br(htmlspecialchars($partner['description'] ?? '-')); ?></p></div>
            </div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Contact Information</h3>
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div><span class="text-gray-500">Contact Person:</span><p class="font-medium"><?php echo htmlspecialchars(($partner['contact_first_name'] ?? '') . ' ' . ($partner['contact_last_name'] ?? '')); ?></p></div>
                <div><span class="text-gray-500">Title:</span><p class="font-medium"><?php echo htmlspecialchars($partner['contact_title'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">Email:</span><p class="font-medium"><?php echo htmlspecialchars($partner['email'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">Phone:</span><p class="font-medium"><?php echo htmlspecialchars($partner['phone'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">District:</span><p class="font-medium"><?php echo htmlspecialchars($partner['district'] ?? '-'); ?></p></div>
                <div><span class="text-gray-500">Country:</span><p class="font-medium"><?php echo htmlspecialchars($partner['country']); ?></p></div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activities -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mt-6">
    <h3 class="font-semibold text-gray-800 mb-4"><i class="fa-solid fa-clock-rotate-left"></i> Recent Activities</h3>
    <?php if ($activities && $activities->num_rows > 0): ?>
    <div class="space-y-3">
        <?php while ($act = $activities->fetch_assoc()): ?>
        <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0"><i class="fa-solid fa-calendar text-blue-600 text-xs"></i></div>
            <div><p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($act['title']); ?></p><p class="text-xs text-gray-500"><?php echo formatDate($act['activity_date']); ?> - <?php echo ucfirst($act['activity_type']); ?></p></div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?><p class="text-gray-500 text-sm">No activities recorded yet.</p><?php endif; ?>
</div>
<?php $content = ob_get_clean(); renderPage('View Partner', 'Partner details', $content); ?>