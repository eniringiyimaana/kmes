<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/events/index.php'); exit; }

$stmt = $db->prepare("SELECT * FROM events WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

if (!$event) { $_SESSION['flash_message'] = "Event not found."; $_SESSION['flash_type'] = 'error'; header('Location: ' . BASE_URL . '/events/index.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $title = sanitize($_POST['title'] ?? '');
    $event_type = sanitize($_POST['event_type'] ?? 'meeting');
    $venue = sanitize($_POST['venue'] ?? '');
    $start_datetime = sanitize($_POST['start_datetime'] ?? '');
    $end_datetime = sanitize($_POST['end_datetime'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $max_participants = (int)($_POST['max_participants'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'draft');

    if (empty($title)) $errors[] = 'Title is required';

    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE events SET title=?, event_type=?, venue=?, start_datetime=?, end_datetime=?, description=?, max_participants=?, status=? WHERE id=?");
        $stmt->bind_param("sssssissi", $title, $event_type, $venue, $start_datetime, $end_datetime, $description, $max_participants, $status, $id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Event updated!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/events/view.php?id=' . $id);
            exit;
        } else { $errors[] = 'Error updating'; }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
ob_start(); ?>
<div class="mb-6"><a href="<?php echo BASE_URL; ?>/events/view.php?id=<?php echo $id; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a><h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-pencil"></i> Edit Event</h1></div>
<?php if (!empty($errors)): ?><div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Event Details</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" required value="<?php echo htmlspecialchars($event['title']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Event Type</label><select name="event_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="workshop" <?php echo $event['event_type']==='workshop'?'selected':''; ?>>Workshop</option><option value="seminar" <?php echo $event['event_type']==='seminar'?'selected':''; ?>>Seminar</option><option value="training" <?php echo $event['event_type']==='training'?'selected':''; ?>>Training</option><option value="meeting" <?php echo $event['event_type']==='meeting'?'selected':''; ?>>Meeting</option><option value="community" <?php echo $event['event_type']==='community'?'selected':''; ?>>Community</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Venue</label><input type="text" name="venue" value="<?php echo htmlspecialchars($event['venue'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
        </div>
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Schedule</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Start Date/Time</label><input type="datetime-local" name="start_datetime" value="<?php echo htmlspecialchars($event['start_datetime']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">End Date/Time</label><input type="datetime-local" name="end_datetime" value="<?php echo htmlspecialchars($event['end_datetime'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="draft" <?php echo $event['status']==='draft'?'selected':''; ?>>Draft</option><option value="published" <?php echo $event['status']==='published'?'selected':''; ?>>Published</option><option value="ongoing" <?php echo $event['status']==='ongoing'?'selected':''; ?>>Ongoing</option><option value="completed" <?php echo $event['status']==='completed'?'selected':''; ?>>Completed</option></select></div>
        </div>
    </div>
    <div class="mt-6"><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($event['description'] ?? ''); ?></textarea></div>
    <div class="mt-6 flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update</button><a href="<?php echo BASE_URL; ?>/events/view.php?id=<?php echo $id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a></div>
</form>
<?php $content = ob_get_clean(); renderPage('Edit Event', 'Edit event details', $content); ?>