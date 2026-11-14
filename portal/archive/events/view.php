<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/events/index.php'); exit; }

$stmt = $db->prepare("SELECT e.*, CONCAT(m.first_name, ' ', m.last_name) as organizer_name FROM events e LEFT JOIN members m ON e.organizer_id = m.id WHERE e.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

if (!$event) { $_SESSION['flash_message'] = "Event not found."; $_SESSION['flash_type'] = 'error'; header('Location: ' . BASE_URL . '/events/index.php'); exit; }

$can_edit = $auth->hasPermission('events.edit');
$registrations = $db->query("SELECT er.*, CONCAT(m.first_name, ' ', m.last_name) as member_name FROM event_registrations er LEFT JOIN members m ON er.member_id = m.id WHERE er.event_id = $id LIMIT 20");

ob_start(); ?>
<div class="mb-6"><a href="<?php echo BASE_URL; ?>/events/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a><div class="flex items-center justify-between mt-4"><div><h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-calendar-days"></i> <?php echo htmlspecialchars($event['title']); ?></h1><p class="text-gray-500 text-sm">Event #<?php echo htmlspecialchars($event['event_number']); ?></p></div><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/events/edit.php?id=<?php echo $event['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a><?php endif; ?></div></div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6"><div class="grid grid-cols-1 md:grid-cols-4 gap-6"><div class="text-center"><p class="text-2xl font-bold text-gray-800"><?php echo date('M j', strtotime($event['start_datetime'])); ?></p><p class="text-sm text-gray-500"><?php echo date('Y', strtotime($event['start_datetime'])); ?></p></div><div class="text-center"><p class="text-2xl font-bold text-indigo-600"><?php echo date('g:ia', strtotime($event['start_datetime'])); ?></p><p class="text-sm text-gray-500">Start Time</p></div><div class="text-center"><p class="text-2xl font-bold text-gray-800"><?php echo $event['current_registrations'] ?? 0; ?></p><p class="text-sm text-gray-500">Registrations</p></div><div class="text-center"><p class="text-2xl font-bold text-green-600"><?php echo ucfirst($event['status']); ?></p><p class="text-sm text-gray-500">Status</p></div></div></div>

<div class="bg-white rounded-lg border border-gray-200 p-6"><div class="grid grid-cols-1 md:grid-cols-2 gap-6"><div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Event Details</h3><div class="grid grid-cols-2 gap-4 text-sm"><div><span class="text-gray-500">Type:</span><p class="font-medium"><?php echo ucfirst($event['event_type']); ?></p></div><div><span class="text-gray-500">Category:</span><p class="font-medium"><?php echo ucfirst($event['category'] ?? 'Internal'); ?></p></div><div><span class="text-gray-500">Venue:</span><p class="font-medium"><?php echo htmlspecialchars($event['venue'] ?? '-'); ?></p></div><div><span class="text-gray-500">Max Participants:</span><p class="font-medium"><?php echo $event['max_participants'] > 0 ? $event['max_participants'] : 'Unlimited'; ?></p></div><div class="col-span-2"><span class="text-gray-500">Description:</span><p class="font-medium"><?php echo nl2br(htmlspecialchars($event['description'] ?? '-')); ?></p></div></div></div><div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Recent Registrations</h3><?php if ($registrations && $registrations->num_rows > 0): ?><div class="space-y-2"><?php while($r = $registrations->fetch_assoc()):?><div class="flex items-center justify-between p-2 bg-gray-50 rounded"><span class="text-sm"><?php echo htmlspecialchars($r['member_name'] ?? $r['external_name'] ?? 'Unknown'); ?></span><span class="text-xs px-2 py-1 rounded-full <?php echo $r['attendance_status']==='attended'?'bg-green-100 text-green-600':'bg-gray-100 text-gray-600'; ?>"><?php echo ucfirst($r['attendance_status']); ?></span></div><?php endwhile;?></div><?php else: ?><p class="text-gray-500 text-sm">No registrations yet.</p><?php endif; ?></div></div></div>
<?php $content = ob_get_clean(); renderPage('View Event', 'Event details', $content); ?>