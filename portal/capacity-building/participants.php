<?php
/**
 * Capacity Building - Program Participants (enrolment)
 *
 * Writes the join rows the rest of the system reads:
 *   program_participants -> contacts/view.php "Linked Programs",
 *                           capacity-building/index.php participant count
 *   contact_skills       -> contacts/view.php "Skills"
 *   member_skills        -> members/view.php (when the contact is a member)
 */
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Enrolment is a write action on capacity building programs.
if (!$auth->hasAnyPermission(['training.edit', 'apprenticeships.edit'])) {
    $auth->requirePermission('training.edit'); // renders the standard 403 page
}

$program_id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['program_id'] ?? 0);
if ($program_id <= 0) {
    header('Location: ' . BASE_URL . '/capacity-building/index.php');
    exit;
}

$program_stmt = $db->prepare("SELECT id, program_code, title, program_type, status, target_participants FROM training_programs WHERE id = ?");
$program_stmt->bind_param("i", $program_id);
$program_stmt->execute();
$program = $program_stmt->get_result()->fetch_assoc();

if (!$program) {
    $_SESSION['flash_message'] = "Program not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/capacity-building/index.php');
    exit;
}

$errors = [];
$statuses = ['registered', 'attended', 'completed', 'dropped', 'no_show'];
$skill_levels = ['beginner', 'intermediate', 'advanced', 'expert'];

/**
 * Keep training_programs.actual_participants in step with the enrolment rows so
 * dashboards and reports never have to guess which number is authoritative.
 */
