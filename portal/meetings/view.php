<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

$stmt = $db->prepare("SELECT m.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name FROM meetings m LEFT JOIN users u ON m.created_by = u.id WHERE m.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$meeting = $result->fetch_assoc();

if (!$meeting) {
    $_SESSION['flash_message'] = "Meeting not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

$can_edit = $auth->hasPermission('meetings.edit') || $auth->hasPermission('resolutions.edit');
$can_delete = $auth->hasPermission('meetings.delete') || $auth->hasPermission('resolutions.delete');

// Get attendees
$attendees = $db->prepare("SELECT a.*, c.organization_name, c.contact_first_name, c.contact_last_name FROM meeting_attendees a LEFT JOIN contacts c ON a.contact_id = c.id WHERE a.meeting_id = ? ORDER BY a.role, a.attendee_name");
$attendees->bind_param("i", $id);
$attendees->execute();
$attendee_result = $attendees->get_result();

// Get documents
$documents = $db->prepare("SELECT * FROM meeting_documents WHERE meeting_id = ? ORDER BY document_type");
$documents->bind_param("i", $id);
$documents->execute();
$document_result = $documents->get_result();

ob_start();
?>
<div class="mb-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="<?php echo BASE_URL; ?>/meetings/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Meetings</a>
        </div>
        <div class="flex gap-2">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/meetings/attendees.php?meeting_id=<?php echo $meeting['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-users"></i> Attendees</a>
            <a href="<?php echo BASE_URL; ?>/meetings/minutes.php?meeting_id=<?php echo $meeting['id']; ?>" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-file-lines"></i> Minutes</a>
            <a href="<?php echo BASE_URL; ?>/meetings/action_items.php?meeting_id=<?php echo $meeting['id']; ?>" class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-list-check"></i> Actions</a>
            <a href="<?php echo BASE_URL; ?>/meetings/edit.php?id=<?php echo $meeting['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <a href="<?php echo BASE_URL; ?>/meetings/index.php?delete=<?php echo $meeting['id']; ?>" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg" onclick="return confirm('Delete this meeting?');"><i class="fa-solid fa-trash-can"></i> Delete</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Meeting Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex items-start gap-6">
        <div class="w-20 h-20 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
            <i class="fa-solid fa-<?php echo $meeting['meeting_type'] === 'resolution' ? 'gavel' : ($meeting['meeting_type'] === 'board_meeting' ? 'user-tie' : 'users'); ?> text-blue-600 text-3xl"></i>
        </div>
        <div class="flex-1">
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($meeting['title']); ?></h1>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $meeting['meeting_type'] === 'meeting' ? 'bg-blue-100 text-blue-600' : ($meeting['meeting_type'] === 'resolution' ? 'bg-red-100 text-red-600' : ($meeting['meeting_type'] === 'board_meeting' ? 'bg-green-100 text-green-600' : 'bg-yellow-100 text-yellow-600')); ?>"><?php echo ucfirst(str_replace('_', ' ', $meeting['meeting_type'])); ?></span>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $meeting['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($meeting['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : 'bg-yellow-100 text-yellow-600'); ?>"><?php echo ucfirst(str_replace('_', ' ', $meeting['status'])); ?></span>
            </div>
            <p class="text-gray-500 font-mono text-sm"><?php echo htmlspecialchars($meeting['meeting_code']); ?></p>
            <p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-calendar"></i> <?php echo date('d M Y', strtotime($meeting['meeting_date'])); ?> <?php if($meeting['start_time']): ?>at <?php echo date('h:i A', strtotime($meeting['start_time'])); ?><?php endif; ?></p>
            <?php if($meeting['location']): ?><p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($meeting['location']); ?></p><?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <?php if($meeting['description'] || $meeting['agenda']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-info-circle"></i> Details</h3>
            <?php if($meeting['description']): ?><p class="mb-3 text-gray-600"><?php echo nl2br(htmlspecialchars($meeting['description'])); ?></p><?php endif; ?>
            <?php if($meeting['agenda']): ?><p class="text-gray-600"><strong>Agenda:</strong><br><?php echo nl2br(htmlspecialchars($meeting['agenda'])); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Attendees -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800"><i class="fa-solid fa-users"></i> Attendees (<?php echo $attendee_result->num_rows; ?>)</h3>
                <?php if ($can_edit): ?>
                <a href="<?php echo BASE_URL; ?>/meetings/attendees.php?meeting_id=<?php echo $meeting['id']; ?>" class="text-sm text-blue-600 hover:underline"><i class="fa-solid fa-plus"></i> Manage</a>
                <?php endif; ?>
            </div>
            <?php if($attendee_result->num_rows > 0): ?>
            <div class="space-y-2">
                <?php while($a = $attendee_result->fetch_assoc()): ?>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div>
                        <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($a['attendee_name'] ?: ($a['organization_name'] ?: ($a['contact_first_name'] . ' ' . $a['contact_last_name']))); ?></p>
                        <p class="text-xs text-gray-500"><?php echo ucfirst($a['role']); ?></p>
                    </div>
                    <?php if($a['attended']): ?>
                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-600"><i class="fa-solid fa-check"></i> Attended</span>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-sm">No attendees added yet.<?php if ($can_edit): ?> <a href="<?php echo BASE_URL; ?>/meetings/attendees.php?meeting_id=<?php echo $meeting['id']; ?>" class="text-blue-600 hover:underline">Add attendees →</a><?php endif; ?></p>
            <?php endif; ?>
        </div>

        <!-- Minutes & Decisions -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800"><i class="fa-solid fa-clipboard-check"></i> Minutes & Decisions</h3>
                <?php if ($can_edit): ?>
                <a href="<?php echo BASE_URL; ?>/meetings/minutes.php?meeting_id=<?php echo $meeting['id']; ?>" class="text-sm text-blue-600 hover:underline"><i class="fa-solid fa-pencil"></i> Edit minutes</a>
                <?php endif; ?>
            </div>
            <?php if($meeting['minutes']): ?><p class="mb-3 text-gray-600"><strong>Minutes:</strong><br><?php echo nl2br(htmlspecialchars($meeting['minutes'])); ?></p><?php endif; ?>
            <?php if($meeting['action_items']): ?><p class="mb-3 text-gray-600"><strong>Action Items (summary):</strong><br><?php echo nl2br(htmlspecialchars($meeting['action_items'])); ?> <a class="text-blue-600 hover:underline text-sm" href="<?php echo BASE_URL; ?>/meetings/action_items.php?meeting_id=<?php echo $meeting['id']; ?>">tracked tasks →</a></p><?php endif; ?>
            <?php if($meeting['decisions']): ?><p class="text-gray-600"><strong>Decisions:</strong><br><?php echo nl2br(htmlspecialchars($meeting['decisions'])); ?></p><?php endif; ?>
            <?php if(!$meeting['minutes'] && !$meeting['action_items'] && !$meeting['decisions']): ?>
            <p class="text-gray-500 text-sm">No minutes recorded yet.<?php if ($can_edit): ?> <a href="<?php echo BASE_URL; ?>/meetings/minutes.php?meeting_id=<?php echo $meeting['id']; ?>" class="text-blue-600 hover:underline">Record minutes →</a><?php endif; ?></p>
            <?php endif; ?>
        </div>

        <!-- Resolution -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800"><i class="fa-solid fa-gavel"></i> Resolution</h3>
                <?php if ($can_edit): ?>
                <a href="<?php echo BASE_URL; ?>/meetings/minutes.php?meeting_id=<?php echo $meeting['id']; ?>" class="text-sm text-blue-600 hover:underline"><i class="fa-solid fa-pencil"></i> Edit</a>
                <?php endif; ?>
            </div>
            <?php if($meeting['resolution_text']): ?>
            <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($meeting['resolution_text'])); ?></p>
            <?php if($meeting['resolution_status']): ?>
            <p class="mt-3"><span class="px-3 py-1 text-sm rounded-full <?php echo $meeting['resolution_status'] === 'approved' ? 'bg-green-100 text-green-600' : ($meeting['resolution_status'] === 'rejected' ? 'bg-red-100 text-red-600' : 'bg-yellow-100 text-yellow-600'); ?>"><?php echo ucfirst($meeting['resolution_status']); ?></span></p>
            <?php endif; ?>
            <?php else: ?>
            <p class="text-gray-500 text-sm">No resolution recorded.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-clipboard-list"></i> Quick Info</h3>
            <div class="space-y-3">
                <div class="flex justify-between"><span class="text-sm text-gray-500">Priority</span><span class="text-sm font-medium <?php echo $meeting['priority'] === 'urgent' ? 'text-red-600' : ($meeting['priority'] === 'high' ? 'text-orange-600' : 'text-gray-800'); ?>"><?php echo ucfirst($meeting['priority']); ?></span></div>
                <?php if($meeting['start_time']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Time</span><span class="text-sm text-gray-800"><?php echo date('h:i A', strtotime($meeting['start_time'])); ?> <?php if($meeting['end_time']): ?>- <?php echo date('h:i A', strtotime($meeting['end_time'])); ?><?php endif; ?></span></div><?php endif; ?>
                <?php if($meeting['venue']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Venue</span><span class="text-sm text-gray-800"><?php echo htmlspecialchars($meeting['venue']); ?></span></div><?php endif; ?>
            </div>
        </div>

        <?php if($meeting['organizer'] || $meeting['contact_person']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-address-book"></i> Contact</h3>
            <?php if($meeting['organizer']): ?><p class="text-sm text-gray-800 mb-2"><strong>Organizer:</strong> <?php echo htmlspecialchars($meeting['organizer']); ?></p><?php endif; ?>
            <?php if($meeting['contact_person']): ?><p class="text-sm text-gray-800 mb-1"><strong>Contact:</strong> <?php echo htmlspecialchars($meeting['contact_person']); ?></p><?php endif; ?>
            <?php if($meeting['contact_phone']): ?><p class="text-sm text-blue-600"><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($meeting['contact_phone']); ?></p><?php endif; ?>
            <?php if($meeting['contact_email']): ?><p class="text-sm text-blue-600"><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($meeting['contact_email']); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if($document_result->num_rows > 0): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-file"></i> Documents</h3>
            <div class="space-y-2">
                <?php while($doc = $document_result->fetch_assoc()): ?>
                <div class="p-2 bg-gray-50 rounded">
                    <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($doc['document_name']); ?></p>
                    <p class="text-xs text-gray-500"><?php echo ucfirst($doc['document_type']); ?></p>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if($meeting['notes']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-sticky-note"></i> Notes</h3>
            <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($meeting['notes'])); ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('View Meeting', htmlspecialchars($meeting['title']), $content);