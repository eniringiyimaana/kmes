<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/field_visits/index.php'); exit; }

$stmt = $db->prepare("SELECT fv.*, CONCAT(m.first_name, ' ', m.last_name) as lead_name FROM field_visits fv LEFT JOIN members m ON fv.lead_person_id = m.id WHERE fv.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$visit = $stmt->get_result()->fetch_assoc();

if (!$visit) { $_SESSION['flash_message'] = "Field visit not found."; $_SESSION['flash_type'] = 'error'; header('Location: ' . BASE_URL . '/field_visits/index.php'); exit; }

$can_edit = $auth->hasPermission('field_visits.edit');
$participants = $db->query("SELECT fvp.*, CONCAT(m.first_name, ' ', m.last_name) as member_name FROM field_visit_participants fvp LEFT JOIN members m ON fvp.member_id = m.id WHERE fvp.visit_id = $id");

ob_start(); ?>
<div class="mb-6"><a href="<?php echo BASE_URL; ?>/field_visits/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a><div class="flex items-center justify-between mt-4"><div><h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-map-location-dot"></i> <?php echo htmlspecialchars($visit['title']); ?></h1><p class="text-gray-500 text-sm">Visit #<?php echo htmlspecialchars($visit['visit_number']); ?></p></div><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/field_visits/edit.php?id=<?php echo $visit['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a><?php endif; ?></div></div>

<div class="bg-white rounded-lg border border-gray-200 p-6"><div class="grid grid-cols-1 md:grid-cols-2 gap-6"><div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Visit Details</h3><div class="grid grid-cols-2 gap-4 text-sm"><div><span class="text-gray-500">Type:</span><p class="font-medium"><?php echo ucfirst($visit['visit_type']); ?></p></div><div><span class="text-gray-500">Status:</span><p class="font-medium"><span class="px-2 py-1 text-xs rounded-full <?php echo $visit['status']==='completed'?'bg-green-100 text-green-600':'bg-yellow-100 text-yellow-600'; ?>"><?php echo ucfirst(str_replace('_',' ',$visit['status'])); ?></span></p></div><div><span class="text-gray-500">Date:</span><p class="font-medium"><?php echo formatDate($visit['visit_date']); ?></p></div><div><span class="text-gray-500">Location:</span><p class="font-medium"><?php echo htmlspecialchars($visit['location'] ?? '-'); ?></p></div><div class="col-span-2"><span class="text-gray-500">Purpose:</span><p class="font-medium"><?php echo nl2br(htmlspecialchars($visit['purpose'] ?? '-')); ?></p></div></div></div><div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Findings & Recommendations</h3><div class="text-sm space-y-3"><div><span class="text-gray-500">Findings:</span><p class="font-medium"><?php echo nl2br(htmlspecialchars($visit['findings'] ?? '-')); ?></p></div><div><span class="text-gray-500">Recommendations:</span><p class="font-medium"><?php echo nl2br(htmlspecialchars($visit['recommendations'] ?? '-')); ?></p></div></div></div></div></div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mt-6"><h3 class="font-semibold text-gray-800 mb-4"><i class="fa-solid fa-users"></i> Participants</h3><?php if ($participants && $participants->num_rows > 0): ?><div class="space-y-2"><?php while($p = $participants->fetch_assoc()):?><div class="flex items-center justify-between p-2 bg-gray-50 rounded"><span class="text-sm"><?php echo htmlspecialchars($p['member_name'] ?? $p['external_name'] ?? 'Unknown'); ?></span><span class="text-xs text-gray-500"><?php echo ucfirst($p['role']); ?></span></div><?php endwhile;?></div><?php else: ?><p class="text-gray-500 text-sm">No participants added yet.</p><?php endif; ?></div>
<?php $content = ob_get_clean(); renderPage('View Field Visit', 'Field visit details', $content); ?>