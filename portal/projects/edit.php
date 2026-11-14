<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/projects/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$project = $result->fetch_assoc();

if (!$project) {
    $_SESSION['flash_message'] = "Project not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/projects/index.php');
    exit;
}

$project_types = $db->query("SELECT * FROM project_types WHERE is_active = 1 ORDER BY display_order");
$users = $db->query("SELECT id, first_name, last_name FROM users WHERE status = 'active' ORDER BY first_name");
$contacts = $db->query("SELECT id, organization_name, contact_first_name, contact_last_name FROM contacts WHERE contact_type = 'partner' AND status = 'active' ORDER BY organization_name");

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_type = sanitize($_POST['project_type'] ?? '');
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $objectives = sanitize($_POST['objectives'] ?? '');
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $status = sanitize($_POST['status'] ?? 'planning');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $budget = floatval($_POST['budget'] ?? 0);
    $funds_raised = floatval($_POST['funds_raised'] ?? 0);
    $funding_goal = floatval($_POST['funding_goal'] ?? 0);
    $actual_cost = floatval($_POST['actual_cost'] ?? 0);
    $beneficiary_target = intval($_POST['beneficiary_target'] ?? 0);
    $beneficiary_actual = intval($_POST['beneficiary_actual'] ?? 0);
    $location = sanitize($_POST['location'] ?? '');
    $district = sanitize($_POST['district'] ?? '');
    $sub_county = sanitize($_POST['sub_county'] ?? '');
    $parish = sanitize($_POST['parish'] ?? '');
    $village = sanitize($_POST['village'] ?? '');
    $manager_id = intval($_POST['manager_id'] ?? 0) ?: null;
    $organizer = sanitize($_POST['organizer'] ?? '');
    $partner_id = intval($_POST['partner_id'] ?? 0) ?: null;
    $notes = sanitize($_POST['notes'] ?? '');
    $outcomes = sanitize($_POST['outcomes'] ?? '');
    $challenges = sanitize($_POST['challenges'] ?? '');
    $lessons_learned = sanitize($_POST['lessons_learned'] ?? '');

    // Blank dates must be NULL - MySQL STRICT mode rejects '' for DATE columns.
    $start_date = ($start_date !== '') ? $start_date : null;
    $end_date   = ($end_date !== '') ? $end_date : null;

    if (empty($project_type)) { $errors[] = "Project type is required."; }
    if (empty($title)) { $errors[] = "Title is required."; }

    if (empty($errors)) {
        // The bind_param type string previously had more type characters than
        // bound variables, which threw ArgumentCountError on every save.
        // `project_name` is also kept in step with `title` for the modules that
        // still read it (projects/budgets.php, assets/view.php, finance/add.php).
        $sql = "UPDATE projects SET project_type=?, title=?, project_name=?, description=?, objectives=?, start_date=?, end_date=?, status=?, priority=?, budget=?, funds_raised=?, funding_goal=?, actual_cost=?, beneficiary_target=?, beneficiary_actual=?, location=?, district=?, sub_county=?, parish=?, village=?, manager_id=?, organizer=?, partner_id=?, notes=?, outcomes=?, challenges=?, lessons_learned=? WHERE id=?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("sssssssssddddiisssssisissssi", $project_type, $title, $title, $description, $objectives, $start_date, $end_date, $status, $priority, $budget, $funds_raised, $funding_goal, $actual_cost, $beneficiary_target, $beneficiary_actual, $location, $district, $sub_county, $parish, $village, $manager_id, $organizer, $partner_id, $notes, $outcomes, $challenges, $lessons_learned, $id);

        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Project updated successfully.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/projects/view.php?id=' . $id);
            exit;
        } else { $errors[] = "Error updating project: " . $stmt->error; }
    }
} else { $_POST = $project; }

