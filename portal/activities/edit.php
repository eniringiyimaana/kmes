<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('activities.edit');

$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/activities/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM activities WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$activity = $result->fetch_assoc();

if (!$activity) {
    $_SESSION['flash_message'] = "Activity not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/activities/index.php');
    exit;
}

$activity_types = $db->query("SELECT * FROM activity_types WHERE is_active = 1 ORDER BY display_order");

// Cross-module link dropdowns (only once db/fix_activities_module.sql ran).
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
    $actual_cost = floatval($_POST['actual_cost'] ?? 0);
    $attendees_expected = intval($_POST['attendees_expected'] ?? 0);
    $attendees_actual = intval($_POST['attendees_actual'] ?? 0);
    $organizer = sanitize($_POST['organizer'] ?? '');
    $contact_person = sanitize($_POST['contact_person'] ?? '');
    $contact_phone = sanitize($_POST['contact_phone'] ?? '');
    $contact_email = sanitize($_POST['contact_email'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    $outcomes = sanitize($_POST['outcomes'] ?? '');
    $recommendations = sanitize($_POST['recommendations'] ?? '');
    $follow_up_actions = sanitize($_POST['follow_up_actions'] ?? '');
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
    $outcomes = ($outcomes !== '') ? $outcomes : null;
    $recommendations = ($recommendations !== '') ? $recommendations : null;
    $follow_up_actions = ($follow_up_actions !== '') ? $follow_up_actions : null;

    // Whitelist enums to live DB values.
    // NOTE: 'meeting' is intentionally NOT allowed — meetings belong
    // in the Meetings module (meetings/add.php), not Activities.
    // Existing rows already saved as 'meeting' are kept as-is (shown in
    // the dropdown); only *changing* to meeting is blocked below.
    $allowed_types = allowedActivityTypes($db);
    $existing_type = $activity['activity_type'] ?? '';
    if ($activity_type !== $existing_type && !in_array($activity_type, $allowed_types, true)) {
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
    // 'meeting' lives in the Meetings module — block switching to it.
    if ($activity_type === 'meeting' && $existing_type !== 'meeting') {
        $errors[] = "Meeting type belongs in the Meetings module. Please use Meetings → Add New Meeting.";
    }
    if (empty($title)) {
        $errors[] = "Title is required.";
    }
    if (empty($start_date)) {
        $errors[] = "Start date is required.";
    }

    if (empty($errors)) {
        $sql = "UPDATE activities SET 
            activity_type = ?, title = ?, description = ?, objectives = ?,
            start_date = ?, end_date = ?, start_time = ?, end_time = ?, location = ?, venue = ?,
            district = ?, sub_county = ?, parish = ?, village = ?, status = ?, priority = ?,
            budget = ?, actual_cost = ?, attendees_expected = ?, attendees_actual = ?,
            organizer = ?, contact_person = ?, contact_phone = ?, contact_email = ?,
            notes = ?, outcomes = ?, recommendations = ?, follow_up_actions = ?
            WHERE id = ?";

        $stmt = $db->prepare($sql);
        if ($stmt === false) {
            $errors[] = "Error updating activity: " . $db->getConnection()->error;
        } else {
        // 16s (type..priority) + d (budget) + d (actual_cost) + i + i + 8s (organizer..follow_up) + i (id) = 29 params
        $stmt->bind_param("ssssssssssssssssddiissssssssi",
            $activity_type, $title, $description, $objectives,
            $start_date, $end_date, $start_time, $end_time, $location, $venue,
            $district, $sub_county, $parish, $village, $status, $priority,
            $budget, $actual_cost, $attendees_expected, $attendees_actual,
            $organizer, $contact_person, $contact_phone, $contact_email,
            $notes, $outcomes, $recommendations, $follow_up_actions, $id
        );

        try {
        if ($stmt->execute()) {
            // Optional cross-module links (only when the columns exist).
            $link_sets = [];
            $link_vals = [];
            $link_types = '';
            if (dbColumnExists('activities', 'project_id')) { $link_sets[] = 'project_id = ?'; $link_vals[] = $project_id ?: null; $link_types .= 'i'; }
            if (dbColumnExists('activities', 'budget_id'))  { $link_sets[] = 'budget_id = ?';  $link_vals[] = $budget_id ?: null;  $link_types .= 'i'; }
            if ($link_sets) {
                $link_vals[] = $id;
                $link_types .= 'i';
                $link_upd = $db->prepare("UPDATE activities SET " . implode(', ', $link_sets) . " WHERE id = ?");
                if ($link_upd) { $link_upd->bind_param($link_types, ...$link_vals); $link_upd->execute(); }
            }

            // Audit so the change appears in Dashboard > Recent Activity.
            logActivityAudit($db, $auth, 'updated_activity', $id, [
                'activity_code' => $activity['activity_code'] ?? null,
                'title'         => $title,
                'activity_type' => $activity_type,
                'status'        => $status,
            ], [
                'title'         => $activity['title'] ?? null,
                'activity_type' => $activity['activity_type'] ?? null,
                'status'        => $activity['status'] ?? null,
            ]);

            $_SESSION['flash_message'] = "Activity updated successfully.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/activities/view.php?id=' . $id);
            exit;
        } else {
            $errors[] = "Error updating activity: " . $stmt->error;
        }
        } catch (mysqli_sql_exception $e) {
            error_log("activities/edit execute failed: " . $e->getMessage());
            $errors[] = "Error updating activity: " . $e->getMessage();
        }
        } // end else prepare ok
    }
} else {
    // Populate from existing activity
    $_POST = $activity;
}

ob_start();
?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/activities/view.php?id=<?php echo $activity['id']; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Activity</a>
    </div>
    <h1 class="text-2xl font-bold text-gray-800 mt-2"><i class="fa-solid fa-calendar-pen"></i> Edit Activity</h1>
    <p class="text-gray-500 text-sm">Update activity information</p>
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
                <?php if (($type['type_code'] ?? '') === 'meeting' && ($_POST['activity_type'] ?? '') !== 'meeting') continue; ?>
                <option value="<?php echo $type['type_code']; ?>" <?php echo ($_POST['activity_type'] ?? '') === $type['type_code'] ? 'selected' : ''; ?>><?php echo $type['type_name']; ?></option>
                <?php endwhile; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">For new meetings, use <a class="text-blue-600 hover:underline" href="<?php echo BASE_URL; ?>/meetings/add.php">Meetings → Add New Meeting</a>.</p>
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
            <label class="block text-sm font-medium text-gray-700 mb-1">Actual Cost</label>
            <input type="number" step="0.01" name="actual_cost" value="<?php echo htmlspecialchars($_POST['actual_cost'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Actual Attendees</label>
            <input type="number" name="attendees_actual" value="<?php echo htmlspecialchars($_POST['attendees_actual'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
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

    <!-- Outcomes -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Outcomes & Follow-up</h3>
    <div class="grid grid-cols-1 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Outcomes</label>
            <textarea name="outcomes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['outcomes'] ?? ''); ?></textarea>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Recommendations</label>
            <textarea name="recommendations" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['recommendations'] ?? ''); ?></textarea>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Follow-up Actions</label>
            <textarea name="follow_up_actions" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['follow_up_actions'] ?? ''); ?></textarea>
        </div>
    </div>

    <!-- Notes -->
    <div class="mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
        <textarea name="notes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
    </div>

    <!-- Submit -->
    <div class="flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update Activity</button>
        <a href="<?php echo BASE_URL; ?>/activities/view.php?id=<?php echo $activity['id']; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg"><i class="fa-solid fa-times"></i> Cancel</a>
    </div>
</form>

<?php
$content = ob_get_clean();
renderPage('Edit Activity', 'Update activity information', $content);