function recalcProgramParticipants($db, $program_id) {
    $sql = "UPDATE training_programs
               SET actual_participants = (SELECT COUNT(*) FROM program_participants WHERE program_id = ?)
             WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("ii", $program_id, $program_id);
    $stmt->execute();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();

    $action = sanitize($_POST['action'] ?? '');

    if ($action === 'enroll') {
        $contact_id = (int)($_POST['contact_id'] ?? 0) ?: null;
        $participant_name = sanitize($_POST['participant_name'] ?? '');
        $participant_email = sanitize($_POST['participant_email'] ?? '');
        $participant_phone = sanitize($_POST['participant_phone'] ?? '');
        $registration_date = sanitize($_POST['registration_date'] ?? date('Y-m-d'));
        $status = sanitize($_POST['status'] ?? 'registered');
        $notes = sanitize($_POST['notes'] ?? '');

        if (!in_array($status, $statuses, true)) { $status = 'registered'; }
        if (!$contact_id && $participant_name === '') {
            $errors[] = "Select a contact or enter the walk-in participant's name.";
        }

        if ($contact_id) {
            $dupe = $db->prepare("SELECT id FROM program_participants WHERE program_id = ? AND contact_id = ?");
            $dupe->bind_param("ii", $program_id, $contact_id);
            $dupe->execute();
            if ($dupe->get_result()->num_rows > 0) {
                $errors[] = "That contact is already enrolled on this program.";
            }
        }

        if (empty($errors)) {
            $sql = "INSERT INTO program_participants
                        (program_id, contact_id, participant_name, participant_email, participant_phone, registration_date, status, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("iissssss", $program_id, $contact_id, $participant_name, $participant_email, $participant_phone, $registration_date, $status, $notes);
            if ($stmt->execute()) {
                $participant_id = $db->lastInsertId();
                recalcProgramParticipants($db, $program_id);
                logCapacityAudit($db, $auth, 'enrolled_participant', $participant_id, [
                    'program_id' => $program_id, 'contact_id' => $contact_id, 'status' => $status,
                ]);
                $_SESSION['flash_message'] = "Participant enrolled.";
                $_SESSION['flash_type'] = 'success';
                header('Location: ' . BASE_URL . '/capacity-building/participants.php?id=' . $program_id);
                exit;
            }
            $errors[] = "Error enrolling participant: " . $stmt->error;
        }
    } elseif ($action === 'update') {
        $participant_id = (int)($_POST['participant_id'] ?? 0);
        $status = sanitize($_POST['status'] ?? 'registered');
        $attendance_rate = floatval($_POST['attendance_rate'] ?? 0);
        $score_input = sanitize($_POST['score'] ?? '');
        $score = ($score_input === '') ? null : floatval($score_input);
        $certificate_issued = isset($_POST['certificate_issued']) ? 1 : 0;
        $notes = sanitize($_POST['notes'] ?? '');
        $skill_id = (int)($_POST['skill_id'] ?? 0);
        $skill_level = sanitize($_POST['skill_level'] ?? 'beginner');

        if (!in_array($status, $statuses, true)) { $status = 'registered'; }
        if (!in_array($skill_level, $skill_levels, true)) { $skill_level = 'beginner'; }
        if ($attendance_rate < 0 || $attendance_rate > 100) { $attendance_rate = 0; }

        $find = $db->prepare("SELECT id, contact_id FROM program_participants WHERE id = ? AND program_id = ?");
        $find->bind_param("ii", $participant_id, $program_id);
        $find->execute();
        $participant = $find->get_result()->fetch_assoc();

        if (!$participant) {
            $errors[] = "Participant not found on this program.";
        } else {
            $sql = "UPDATE program_participants
                       SET status = ?, attendance_rate = ?, score = ?, certificate_issued = ?, notes = ?
                     WHERE id = ? AND program_id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("sddisii", $status, $attendance_rate, $score, $certificate_issued, $notes, $participant_id, $program_id);
            if ($stmt->execute()) {
                // Awarding a skill needs a contact to attach it to; walk-ins have none.
                if ($skill_id && $participant['contact_id']) {
                    awardSkillToContact($db, (int)$participant['contact_id'], $skill_id, $skill_level);
                }
                logCapacityAudit($db, $auth, 'updated_participant', $participant_id, [
                    'program_id' => $program_id, 'status' => $status, 'score' => $score,
                    'certificate_issued' => $certificate_issued, 'skill_id' => $skill_id ?: null,
                ]);
                $message = "Participant updated.";
                if ($skill_id && $participant['contact_id']) {
                    $message .= " Skill awarded to the linked contact.";
                } elseif ($skill_id) {
                    $message .= " (Skill not awarded: walk-in participants have no contact record.)";
                }
                $_SESSION['flash_message'] = $message;
                $_SESSION['flash_type'] = 'success';
            } else {
                $_SESSION['flash_message'] = "Error updating participant: " . $stmt->error;
                $_SESSION['flash_type'] = 'error';
            }
            header('Location: ' . BASE_URL . '/capacity-building/participants.php?id=' . $program_id);
            exit;
        }
    } elseif ($action === 'remove') {
        $participant_id = (int)($_POST['participant_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM program_participants WHERE id = ? AND program_id = ?");
        $stmt->bind_param("ii", $participant_id, $program_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            recalcProgramParticipants($db, $program_id);
            logCapacityAudit($db, $auth, 'removed_participant', $participant_id, ['program_id' => $program_id]);
            $_SESSION['flash_message'] = "Participant removed.";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = "Participant not found.";
            $_SESSION['flash_type'] = 'error';
        }
        header('Location: ' . BASE_URL . '/capacity-building/participants.php?id=' . $program_id);
        exit;
    }
}

// ------------------------------------------------------------
// Page data
// ------------------------------------------------------------
$q = sanitize($_GET['q'] ?? '');

// Contacts available for enrolment (searchable, active only).
$contact_sql = "SELECT id, contact_code, contact_type, organization_name, contact_first_name, contact_last_name, phone, email
                FROM contacts
                WHERE status = 'active'";
$contact_params = [];
$contact_types_str = '';
if ($q !== '') {
    $contact_sql .= " AND (contact_code LIKE ? OR organization_name LIKE ? OR contact_first_name LIKE ? OR contact_last_name LIKE ? OR phone LIKE ?)";
    $like = '%' . $q . '%';
    $contact_params = [$like, $like, $like, $like, $like];
    $contact_types_str = 'sssss';
}
$contact_sql .= " ORDER BY organization_name, contact_first_name, contact_last_name LIMIT 300";
$contact_stmt = $db->prepare($contact_sql);
if ($contact_params) { $contact_stmt->bind_param($contact_types_str, ...$contact_params); }
$contact_stmt->execute();
$contact_list = $contact_stmt->get_result();

// Skills that can be awarded when a participant completes the program.
$skills_result = $db->query("SELECT id, skill_name, skill_type FROM skills WHERE is_active = 1 ORDER BY skill_type, skill_name");
$skill_options = [];
if ($skills_result) {
    while ($row = $skills_result->fetch_assoc()) { $skill_options[] = $row; }
}

// Enrolled participants, with the linked contact and member (when any).
$participant_sql = "SELECT pp.*,
                           COALESCE(NULLIF(c.organization_name, ''), CONCAT_WS(' ', NULLIF(c.contact_first_name, ''), NULLIF(c.contact_last_name, ''))) as contact_name,
                           c.contact_code, m.id as member_id, m.member_number
                    FROM program_participants pp
                    LEFT JOIN contacts c ON pp.contact_id = c.id
                    LEFT JOIN members m ON m.contact_id = c.id
                    WHERE pp.program_id = ?
                    ORDER BY pp.registration_date DESC, pp.id DESC";
$participant_stmt = $db->prepare($participant_sql);
$participant_stmt->bind_param("i", $program_id);
$participant_stmt->execute();
$participant_result = $participant_stmt->get_result();

$participants = [];
$count_enrolled = 0; $count_attended = 0; $count_completed = 0; $count_certified = 0;
while ($row = $participant_result->fetch_assoc()) {
    $participants[] = $row;
    $count_enrolled++;
    if ($row['status'] === 'attended')  { $count_attended++; }
    if ($row['status'] === 'completed') { $count_completed++; }
    if ((int)$row['certificate_issued'] === 1) { $count_certified++; }
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$status_colors = [
    'registered' => 'bg-blue-100 text-blue-600',
    'attended'   => 'bg-purple-100 text-purple-600',
    'completed'  => 'bg-green-100 text-green-600',
    'dropped'    => 'bg-red-100 text-red-600',
    'no_show'    => 'bg-gray-200 text-gray-600',
];

ob_start();
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="<?php echo BASE_URL; ?>/capacity-building/view.php?id=<?php echo $program['id']; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Program</a>
            <h1 class="text-2xl font-bold text-gray-800 mt-2"><i class="fa-solid fa-users"></i> Participants</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($program['program_code'] . ' - ' . $program['title']); ?></p>
        </div>
        <a href="<?php echo BASE_URL; ?>/capacity-building/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-list"></i> All Programs</a>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $flash_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : ($flash_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-blue-50 border border-blue-200 text-blue-700'); ?>">
    <?php echo htmlspecialchars($flash_message); ?>
</div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700">
    <ul class="list-disc list-inside"><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mb-6">
    <div class="stat-card"><p class="text-2xl font-bold text-gray-800"><?php echo $count_enrolled; ?></p><p class="text-xs text-gray-500">Enrolled</p></div>
    <div class="stat-card"><p class="text-2xl font-bold text-gray-800"><?php echo $count_attended; ?></p><p class="text-xs text-gray-500">Attended</p></div>
    <div class="stat-card"><p class="text-2xl font-bold text-gray-800"><?php echo $count_completed; ?></p><p class="text-xs text-gray-500">Completed</p></div>
    <div class="stat-card"><p class="text-2xl font-bold text-gray-800"><?php echo $count_certified; ?></p><p class="text-xs text-gray-500">Certified</p></div>
    <div class="stat-card"><p class="text-2xl font-bold text-gray-800"><?php echo (int)$program['target_participants']; ?></p><p class="text-xs text-gray-500">Target</p></div>
</div>

<!-- Enrol -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-user-plus"></i> Enrol a Participant</h3>

    <form method="GET" action="<?php echo BASE_URL; ?>/capacity-building/participants.php" class="flex flex-wrap gap-3 mb-4">
        <input type="hidden" name="id" value="<?php echo $program['id']; ?>">
        <div class="flex-1 min-w-[220px]">
            <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Filter contacts by name, code or phone..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-magnifying-glass"></i> Filter</button>
    </form>

    <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="enroll">
        <input type="hidden" name="program_id" value="<?php echo $program['id']; ?>">

        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact</label>
            <select name="contact_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="0">Walk-in participant (not in contacts)</option>
                <?php while ($c = $contact_list->fetch_assoc()):
                    $label = trim(($c['organization_name'] ? $c['organization_name'] . ' - ' : '') . trim(($c['contact_first_name'] ?? '') . ' ' . ($c['contact_last_name'] ?? '')), ' -');
                    if ($label === '') { $label = $c['contact_code']; }
                ?>
                <option value="<?php echo (int)$c['id']; ?>" <?php echo ((int)($_POST['contact_id'] ?? 0)) === (int)$c['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($label . ' (' . ucfirst($c['contact_type']) . ' - ' . $c['contact_code'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">Enrolling a contact links this program to their profile in the Contacts module.</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Registration Date</label>
            <input type="date" name="registration_date" value="<?php echo htmlspecialchars($_POST['registration_date'] ?? date('Y-m-d')); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Walk-in Name</label>
            <input type="text" name="participant_name" value="<?php echo htmlspecialchars($_POST['participant_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Walk-in Phone</label>
            <input type="text" name="participant_phone" value="<?php echo htmlspecialchars($_POST['participant_phone'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Walk-in Email</label>
            <input type="email" name="participant_email" value="<?php echo htmlspecialchars($_POST['participant_email'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <?php foreach ($statuses as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo ($_POST['status'] ?? 'registered') === $s ? 'selected' : ''; ?>><?php echo ucwords(str_replace('_', ' ', $s)); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
            <input type="text" name="notes" value="<?php echo htmlspecialchars($_POST['notes'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div class="md:col-span-3">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-user-plus"></i> Enrol Participant</button>
        </div>
    </form>
</div>

<!-- Participants -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Participant</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contact</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Registered</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Progress</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Update / Award Skill</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($participants)): ?>
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-users text-4xl block mb-2 text-gray-300"></i>No participants enrolled yet.</td></tr>
                <?php else: ?>
                <?php foreach ($participants as $p): ?>
                <tr class="hover:bg-gray-50 transition align-top">
                    <td class="px-4 py-3">
                        <p class="font-medium text-gray-800">
                            <?php echo htmlspecialchars($p['contact_name'] ?: ($p['participant_name'] ?: 'Unnamed participant')); ?>
                        </p>
                        <?php if (!$p['contact_id']): ?>
                        <span class="text-xs text-gray-400">Walk-in<?php echo $p['participant_phone'] ? ': ' . htmlspecialchars($p['participant_phone']) : ''; ?></span>
                        <?php endif; ?>
                        <?php if ($p['member_id']): ?>
                        <a href="<?php echo BASE_URL; ?>/members/view.php?id=<?php echo (int)$p['member_id']; ?>" class="text-xs text-blue-600 hover:underline block">
                            <i class="fa-solid fa-user-check"></i> Member <?php echo htmlspecialchars($p['member_number']); ?>
                        </a>
                        <?php endif; ?>
                        <?php if ($p['notes']): ?><p class="text-xs text-gray-400 mt-1"><?php echo htmlspecialchars($p['notes']); ?></p><?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-sm">
                        <?php if ($p['contact_id']): ?>
                        <a href="<?php echo BASE_URL; ?>/contacts/view.php?id=<?php echo (int)$p['contact_id']; ?>" class="text-blue-600 hover:underline"><?php echo htmlspecialchars($p['contact_code']); ?></a>
                        <?php else: ?>
                        <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo $p['registration_date'] ? date('d M Y', strtotime($p['registration_date'])) : '-'; ?></td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full <?php echo $status_colors[$p['status']] ?? 'bg-gray-100 text-gray-600'; ?>"><?php echo ucwords(str_replace('_', ' ', $p['status'])); ?></span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <div>Attendance: <?php echo rtrim(rtrim(number_format((float)$p['attendance_rate'], 2), '0'), '.'); ?>%</div>
                        <div>Score: <?php echo $p['score'] === null ? '-' : htmlspecialchars((string)$p['score']); ?></div>
                        <div>Certificate: <?php echo (int)$p['certificate_issued'] === 1 ? '<span class="text-green-600"><i class="fa-solid fa-certificate"></i> Issued</span>' : '<span class="text-gray-400">Not issued</span>'; ?></div>
                    </td>
                    <td class="px-4 py-3">
                        <form method="POST" class="flex flex-wrap items-end gap-2 mb-2">
                            <?php echo CSRF::getTokenField(); ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="program_id" value="<?php echo $program['id']; ?>">
                            <input type="hidden" name="participant_id" value="<?php echo (int)$p['id']; ?>">
                            <div>
                                <label class="block text-xs text-gray-500">Status</label>
                                <select name="status" class="px-2 py-1 text-sm border border-gray-300 rounded">
                                    <?php foreach ($statuses as $s): ?>
                                    <option value="<?php echo $s; ?>" <?php echo $p['status'] === $s ? 'selected' : ''; ?>><?php echo ucwords(str_replace('_', ' ', $s)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Attendance %</label>
                                <input type="number" step="0.01" min="0" max="100" name="attendance_rate" value="<?php echo htmlspecialchars((string)$p['attendance_rate']); ?>" class="w-24 px-2 py-1 text-sm border border-gray-300 rounded">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Score</label>
                                <input type="number" step="0.01" name="score" value="<?php echo $p['score'] === null ? '' : htmlspecialchars((string)$p['score']); ?>" class="w-20 px-2 py-1 text-sm border border-gray-300 rounded">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Skill</label>
                                <select name="skill_id" class="px-2 py-1 text-sm border border-gray-300 rounded" <?php echo $p['contact_id'] ? '' : 'disabled'; ?>>
                                    <option value="0"><?php echo $p['contact_id'] ? 'None' : 'No contact'; ?></option>
                                    <?php foreach ($skill_options as $sk): ?>
                                    <option value="<?php echo (int)$sk['id']; ?>"><?php echo htmlspecialchars($sk['skill_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Level</label>
                                <select name="skill_level" class="px-2 py-1 text-sm border border-gray-300 rounded" <?php echo $p['contact_id'] ? '' : 'disabled'; ?>>
                                    <?php foreach ($skill_levels as $lvl): ?>
                                    <option value="<?php echo $lvl; ?>"><?php echo ucfirst($lvl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <label class="flex items-center gap-1 text-xs text-gray-600">
                                <input type="checkbox" name="certificate_issued" value="1" <?php echo (int)$p['certificate_issued'] === 1 ? 'checked' : ''; ?> class="w-4 h-4 text-blue-600 rounded"> Certified
                            </label>
                            <input type="text" name="notes" value="<?php echo htmlspecialchars($p['notes'] ?? ''); ?>" placeholder="Notes" class="px-2 py-1 text-sm border border-gray-300 rounded w-32">
                            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 text-sm rounded"><i class="fa-solid fa-save"></i> Save</button>
                        </form>
                        <form method="POST" onsubmit="return confirm('Remove this participant from the program?');">
                            <?php echo CSRF::getTokenField(); ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="program_id" value="<?php echo $program['id']; ?>">
                            <input type="hidden" name="participant_id" value="<?php echo (int)$p['id']; ?>">
                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm"><i class="fa-solid fa-user-minus"></i> Remove</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="text-xs text-gray-500 mt-3">Awarding a skill writes it to the participant's contact record (Contacts &gt; Skills) and, when the contact is a registered member, to their member skills as well.</p>

<?php
$content = ob_get_clean();
renderPage('Program Participants', htmlspecialchars($program['title']), $content);

