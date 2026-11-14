<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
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
    if (empty($start_datetime)) $errors[] = 'Start date/time is required';

    if (empty($errors)) {
        $count_result = $db->query("SELECT COUNT(*) as count FROM events");
        $count = $count_result->fetch_assoc()['count'] + 1;
        $event_number = 'EVT-' . date('Y') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        
        $stmt = $db->prepare("INSERT INTO events (event_number, title, event_type, venue, start_datetime, end_datetime, description, max_participants, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssisi", $event_number, $title, $event_type, $venue, $start_datetime, $end_datetime, $description, $max_participants, $status, $auth->getUserId());
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Event created successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/events/index.php');
            exit;
        } else { $errors[] = 'Error creating event'; }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
ob_start(); ?>
<div class="mb-6"><a href="<?php echo BASE_URL; ?>/events/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a><h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-plus-circle"></i> Create Event</h1></div>
<?php if (!empty($errors)): ?><div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Event Details</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" required value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Event Type</label><select name="event_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="workshop">Workshop</option><option value="seminar">Seminar</option><option value="conference">Conference</option><option value="training">Training</option><option value="community">Community</option><option value="meeting">Meeting</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Venue</label><input type="text" name="venue" value="<?php echo htmlspecialchars($_POST['venue'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Max Participants</label><input type="number" name="max_participants" value="<?php echo htmlspecialchars($_POST['max_participants'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
        </div>
        <div class="space-y-4"><h3 class="font-semibold text-gray-800 border-b pb-2">Schedule</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Start Date/Time *</label><input type="datetime-local" name="start_datetime" required value="<?php echo htmlspecialchars($_POST['start_datetime'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">End Date/Time</label><input type="datetime-local" name="end_datetime" value="<?php echo htmlspecialchars($_POST['end_datetime'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="draft">Draft</option><option value="published">Published</option></select></div>
        </div>
    </div>
    <div class="mt-6"><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div>
    <div class="mt-6 flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save</button><a href="<?php echo BASE_URL; ?>/events/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a></div>
</form>
<?php $content = ob_get_clean(); renderPage('New Event', 'Create a new event', $content); ?>