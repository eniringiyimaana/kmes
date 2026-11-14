<?php
require_once __DIR__ . '/../includes/page_start.php';

// Creating a program requires the same permission the module's button uses.
if (!$auth->hasAnyPermission(['training.create', 'apprenticeships.create'])) {
    $auth->requirePermission('training.create'); // renders the standard 403 page
}

$db = Database::getInstance();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();

    $program_type = sanitize($_POST['program_type'] ?? '');
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $objectives = sanitize($_POST['objectives'] ?? '');
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $duration_hours = floatval($_POST['duration_hours'] ?? 0);
    $location = sanitize($_POST['location'] ?? '');
    $venue = sanitize($_POST['venue'] ?? '');
    $district = sanitize($_POST['district'] ?? '');
    $status = sanitize($_POST['status'] ?? 'planning');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $budget = floatval($_POST['budget'] ?? 0);
    $actual_cost = floatval($_POST['actual_cost'] ?? 0);
    $target_participants = intval($_POST['target_participants'] ?? 0);
    $actual_participants = intval($_POST['actual_participants'] ?? 0);
    $organizer = sanitize($_POST['organizer'] ?? '');
    $facilitator = sanitize($_POST['facilitator'] ?? '');
    $contact_person = sanitize($_POST['contact_person'] ?? '');
    $contact_phone = sanitize($_POST['contact_phone'] ?? '');
    $contact_email = sanitize($_POST['contact_email'] ?? '');
    $certification = isset($_POST['certification']) ? 1 : 0;
    $certificate_issued = isset($_POST['certificate_issued']) ? 1 : 0;
    $notes = sanitize($_POST['notes'] ?? '');

    if (empty($program_type)) { $errors[] = "Program type is required."; }
    if (empty($title)) { $errors[] = "Title is required."; }

    if (empty($errors)) {
        $count_result = $db->query("SELECT COUNT(*) as count FROM training_programs WHERE program_type = '$program_type'");
        $count = $count_result->fetch_assoc()['count'] + 1;
        
        $prefixes = ['training' => 'TRN', 'apprenticeship' => 'APP', 'workshop' => 'WSH', 'seminar' => 'SEM', 'course' => 'CRS', 'other' => 'CB'];
        $prefix = $prefixes[$program_type] ?? 'CB';
        $program_code = $prefix . '-' . date('Y') . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);

        $sql = "INSERT INTO training_programs (program_code, program_type, title, description, objectives, start_date, end_date, duration_hours, location, venue, district, status, priority, budget, actual_cost, target_participants, actual_participants, organizer, facilitator, contact_person, contact_phone, contact_email, certification, certificate_issued, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $created_by = $auth->getUserId();
        $stmt->bind_param("sssssssdsssssddiisssssiisi", $program_code, $program_type, $title, $description, $objectives, $start_date, $end_date, $duration_hours, $location, $venue, $district, $status, $priority, $budget, $actual_cost, $target_participants, $actual_participants, $organizer, $facilitator, $contact_person, $contact_phone, $contact_email, $certification, $certificate_issued, $notes, $created_by);

        if ($stmt->execute()) {
            $new_program_id = $db->lastInsertId();
            logCapacityAudit($db, $auth, 'created_program', $new_program_id, [
                'program_code' => $program_code,
                'program_type' => $program_type,
                'title'        => $title,
                'status'       => $status,
                'start_date'   => $start_date,
            ]);
            $_SESSION['flash_message'] = "Program created successfully.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/capacity-building/view.php?id=' . $new_program_id);
            exit;
        } else { $errors[] = "Error creating program: " . $stmt->error; }
    }
}