ob_start(); ?>
<div class="mb-6"><div class="flex items-center gap-4"><a href="<?php echo BASE_URL; ?>/projects/view.php?id=<?php echo $project['id']; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Project</a></div><h1 class="text-2xl font-bold text-gray-800 mt-2"><i class="fa-solid fa-folder-open"></i> Edit Project</h1></div>
<?php if (!empty($errors)): ?><div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700"><ul class="list-disc list-inside"><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Project Type *</label><select name="project_type" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Type</option><?php while ($type = $project_types->fetch_assoc()): ?><option value="<?php echo $type['type_code']; ?>" <?php echo ($_POST['project_type'] ?? '') === $type['type_code'] ? 'selected' : ''; ?>><?php echo $type['type_name']; ?></option><?php endwhile; ?></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="planning" <?php echo ($_POST['status'] ?? 'planning') === 'planning' ? 'selected' : ''; ?>>Planning</option><option value="active" <?php echo ($_POST['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option><option value="on_hold" <?php echo ($_POST['status'] ?? '') === 'on_hold' ? 'selected' : ''; ?>>On Hold</option><option value="completed" <?php echo ($_POST['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option><option value="cancelled" <?php echo ($_POST['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Priority</label><select name="priority" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="low" <?php echo ($_POST['priority'] ?? 'medium') === 'low' ? 'selected' : ''; ?>>Low</option><option value="medium" <?php echo ($_POST['priority'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>Medium</option><option value="high" <?php echo ($_POST['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option><option value="critical" <?php echo ($_POST['priority'] ?? '') === 'critical' ? 'selected' : ''; ?>>Critical</option></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Target Beneficiaries</label><input type="number" name="beneficiary_target" value="<?php echo htmlspecialchars($_POST['beneficiary_target'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Project Details</h3>
<div class="grid grid-cols-1 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Objectives</label><textarea name="objectives" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['objectives'] ?? ''); ?></textarea></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Timeline</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label><input type="date" name="start_date" value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">End Date</label><input type="date" name="end_date" value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Location</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Location</label><input type="text" name="location" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">District</label><input type="text" name="district" value="<?php echo htmlspecialchars($_POST['district'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Sub-County</label><input type="text" name="sub_county" value="<?php echo htmlspecialchars($_POST['sub_county'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Parish</label><input type="text" name="parish" value="<?php echo htmlspecialchars($_POST['parish'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Village</label><input type="text" name="village" value="<?php echo htmlspecialchars($_POST['village'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Budget & Funding</h3>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Budget</label><input type="number" step="0.01" name="budget" value="<?php echo htmlspecialchars($_POST['budget'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Funding Goal</label><input type="number" step="0.01" name="funding_goal" value="<?php echo htmlspecialchars($_POST['funding_goal'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Funds Raised</label><input type="number" step="0.01" name="funds_raised" value="<?php echo htmlspecialchars($_POST['funds_raised'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Actual Cost</label><input type="number" step="0.01" name="actual_cost" value="<?php echo htmlspecialchars($_POST['actual_cost'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Actual Beneficiaries</label><input type="number" name="beneficiary_actual" value="<?php echo htmlspecialchars($_POST['beneficiary_actual'] ?? '0'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Organizer</label><input type="text" name="organizer" value="<?php echo htmlspecialchars($_POST['organizer'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Team</h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Project Manager</label><select name="manager_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Manager</option><?php while ($user = $users->fetch_assoc()): ?><option value="<?php echo $user['id']; ?>" <?php echo ($_POST['manager_id'] ?? '') == $user['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></option><?php endwhile; ?></select></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Partner</label><select name="partner_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select Partner</option><?php while ($contact = $contacts->fetch_assoc()): ?><option value="<?php echo $contact['id']; ?>" <?php echo ($_POST['partner_id'] ?? '') == $contact['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($contact['organization_name'] ?: ($contact['contact_first_name'] . ' ' . $contact['contact_last_name'])); ?></option><?php endwhile; ?></select></div></div>
<h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Outcomes</h3>
<div class="grid grid-cols-1 gap-4 mb-6"><div><label class="block text-sm font-medium text-gray-700 mb-1">Outcomes</label><textarea name="outcomes" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['outcomes'] ?? ''); ?></textarea></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Challenges</label><textarea name="challenges" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['challenges'] ?? ''); ?></textarea></div><div><label class="block text-sm font-medium text-gray-700 mb-1">Lessons Learned</label><textarea name="lessons_learned" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['lessons_learned'] ?? ''); ?></textarea></div></div>
<div class="mb-6"><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><textarea name="notes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea></div>
<div class="flex gap-4"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update Project</button><a href="<?php echo BASE_URL; ?>/projects/view.php?id=<?php echo $project['id']; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg"><i class="fa-solid fa-times"></i> Cancel</a></div>
</form>
<?php $content = ob_get_clean(); renderPage('Edit Project', 'Update project information', $content); ?>