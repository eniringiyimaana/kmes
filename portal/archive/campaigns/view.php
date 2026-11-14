<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/campaigns/index.php'); exit; }

$stmt = $db->prepare("SELECT c.*, CONCAT(m.first_name, ' ', m.last_name) as manager_name FROM fundraising_campaigns c LEFT JOIN members m ON c.manager_id = m.id WHERE c.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$campaign = $stmt->get_result()->fetch_assoc();

if (!$campaign) { $_SESSION['flash_message'] = "Campaign not found."; $_SESSION['flash_type'] = 'error'; header('Location: ' . BASE_URL . '/campaigns/index.php'); exit; }

$can_edit = $auth->hasPermission('campaigns.edit');
$progress = $campaign['target_amount'] > 0 ? min(100, round(($campaign['raised_amount'] / $campaign['target_amount']) * 100)) : 0;
$donations = $db->query("SELECT * FROM campaign_donations WHERE campaign_id = $id ORDER BY donation_date DESC LIMIT 10");

ob_start(); ?>
<div class="mb-6"><a href="<?php echo BASE_URL; ?>/campaigns/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a><div class="flex items-center justify-between mt-4"><div><h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-bullhorn"></i> <?php echo htmlspecialchars($campaign['title']); ?></h1><p class="text-gray-500 text-sm">Campaign #<?php echo htmlspecialchars($campaign['campaign_number']); ?></p></div><?php if($can_edit):?><a href="<?php echo BASE_URL; ?>/campaigns/edit.php?id=<?php echo $campaign['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a><?php endif;?></div></div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="text-center"><p class="text-3xl font-bold text-gray-800">UGX <?php echo number_format($campaign['target_amount']); ?></p><p class="text-sm text-gray-500">Target</p></div>
        <div class="text-center"><p class="text-3xl font-bold text-green-600">UGX <?php echo number_format($campaign['raised_amount']); ?></p><p class="text-sm text-gray-500">Raised</p></div>
        <div class="text-center"><p class="text-3xl font-bold text-blue-600"><?php echo $progress; ?>%</p><p class="text-sm text-gray-500">Progress</p></div>
        <div class="text-center"><p class="text-3xl font-bold text-purple-600"><?php echo $campaign['total_donors'] ?? 0; ?></p><p class="text-sm text-gray-500">Donors</p></div>
    </div>
    <div class="mt-4"><div class="w-full bg-gray-200 rounded-full h-3"><div class="bg-green-500 h-3 rounded-full" style="width: <?php echo $progress; ?>%"></div></div></div>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6">
    <h3 class="font-semibold text-gray-800 mb-4"><i class="fa-solid fa-users"></i> Recent Donations</h3>
    <?php if ($donations && $donations->num_rows > 0): ?><div class="space-y-3"><?php while($d = $donations->fetch_assoc()):?><div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg"><div><p class="text-sm font-medium"><?php echo $d['is_anonymous'] ? 'Anonymous' : htmlspecialchars($d['donor_name'] ?? 'Unknown'); ?></p><p class="text-xs text-gray-500"><?php echo formatDate($d['donation_date']); ?></p></div><p class="font-medium text-green-600">UGX <?php echo number_format($d['amount']); ?></p></div><?php endwhile;?></div>
    <?php else: ?><p class="text-gray-500 text-sm">No donations yet.</p><?php endif; ?>
</div>
<?php $content = ob_get_clean(); renderPage('View Campaign', 'Campaign details', $content); ?>