ob_start();
?>
<div class="mb-6"><div class="flex items-center gap-4"><a href="<?php echo BASE_URL; ?>/capacity-building/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Programs</a></div><h1 class="text-2xl font-bold text-gray-800 mt-2"><i class="fa-solid fa-circle-plus"></i> Add New Program</h1></div>
<?php if (!empty($errors)): ?><div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700"><ul class="list-disc list-inside"><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
<?php echo CSRF::getTokenField(); ?>
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Program Type *</label><select name="program_type" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Type</option><option value="training" <?php echo ($_POST['program_type'] ?? '') === 'training' ? 'selected' : ''; ?>>Training</option><option value="apprenticeship" <?php echo ($_POST['program_type'] ?? '') === 'apprenticeship' ? 'selected' : ''; ?>>Apprenticeship</option><option value="workshop" <?php echo ($_POST['program_type'] ?? '') === 'workshop' ? 'selected' : ''; ?>>Workshop</option><option value="seminar" <?php echo ($_POST['program_type'] ?? '') === 'seminar' ? 'selected' : ''; ?>>Seminar</option><option value="course" <?php echo ($_POST['program_type'] ?? '') === 'course' ? 'selected' : ''; ?>>Course</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="planning" <?php echo ($_POST['status'] ?? 'planning') === 'planning' ? 'selected' : ''; ?>>Planning</option><option value="active" <?php echo ($_POST['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option><option value="completed" <?php echo ($_POST['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option><option value="cancelled" <?php echo ($_POST['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Priority</label><select name="priority" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="low" <?php echo ($_POST['priority'] ?? 'medium') === 'low' ? 'selected' : ''; ?>>Low</option><option value="medium" <?php echo ($_POST['priority'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>Medium</option><option value="high" <?php echo ($_POST['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Target Participants</label><input type="number" name="target_participants" value="<?php echo htmlspecialchars($_POST['target_participants'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Program Details</h3>
<div class="grid grid-cols-1 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Objectives</label><textarea name="objectives" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['objectives'] ?? ''); ?></textarea></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Schedule & Location</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label><input type="date" name="start_date" value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">End Date</label><input type="date" name="end_date" value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Duration (Hours)</label><input type="number" step="0.5" name="duration_hours" value="<?php echo htmlspecialchars($_POST['duration_hours'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Location</label><input type="text" name="location" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Venue</label><input type="text" name="venue" value="<?php echo htmlspecialchars($_POST['venue'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">District</label><input type="text" name="district" value="<?php echo htmlspecialchars($_POST['district'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Budget & Cost</h3>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Budget</label><input type="number" step="0.01" name="budget" value="<?php echo htmlspecialchars($_POST['budget'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Actual Cost</label><input type="number" step="0.01" name="actual_cost" value="<?php echo htmlspecialchars($_POST['actual_cost'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Actual Participants</label><input type="number" name="actual_participants" value="<?php echo htmlspecialchars($_POST['actual_participants'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Contact</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Organizer</label><input type="text" name="organizer" value="<?php echo htmlspecialchars($_POST['organizer'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Facilitator</label><input type="text" name="facilitator" value="<?php echo htmlspecialchars($_POST['facilitator'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Contact Person</label><input type="text" name="contact_person" value="<?php echo htmlspecialchars($_POST['contact_person'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Contact Phone</label><input type="text" name="contact_phone" value="<?php echo htmlspecialchars($_POST['contact_phone'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Contact Email</label><input type="email" name="contact_email" value="<?php echo htmlspecialchars($_POST['contact_email'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Certification</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div class="flex items-center"><input type="checkbox" name="certification" id="certification" <?php echo isset($_POST['certification']) ? 'checked' : ''; ?> class="w-4 h-4 text-blue-600 rounded"><label for="certification" class="ml-2 text-sm text-gray-700">Certification Available</label></div><div class="flex items-center"><input type="checkbox" name="certificate_issued" id="certificate_issued" <?php echo isset($_POST['certificate_issued']) ? 'checked' : ''; ?> class="w-4 h-4 text-blue-600 rounded"><label for="certificate_issued" class="ml-2 text-sm text-gray-700">Certificate Issued</label></div></div>
<div class="mb-6"><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><textarea name="notes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea></div>
<div class="flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save Program</button><a href="<?php echo BASE_URL; ?>/capacity-building/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg"><i class="fa-solid fa-times"></i> Cancel</a></div>
</form>
<?php $content = ob_get_clean(); renderPage('Add Program', 'Create a new training program', $content); ?>