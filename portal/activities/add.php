<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('activities.create');

$db = Database::getInstance();

$activity_types = $db->query("SELECT * FROM activity_types WHERE is_active = 1 ORDER BY display_order");

// Cross-module link dropdowns. Only offered once the columns exist
// (db/fix_activities_module.sql) so the page works before that migration.
$projects = dbColumnExists('activities', 'project_id')
    ? $db->query("SELECT id, project_code, title FROM projects ORDER BY id DESC LIMIT 500")
    : null;
$budgets = dbColumnExists('activities', 'budget_id')
    ? $db->query("SELECT id, title, " . budgetRefSql() . " FROM budgets ORDER BY id DESC LIMIT 500")
    : null;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $activity_type = sanitize($_POST['activity_type'] ?? '');
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $objectives = sanitize($_POST['objectives'] ?? '');
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $start_time = sanitize($_POST['start_time'] ?? '');
    $end_time = sanitize($_POST['end_time'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $venue = sanitize($_POST['venue'] ?? '');
    $district = sanitize($_POST['district'] ?? '');
    $sub_county = sanitize($_POST['sub_county'] ?? '');
    $parish = sanitize($_POST['parish'] ?? '');
    $village = sanitize($_POST['village'] ?? '');
    $status = sanitize($_POST['status'] ?? 'planned');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $budget = floatval($_POST['budget'] ?? 0);
    $attendees_expected = intval($_POST['attendees_expected'] ?? 0);
    $organizer = sanitize($_POST['organizer'] ?? '');
    $contact_person = sanitize($_POST['contact_person'] ?? '');
    $contact_phone = sanitize($_POST['contact_phone'] ?? '');
    $contact_email = sanitize($_POST['contact_email'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    // Optional cross-module links (0 = not linked)
    $project_id = (int)($_POST['project_id'] ?? 0);
    $budget_id  = (int)($_POST['budget_id'] ?? 0);

    // Normalize '' to NULL for nullable DATE/TIME/text columns.
    // MySQL STRICT mode rejects '' for TIME/DATE with
    // "Incorrect time value" / "Incorrect DATE value" fatals (HTTP 500).
    // Live `activities` table: all these are NULLable, so NULL is safe.
    $description = ($description !== '') ? $description : null;
    $objectives = ($objectives !== '') ? $objectives : null;
    $end_date = ($end_date !== '') ? $end_date : null;
    $start_time = ($start_time !== '') ? $start_time : null;
    $end_time = ($end_time !== '') ? $end_time : null;
    $location = ($location !== '') ? $location : null;
    $venue = ($venue !== '') ? $venue : null;
    $district = ($district !== '') ? $district : null;
    $sub_county = ($sub_county !== '') ? $sub_county : null;
    $parish = ($parish !== '') ? $parish : null;
    $village = ($village !== '') ? $village : null;
    $organizer = ($organizer !== '') ? $organizer : null;
    $contact_person = ($contact_person !== '') ? $contact_person : null;
    $contact_phone = ($contact_phone !== '') ? $contact_phone : null;
    $contact_email = ($contact_email !== '') ? $contact_email : null;
    $notes = ($notes !== '') ? $notes : null;

    // Whitelist enums to live DB values — any other value (e.g. '' from
    // a tampered POST) becomes the column default instead of
    // "Data truncated for column" fatal.
    // NOTE: 'meeting' is intentionally NOT allowed here — meetings belong
    // in the Meetings module (meetings/add.php), not Activities.
    // Whitelist against the activity_types lookup table (and the live ENUM
    // while the column has not been widened yet). 'meeting' is never allowed:
    // meetings belong in the Meetings module (meetings/add.php).
    $allowed_types = allowedActivityTypes($db);
    if (!in_array($activity_type, $allowed_types, true)) {
        $activity_type = in_array('other', $allowed_types, true) ? 'other' : ($allowed_types[0] ?? 'other');
    }
    $allowed_statuses = ['planned','confirmed','in_progress','completed','cancelled','postponed'];
    if (!in_array($status, $allowed_statuses, true)) { $status = 'planned'; }
    $allowed_priorities = ['low','medium','high','urgent'];
    if (!in_array($priority, $allowed_priorities, true)) { $priority = 'medium'; }

    // Validation
    if (empty($activity_type)) {
        $errors[] = "Activity type is required.";
    }
    // Meetings live in the Meetings module — block them here even if
    // someone tampers the POST (whitelist above already maps to 'other',
    // this gives a clear message instead).
    if (($_POST['activity_type'] ?? '') === 'meeting') {
        $errors[] = "Meeting type belongs in the Meetings module. Please use Meetings → Add New Meeting.";
    }
    if (empty($title)) {
        $errors[] = "Title is required.";
    }
    if (empty($start_date)) {
        $errors[] = "Start date is required.";
    }

    if (empty($errors)) {
        // Unique code derived from the highest existing sequence - activity_code
        // is a UNIQUE key, so a row count would hand out duplicates after deletes.
        // If another user inserts the same code in the meantime the UNIQUE key
        // rejects it, so retry with the next free sequence.
        $new_activity_id = null;
        $last_error = '';

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $activity_code = generateActivityCode($activity_type);

            $sql = "INSERT INTO activities (
                activity_code, activity_type, title, description, objectives,
                start_date, end_date, start_time, end_time, location, venue,
                district, sub_county, parish, village, status, priority,
                budget, attendees_expected, organizer, contact_person,
                contact_phone, contact_email, notes, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $db->prepare($sql);
            if ($stmt === false) {
                $last_error = $db->getConnection()->error;
                break;
            }

            $created_by = $auth->getUserId();
            $stmt->bind_param("sssssssssssssssssdisssssi",
                $activity_code, $activity_type, $title, $description, $objectives,
                $start_date, $end_date, $start_time, $end_time, $location, $venue,
                $district, $sub_county, $parish, $village, $status, $priority,
                $budget, $attendees_expected, $organizer, $contact_person,
                $contact_phone, $contact_email, $notes, $created_by
            );

            try {
                if ($stmt->execute()) {
                    $new_activity_id = (int)$db->lastInsertId();
                    break;
                }
                $last_error = $stmt->error;
            } catch (mysqli_sql_exception $e) {
                $last_error = $e->getMessage();
                // Duplicate activity_code -> a concurrent insert won the race.
                if (strpos($last_error, 'Duplicate') === false) { break; }
                error_log("activities/add duplicate code retry: " . $last_error);
            }
        }

        if ($new_activity_id === null) {
            $errors[] = "Error creating activity: " . $last_error;
        }

        if ($new_activity_id !== null) {
            $new_activity_id = (int)$new_activity_id;

            // Optional cross-module links (only when the columns exist).
            $link_sets = [];
            $link_vals = [];
            $link_types = '';
            if ($project_id && dbColumnExists('activities', 'project_id')) { $link_sets[] = 'project_id = ?'; $link_vals[] = $project_id; $link_types .= 'i'; }
            if ($budget_id && dbColumnExists('activities', 'budget_id'))   { $link_sets[] = 'budget_id = ?';  $link_vals[] = $budget_id;  $link_types .= 'i'; }
            if ($link_sets) {
                $link_vals[] = $new_activity_id;
                $link_types .= 'i';
                $link_upd = $db->prepare("UPDATE activities SET " . implode(', ', $link_sets) . " WHERE id = ?");
                if ($link_upd) { $link_upd->bind_param($link_types, ...$link_vals); $link_upd->execute(); }
            }

            // Audit so the activity appears in Dashboard > Recent Activity.
            logActivityAudit($db, $auth, 'created_activity', $new_activity_id, [
                'activity_code' => $activity_code,
                'activity_type' => $activity_type,
                'title'         => $title,
                'status'        => $status,
            ]);

            $_SESSION['flash_message'] = "Activity created successfully.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/activities/view.php?id=' . $new_activity_id);
            exit;
        }
    }
}

ob_start();
?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/activities/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Activities</a>
    </div>
    <h1 class="text-2xl font-bold text-gray-800 mt-2"><i class="fa-solid fa-calendar-plus"></i> Add New Activity</h1>
    <p class="text-gray-500 text-sm">Create a new activity in the system</p>
</div>

<?php if (!empty($errors)): ?>
<div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700">
    <ul class="list-disc list-inside">
        <?php foreach ($errors as $error): ?>
        <li><?php echo htmlspecialchars($error); ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <?php echo CSRF::getTokenField(); ?>
    <!-- Activity Type & Status -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Activity Type *</label>
            <select name="activity_type" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">Select Type</option>
                <?php while ($type = $activity_types->fetch_assoc()): ?>
                <?php // 'meeting' hidden here — use Meetings module (meetings/add.php) instead. ?>
                <?php if (($type['type_code'] ?? '') === 'meeting') continue; ?>
                <option value="<?php echo $type['type_code']; ?>" <?php echo ($_POST['activity_type'] ?? '') === $type['type_code'] ? 'selected' : ''; ?>><?php echo $type['type_name']; ?></option>
                <?php endwhile; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">For meetings, use <a class="text-blue-600 hover:underline" href="<?php echo BASE_URL; ?>/meetings/add.php">Meetings → Add New Meeting</a>.</p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="planned" <?php echo ($_POST['status'] ?? 'planned') === 'planned' ? 'selected' : ''; ?>>Planned</option>
                <option value="confirmed" <?php echo ($_POST['status'] ?? '') === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                <option value="in_progress" <?php echo ($_POST['status'] ?? '') === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                <option value="completed" <?php echo ($_POST['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="cancelled" <?php echo ($_POST['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                <option value="postponed" <?php echo ($_POST['status'] ?? '') === 'postponed' ? 'selected' : ''; ?>>Postponed</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Priority</label>
            <select name="priority" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="low" <?php echo ($_POST['priority'] ?? 'medium') === 'low' ? 'selected' : ''; ?>>Low</option>
                <option value="medium" <?php echo ($_POST['priority'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>Medium</option>
                <option value="high" <?php echo ($_POST['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option>
                <option value="urgent" <?php echo ($_POST['priority'] ?? '') === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Expected Attendees</label>
            <input type="number" name="attendees_expected" value="<?php echo htmlspecialchars($_POST['attendees_expected'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
    </div>

    <!-- Title & Description -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Activity Details</h3>
    <div class="grid grid-cols-1 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Title *</label>
            <input type="text" name="title" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Objectives</label>
            <textarea name="objectives" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['objectives'] ?? ''); ?></textarea>
        </div>
    </div>

    <!-- Date & Time -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Date & Time</h3>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Start Date *</label>
            <input type="date" name="start_date" value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
            <input type="date" name="end_date" value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Start Time</label>
            <input type="time" name="start_time" value="<?php echo htmlspecialchars($_POST['start_time'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">End Time</label>
            <input type="time" name="end_time" value="<?php echo htmlspecialchars($_POST['end_time'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
    </div>

    <!-- Location -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Location</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Location</label>
            <input type="text" name="location" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Venue</label>
            <input type="text" name="venue" value="<?php echo htmlspecialchars($_POST['venue'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">District</label>
            <input type="text" name="district" value="<?php echo htmlspecialchars($_POST['district'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Sub-County</label>
            <input type="text" name="sub_county" value="<?php echo htmlspecialchars($_POST['sub_county'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Parish</label>
            <input type="text" name="parish" value="<?php echo htmlspecialchars($_POST['parish'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Village</label>
            <input type="text" name="village" value="<?php echo htmlspecialchars($_POST['village'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
    </div>

    <!-- Budget & Contact -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Budget & Contact</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Budget</label>
            <input type="number" step="0.01" name="budget" value="<?php echo htmlspecialchars($_POST['budget'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Organizer</label>
            <input type="text" name="organizer" value="<?php echo htmlspecialchars($_POST['organizer'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Person</label>
            <input type="text" name="contact_person" value="<?php echo htmlspecialchars($_POST['contact_person'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Phone</label>
            <input type="text" name="contact_phone" value="<?php echo htmlspecialchars($_POST['contact_phone'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Email</label>
            <input type="email" name="contact_email" value="<?php echo htmlspecialchars($_POST['contact_email'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
    </div>

    <?php if ($projects || $budgets): ?>
    <!-- Related Records (cross-module links) -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Related Records</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <?php if ($projects): ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Project (optional)</label>
            <select name="project_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">— Not linked —</option>
                <?php while ($pj = $projects->fetch_assoc()): ?>
                <option value="<?php echo (int)$pj['id']; ?>" <?php echo (int)($_POST['project_id'] ?? 0) === (int)$pj['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars(($pj['project_code'] ?? '') . ' - ' . ($pj['title'] ?? '')); ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <?php endif; ?>
        <?php if ($budgets): ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Finance Budget (optional)</label>
            <select name="budget_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">— Not linked —</option>
                <?php while ($bg = $budgets->fetch_assoc()): ?>
                <option value="<?php echo (int)$bg['id']; ?>" <?php echo (int)($_POST['budget_id'] ?? 0) === (int)$bg['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars(budgetDisplayLabel($bg)); ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Notes -->
    <div class="mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
        <textarea name="notes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
    </div>

    <!-- Submit -->
    <div class="flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save Activity</button>
        <a href="<?php echo BASE_URL; ?>/activities/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg"><i class="fa-solid fa-times"></i> Cancel</a>
    </div>
</form>

<?php
$content = ob_get_clean();
renderPage('Add Activity', 'Create a new activity', $content);