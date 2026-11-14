<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM meetings WHERE id = ?");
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

$meeting_types = $db->query("SELECT * FROM meeting_types WHERE is_active = 1 ORDER BY display_order");
$contacts = getContactOptions();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $meeting_type = sanitize($_POST['meeting_type'] ?? '');
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $agenda = sanitize($_POST['agenda'] ?? '');
    $meeting_date = sanitize($_POST['meeting_date'] ?? '');
    $start_time = sanitize($_POST['start_time'] ?? '');
    $end_time = sanitize($_POST['end_time'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $venue = sanitize($_POST['venue'] ?? '');
    $district = sanitize($_POST['district'] ?? '');
    $status = sanitize($_POST['status'] ?? 'scheduled');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $organizer = sanitize($_POST['organizer'] ?? '');
    $contact_person = sanitize($_POST['contact_person'] ?? '');
    $contact_phone = sanitize($_POST['contact_phone'] ?? '');
    $contact_email = sanitize($_POST['contact_email'] ?? '');
    $minutes = sanitize($_POST['minutes'] ?? '');
    $action_items = sanitize($_POST['action_items'] ?? '');
    $decisions = sanitize($_POST['decisions'] ?? '');
    $resolution_text = sanitize($_POST['resolution_text'] ?? '');
    $resolution_status = sanitize($_POST['resolution_status'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');

    // Normalize '' to NULL for nullable TIME / text / enum columns.
    // MySQL STRICT mode rejects '' for TIME with
    // "Incorrect time value: ''" fatal (HTTP 500).
    $start_time = ($start_time !== '') ? $start_time : null;
    $end_time = ($end_time !== '') ? $end_time : null;
    $description = ($description !== '') ? $description : null;
    $agenda = ($agenda !== '') ? $agenda : null;
    $location = ($location !== '') ? $location : null;
    $venue = ($venue !== '') ? $venue : null;
    $district = ($district !== '') ? $district : null;
    $organizer = ($organizer !== '') ? $organizer : null;
    $contact_person = ($contact_person !== '') ? $contact_person : null;
    $contact_phone = ($contact_phone !== '') ? $contact_phone : null;
    $contact_email = ($contact_email !== '') ? $contact_email : null;
    $minutes = ($minutes !== '') ? $minutes : null;
    $action_items = ($action_items !== '') ? $action_items : null;
    $decisions = ($decisions !== '') ? $decisions : null;
    $resolution_text = ($resolution_text !== '') ? $resolution_text : null;
    $resolution_status = ($resolution_status !== '') ? $resolution_status : null;
    $notes = ($notes !== '') ? $notes : null;

    if (empty($meeting_type)) { $errors[] = "Meeting type is required."; }

    // Whitelist against meeting_types (see admin/types.php).
    $allowed_meeting_types = allowedLookupCodes('meeting_types', 'meetings', 'meeting_type');
    if ($meeting_type !== '' && $allowed_meeting_types && !in_array($meeting_type, $allowed_meeting_types, true)) {
        $errors[] = "Please choose a valid meeting type.";
    }
    if (empty($title)) { $errors[] = "Title is required."; }
    if (empty($meeting_date)) { $errors[] = "Meeting date is required."; }

    if (empty($errors)) {
        $sql = "UPDATE meetings SET meeting_type=?, title=?, description=?, agenda=?, meeting_date=?, start_time=?, end_time=?, location=?, venue=?, district=?, status=?, priority=?, organizer=?, contact_person=?, contact_phone=?, contact_email=?, minutes=?, action_items=?, decisions=?, resolution_text=?, resolution_status=?, notes=? WHERE id=?";
        $stmt = $db->prepare($sql);
        if ($stmt === false) {
            $errors[] = "Error updating meeting: " . $db->getConnection()->error;
        } else {
        $stmt->bind_param("ssssssssssssssssssssssi", $meeting_type, $title, $description, $agenda, $meeting_date, $start_time, $end_time, $location, $venue, $district, $status, $priority, $organizer, $contact_person, $contact_phone, $contact_email, $minutes, $action_items, $decisions, $resolution_text, $resolution_status, $notes, $id);

        try {
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Meeting updated successfully.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/meetings/view.php?id=' . $id);
            exit;
        } else { $errors[] = "Error updating meeting: " . $stmt->error; }
        } catch (mysqli_sql_exception $e) {
            error_log("meetings/edit execute failed: " . $e->getMessage());
            $errors[] = "Error updating meeting: " . $e->getMessage();
        }
        }
    }
} else { $_POST = $meeting; }

ob_start(); ?>
<div class="mb-6"><div class="flex items-center gap-4"><a href="<?php echo BASE_URL; ?>/meetings/view.php?id=<?php echo $meeting['id']; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Meeting</a></div><h1 class="text-2xl font-bold text-gray-800 mt-2"><i class="fa-solid fa-calendar-pen"></i> Edit Meeting</h1></div>
<?php if (!empty($errors)): ?><div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700"><ul class="list-disc list-inside"><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Meeting Type *</label><select name="meeting_type" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Type</option><?php while ($type = $meeting_types->fetch_assoc()): ?><option value="<?php echo $type['type_code']; ?>" <?php echo ($_POST['meeting_type'] ?? '') === $type['type_code'] ? 'selected' : ''; ?>><?php echo $type['type_name']; ?></option><?php endwhile; ?></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="scheduled" <?php echo ($_POST['status'] ?? 'scheduled') === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option><option value="in_progress" <?php echo ($_POST['status'] ?? '') === 'in_progress' ? 'selected' : ''; ?>>In Progress</option><option value="completed" <?php echo ($_POST['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option><option value="cancelled" <?php echo ($_POST['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option><option value="postponed" <?php echo ($_POST['status'] ?? '') === 'postponed' ? 'selected' : ''; ?>>Postponed</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Priority</label><select name="priority" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="low" <?php echo ($_POST['priority'] ?? 'medium') === 'low' ? 'selected' : ''; ?>>Low</option><option value="medium" <?php echo ($_POST['priority'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>Medium</option><option value="high" <?php echo ($_POST['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option><option value="urgent" <?php echo ($_POST['priority'] ?? '') === 'urgent' ? 'selected' : ''; ?>>Urgent</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Meeting Date *</label><input type="date" name="meeting_date" value="<?php echo htmlspecialchars($_POST['meeting_date'] ?? ''); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Meeting Details</h3>
<div class="grid grid-cols-1 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Agenda</label><textarea name="agenda" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['agenda'] ?? ''); ?></textarea></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Time & Location</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Start Time</label><input type="time" name="start_time" value="<?php echo htmlspecialchars($_POST['start_time'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">End Time</label><input type="time" name="end_time" value="<?php echo htmlspecialchars($_POST['end_time'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Location</label><input type="text" name="location" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Venue</label><input type="text" name="venue" value="<?php echo htmlspecialchars($_POST['venue'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">District</label><input type="text" name="district" value="<?php echo htmlspecialchars($_POST['district'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Contact</h3>
<div class="mb-4"><label class="block text-sm font-medium text-gray-700 mb-1">Pick from Contacts <span class="text-xs text-gray-400">(fills the fields below)</span></label><select onchange="meetingContactPick(this)" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">- choose a contact -</option><?php if ($contacts): while ($ct = $contacts->fetch_assoc()): ?><option value="<?php echo htmlspecialchars(contactDisplayName($ct), ENT_QUOTES); ?>" data-phone="<?php echo htmlspecialchars($ct['phone'] ?? '', ENT_QUOTES); ?>" data-email="<?php echo htmlspecialchars($ct['email'] ?? '', ENT_QUOTES); ?>"><?php echo htmlspecialchars(contactDisplayName($ct) . ' (' . $ct['contact_code'] . ')'); ?></option><?php endwhile; endif; ?></select></div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Organizer</label><input type="text" name="organizer" value="<?php echo htmlspecialchars($_POST['organizer'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Contact Person</label><input type="text" name="contact_person" value="<?php echo htmlspecialchars($_POST['contact_person'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Contact Phone</label><input type="text" name="contact_phone" value="<?php echo htmlspecialchars($_POST['contact_phone'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Contact Email</label><input type="email" name="contact_email" value="<?php echo htmlspecialchars($_POST['contact_email'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Minutes & Decisions</h3>
<div class="grid grid-cols-1 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Minutes</label><textarea name="minutes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['minutes'] ?? ''); ?></textarea></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Action Items</label><textarea name="action_items" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['action_items'] ?? ''); ?></textarea></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Decisions</label><textarea name="decisions" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['decisions'] ?? ''); ?></textarea></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Resolution</h3>
<div class="grid grid-cols-1 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Resolution Text</label><textarea name="resolution_text" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['resolution_text'] ?? ''); ?></textarea></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Resolution Status</label><select name="resolution_status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Status</option><option value="proposed" <?php echo ($_POST['resolution_status'] ?? '') === 'proposed' ? 'selected' : ''; ?>>Proposed</option><option value="approved" <?php echo ($_POST['resolution_status'] ?? '') === 'approved' ? 'selected' : ''; ?>>Approved</option><option value="rejected" <?php echo ($_POST['resolution_status'] ?? '') === 'rejected' ? 'selected' : ''; ?>>Rejected</option><option value="pending" <?php echo ($_POST['resolution_status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option></select></div></div>
<div class="mb-6"><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><textarea name="notes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea></div>
<div class="flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update Meeting</button><a href="<?php echo BASE_URL; ?>/meetings/view.php?id=<?php echo $meeting['id']; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg"><i class="fa-solid fa-times"></i> Cancel</a></div>
</form>
<script>
// Prefill the meeting's contact fields from the selected contact.
function meetingContactPick(sel) {
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    var form = sel.form;
    if (!form) return;
    if (form.contact_person) form.contact_person.value = opt.value;
    if (form.contact_phone) form.contact_phone.value = opt.getAttribute('data-phone') || '';
    if (form.contact_email) form.contact_email.value = opt.getAttribute('data-email') || '';
}
</script>

<?php $content = ob_get_clean(); renderPage('Edit Meeting', 'Update meeting information', $content); ?>